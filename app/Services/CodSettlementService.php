<?php

namespace App\Services;

use App\Mail\BankVerificationMail;
use App\Models\Order;
use App\Models\Store;
use App\Notifications\BankVerificationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CodSettlementService
{
    /**
     * Hitung keuangan toko secara akurat dan transparan:
     * - Saldo Tersedia berasal dari pesanan Midtrans/QRIS selesai (non-disputed, non-refunded)
     *   dikurangi komisi 5% dan potongan fee COD yang telah didebit otomatis.
     * - Pesanan COD tunai tidak masuk saldo online (uang tunai diterima langsung oleh penjual).
     */
    public function calculateStoreFinancials(?Store $store): array
    {
        $summary = app(SellerBalanceService::class)->summary($store);

        return [
            'midtrans_revenue' => $summary['midtrans_subtotal'],
            'cod_revenue' => $summary['cod_subtotal'],
            'total_revenue' => $summary['total_revenue'],
            'platform_fee' => $summary['platform_fee'],
            'cod_fee_deducted' => $summary['auto_deducted_cod_fees'],
            'available_balance' => $summary['withdrawable_balance'],
            'held_amount' => $summary['held_amount'],
            'cod_fee_debt' => $summary['cod_fee_debt'],
            'frozen_dispute_count' => $summary['frozen_dispute_count'],
        ];
    }

    /**
     * Selesaikan pesanan COD (via konfirmasi pembeli atau auto-complete 2 jam) secara idempoten.
     * Menangani pemotongan otomatis fee layanan dari Saldo Tersedia atau menambah cod_fee_debt.
     */
    public function finalizeCodOrder(Order $order, string $source = 'buyer_confirm'): bool
    {
        $completedNow = DB::transaction(function () use ($order) {
            $locked = Order::with(['store', 'items.product'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->is_disputed || (int) $locked->order_status >= 3 || (int) $locked->order_status < 0) {
                return false;
            }

            $locked->order_status = 3;
            $locked->payment_status = 'released';
            $locked->completed_at = now();

            $store = $locked->store ? Store::where('id', $locked->store_id)->lockForUpdate()->first() : null;

            if (! $locked->cod_fee_settled && $store) {
                // Kewajiban setoran COD ke platform = Komisi 5% subtotal + titipan Biaya Layanan Rp500 dari pembeli
                $sellerCommission = Order::sellerCommissionFor((int) $locked->subtotal);
                $buyerServiceFeePassthrough = (int) ($locked->service_fee ?: Order::buyerServiceFee());
                $totalCodObligation = $sellerCommission + $buyerServiceFeePassthrough;

                $fin = $this->calculateStoreFinancials($store);
                $available = (int) $fin['available_balance'];

                $deducted = min($available, $totalCodObligation);
                $remainder = max(0, $totalCodObligation - $deducted);

                $locked->cod_fee_amount = $totalCodObligation;
                $locked->cod_fee_deducted_from_balance = $deducted;
                $locked->cod_fee_settled = true;

                if ($remainder > 0) {
                    $store->cod_fee_debt = (int) $store->cod_fee_debt + $remainder;
                    $store->save();
                }
            }

            $locked->save();

            $totalQty = (int) $locked->items->sum('qty');
            if ($store && $totalQty > 0) {
                $store->increment('total_sold', $totalQty);
            }
            foreach ($locked->items as $item) {
                if ($item->product) {
                    $item->product->increment('sold_count', (int) $item->qty);
                }
            }

            return true;
        });

        if ($completedNow) {
            $order->refresh()->loadMissing(['buyer', 'store.user']);
            $this->notifyCodCompleted($order, $source);
        }

        return $completedNow;
    }

    /**
     * Potong otomatis utang fee COD toko ketika pesanan Midtrans selesai & mencairkan saldo.
     */
    public function autoOffsetDebtOnMidtransCompletion(Order $order): int
    {
        if ($order->isPureCod() || $order->is_disputed || (int) $order->order_status < 3) {
            return 0;
        }

        return DB::transaction(function () use ($order) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->first();
            if (! $locked || ! $locked->store_id || (int) $locked->cod_fee_deducted_from_balance > 0) {
                return 0;
            }

            $store = Store::where('id', $locked->store_id)->lockForUpdate()->first();
            if (! $store || (int) $store->cod_fee_debt <= 0) {
                return 0;
            }

            $netReleased = Order::sellerNetFor((int) $locked->subtotal);
            $offset = min($netReleased, (int) $store->cod_fee_debt);
            if ($offset <= 0) {
                return 0;
            }

            $store->cod_fee_debt = max(0, (int) $store->cod_fee_debt - $offset);
            $store->save();

            $locked->cod_fee_deducted_from_balance = $offset;
            $locked->save();

            return $offset;
        });
    }

    /**
     * Safeguard auto-complete 2 jam untuk pesanan COD yang sudah diunggah bukti serah terimanya.
     */
    public function autoCompleteExpiredCodHandovers(?int $storeId = null, ?int $buyerId = null): int
    {
        $query = Order::where('order_status', 2)
            ->where('is_disputed', false)
            ->whereNotNull('handover_submitted_at')
            ->where('handover_submitted_at', '<=', now()->subHours(2));

        if ($storeId) {
            $query->where('store_id', $storeId);
        }
        if ($buyerId) {
            $query->where('buyer_id', $buyerId);
        }

        $count = 0;
        foreach ($query->get() as $order) {
            if ($this->finalizeCodOrder($order, 'auto_2h')) {
                $count++;
            }
        }

        return $count;
    }

    protected function notifyCodCompleted(Order $order, string $source): void
    {
        $isAuto = $source === 'auto_2h';
        $seller = $order->store?->user;
        $buyer = $order->buyer;

        if ($seller) {
            $title = "Pesanan COD {$order->order_code} selesai";
            $body = $isAuto
                ? 'Pesanan COD otomatis diselesaikan setelah 2 jam sejak bukti serah terima diunggah.'
                : ($buyer?->name ?? 'Pembeli').' telah mengonfirmasi penerimaan pesanan COD.';
            $url = route('seller.order', $order->order_code);

            try {
                $seller->notify(new BankVerificationNotification($title, $body, 'approved', $url, 'orders'));
            } catch (Throwable) {
            }
            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: $title,
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Lihat Detail Pesanan',
                        ctaUrl: $url
                    ));
                }
            } catch (Throwable) {
            }
        }

        if ($isAuto && $buyer) {
            $title = "Pesanan COD {$order->order_code} selesai otomatis";
            $body = 'Pesanan COD otomatis ditandai selesai karena telah melewati 2 jam sejak bukti serah terima diunggah tanpa laporan kendala.';
            $url = route('buyer.order', $order->order_code);

            try {
                $buyer->notify(new BankVerificationNotification($title, $body, 'approved', $url, 'orders'));
            } catch (Throwable) {
            }
        }
    }
}
