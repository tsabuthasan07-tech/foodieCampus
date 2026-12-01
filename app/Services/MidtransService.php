<?php

namespace App\Services;

use App\Mail\BankVerificationMail;
use App\Models\CodFeePayment;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Store;
use App\Models\User;
use App\Notifications\BankVerificationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Midtrans\Config;
use Midtrans\Snap;
use Throwable;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * Generate Snap Token Midtrans sesuai skema pembayaran pesanan:
     * - full_qris: nominal total_amount
     * - cod_dp: nominal dp_amount (20% subtotal)
     * - cod_pure: null (tidak memanggil Midtrans)
     */
    public function createSnapToken(Order $order): ?string
    {
        if ($order->payment_scheme === 'cod_pure') {
            return null;
        }

        if (empty(config('midtrans.server_key'))) {
            Log::warning('MIDTRANS_SERVER_KEY belum dikonfigurasi; snap_token tidak dibuat.', [
                'order_code' => $order->order_code,
            ]);

            return null;
        }

        $order->loadMissing(['buyer', 'items.product']);

        $isCodDp = $order->payment_scheme === 'cod_dp';
        $grossAmount = $isCodDp ? (int) $order->dp_amount : (int) $order->total_amount;

        if ($grossAmount <= 0) {
            return null;
        }

        $itemDetails = [];
        if ($isCodDp) {
            $itemDetails[] = [
                'id' => 'DP-'.$order->order_code,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => mb_substr('DP 20% Pesanan '.$order->order_code, 0, 50),
            ];
        } else {
            foreach ($order->items as $item) {
                $itemDetails[] = [
                    'id' => 'PRD-'.$item->product_id,
                    'price' => (int) $item->unit_price,
                    'quantity' => (int) $item->qty,
                    'name' => mb_substr($item->product?->name ?? 'Menu Kampus', 0, 50),
                ];
            }
            if ((int) $order->service_fee > 0) {
                $itemDetails[] = [
                    'id' => 'FEE-SERVICE',
                    'price' => (int) $order->service_fee,
                    'quantity' => 1,
                    'name' => 'Biaya Layanan FoodieCampus',
                ];
            }
        }

        $params = [
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $order->buyer?->name ?? 'Mahasiswa',
                'email' => $order->buyer?->email ?? 'mahasiswa@student.ac.id',
                'phone' => $order->buyer?->phone ?? '',
            ],
            'enabled_payments' => [
                'other_qris',
                'gopay',
                'shopeepay',
                'bca_va',
                'bni_va',
                'bri_va',
                'permata_va',
            ],
            'callbacks' => [
                'finish' => route('buyer.orders.payment.finish', $order->order_code),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (Throwable $e) {
            Log::error('Gagal membuat Snap Token Midtrans: '.$e->getMessage(), [
                'order_code' => $order->order_code,
                'scheme' => $order->payment_scheme,
                'gross_amount' => $grossAmount,
            ]);

            return null;
        }
    }

    /**
     * Generate 1 Snap Token Midtrans untuk 1 atau 2 produk Promosi All-in-One dalam satu checkout.
     *
     * @param  \Illuminate\Support\Collection<int, Promotion>|array<int, Promotion>  $promotions
     */
    public function createPromotionBatchSnapToken(iterable $promotions, string $midtransOrderId): ?string
    {
        if (empty(config('midtrans.server_key'))) {
            Log::warning('MIDTRANS_SERVER_KEY belum dikonfigurasi; snap_token promosi tidak dibuat.', [
                'midtrans_order_id' => $midtransOrderId,
            ]);

            return null;
        }

        $list = collect($promotions);
        if ($list->isEmpty()) {
            return null;
        }

        $first = $list->first();
        $first->loadMissing(['store.user', 'package']);
        $seller = $first->store?->user;

        $grossAmount = 0;
        $itemDetails = [];
        foreach ($list as $pr) {
            $pr->loadMissing('product');
            $price = (int) $pr->price_paid;
            if ($price <= 0) {
                continue;
            }
            $grossAmount += $price;
            $itemDetails[] = [
                'id' => 'PROMO-PRD-'.$pr->product_id,
                'price' => $price,
                'quantity' => 1,
                'name' => mb_substr('Promosi All-in-One: '.($pr->product?->name ?? 'Produk'), 0, 50),
            ];
        }

        if ($grossAmount <= 0 || empty($itemDetails)) {
            return null;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $seller?->name ?? ($first->store?->name ?? 'Penjual'),
                'email' => $seller?->email ?? 'penjual@student.ac.id',
                'phone' => $seller?->phone ?? ($first->store?->phone ?? ''),
            ],
            'enabled_payments' => [
                'other_qris',
                'gopay',
                'shopeepay',
                'bca_va',
                'bni_va',
                'bri_va',
                'permata_va',
            ],
            'callbacks' => [
                'finish' => route('seller.promo.payment.finish', $first->id),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (Throwable $e) {
            Log::error('Gagal membuat Snap Token Midtrans Promosi Batch: '.$e->getMessage(), [
                'midtrans_order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ]);

            return null;
        }
    }

    /**
     * Generate Snap Token Midtrans untuk pembayaran 1 slot Promosi Penjual.
     */
    public function createPromotionSnapToken(Promotion $promotion): ?string
    {
        return $this->createPromotionBatchSnapToken([$promotion], (string) $promotion->midtrans_order_id);
    }

    /**
     * Cek status transaksi langsung ke Midtrans Status API v2 (Sandbox & Production).
     *
     * @return array{ok:bool,paid:bool,failed:bool,pending:bool,transaction_status:string,fraud_status:string,payment_type:?string,raw:array}
     */
    public function checkTransactionStatus(string $midtransOrderId): array
    {
        $serverKey = (string) config('midtrans.server_key', '');
        if ($serverKey === '' || trim($midtransOrderId) === '') {
            return [
                'ok' => false,
                'paid' => false,
                'failed' => false,
                'pending' => false,
                'transaction_status' => 'unavailable',
                'fraud_status' => '',
                'payment_type' => null,
                'raw' => [],
            ];
        }

        $baseUrl = config('midtrans.is_production', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
        $endpoint = "{$baseUrl}/v2/".rawurlencode($midtransOrderId).'/status';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(12)
                ->get($endpoint);

            $payload = $response->json();
            if (! is_array($payload)) {
                $payload = [];
            }

            $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
            $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
            $paymentType = isset($payload['payment_type']) ? (string) $payload['payment_type'] : null;

            if ($txStatus === '') {
                return [
                    'ok' => false,
                    'paid' => false,
                    'failed' => false,
                    'pending' => true,
                    'transaction_status' => 'pending',
                    'fraud_status' => $fraudStatus,
                    'payment_type' => $paymentType,
                    'raw' => $payload,
                ];
            }

            $isPaid = self::isPaidStatus($txStatus, $fraudStatus);
            $isFailed = in_array($txStatus, ['expire', 'cancel', 'deny'], true);

            return [
                'ok' => true,
                'paid' => $isPaid,
                'failed' => $isFailed,
                'pending' => ! $isPaid && ! $isFailed,
                'transaction_status' => $txStatus,
                'fraud_status' => $fraudStatus,
                'payment_type' => $paymentType,
                'raw' => $payload,
            ];
        } catch (Throwable $e) {
            Log::warning('Gagal memeriksa status transaksi Midtrans API: '.$e->getMessage(), [
                'midtrans_order_id' => $midtransOrderId,
            ]);

            return [
                'ok' => false,
                'paid' => false,
                'failed' => false,
                'pending' => false,
                'transaction_status' => 'unavailable',
                'fraud_status' => '',
                'payment_type' => null,
                'raw' => [],
            ];
        }
    }

    public static function isPaidStatus(string $transactionStatus, ?string $fraudStatus = null): bool
    {
        $tx = strtolower(trim($transactionStatus));
        $fraud = strtolower(trim((string) ($fraudStatus ?: 'accept')));

        return $tx === 'settlement' || ($tx === 'capture' && $fraud === 'accept');
    }

    /**
     * Verifikasi aktif ke Midtrans + proses settlement idempoten untuk Pesanan Pembeli.
     *
     * @return array{paid:bool,newly_paid:bool,failed:bool,status:string,message:string}
     */
    public function verifyAndSettleOrder(Order $order): array
    {
        if (in_array($order->payment_status, ['paid_held', 'dp_paid', 'released'], true)) {
            return [
                'paid' => true,
                'newly_paid' => false,
                'failed' => false,
                'status' => $order->payment_status,
                'message' => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
            ];
        }

        $api = $this->checkTransactionStatus((string) $order->order_code);
        if (! $api['ok']) {
            return [
                'paid' => false,
                'newly_paid' => false,
                'failed' => false,
                'status' => $api['transaction_status'],
                'message' => 'Pembayaran belum terdeteksi lunas di Midtrans. Selesaikan pembayaran lalu coba cek kembali.',
            ];
        }

        return $this->settleOrderFromMidtrans(
            $order,
            $api['transaction_status'],
            $api['fraud_status'],
            $api['payment_type']
        );
    }

    /**
     * Handler settlement idempoten (digunakan bersama oleh Webhook & Verifikasi Aktif) untuk Pesanan Pembeli.
     *
     * @return array{paid:bool,newly_paid:bool,failed:bool,status:string,message:string}
     */
    public function settleOrderFromMidtrans(Order $order, string $transactionStatus, ?string $fraudStatus = null, ?string $paymentType = null): array
    {
        $isPaid = self::isPaidStatus($transactionStatus, $fraudStatus);
        $isFailed = in_array(strtolower($transactionStatus), ['expire', 'cancel', 'deny'], true);

        $result = DB::transaction(function () use ($order, $isPaid, $isFailed, $transactionStatus) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->payment_status, ['paid_held', 'dp_paid', 'released'], true)) {
                return [
                    'paid' => true,
                    'newly_paid' => false,
                    'failed' => false,
                    'status' => $locked->payment_status,
                    'order' => $locked,
                ];
            }

            if ($isPaid) {
                $locked->payment_status = $locked->payment_scheme === 'cod_dp' ? 'dp_paid' : 'paid_held';
                $locked->save();

                return [
                    'paid' => true,
                    'newly_paid' => true,
                    'failed' => false,
                    'status' => $locked->payment_status,
                    'order' => $locked,
                ];
            }

            if ($isFailed && $locked->payment_status === 'unpaid' && (int) $locked->order_status === 0) {
                $locked->order_status = -1;
                $locked->save();

                return [
                    'paid' => false,
                    'newly_paid' => false,
                    'failed' => true,
                    'status' => strtolower($transactionStatus),
                    'order' => $locked,
                ];
            }

            return [
                'paid' => false,
                'newly_paid' => false,
                'failed' => false,
                'status' => strtolower($transactionStatus ?: 'pending'),
                'order' => $locked,
            ];
        });

        if ($result['newly_paid']) {
            $this->dispatchOrderPaidNotifications($result['order'], $paymentType);
        }

        $message = match (true) {
            $result['paid'] => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
            $result['failed'] => 'Transaksi kedaluwarsa atau dibatalkan di Midtrans.',
            default => 'Pembayaran masih menunggu penyelesaian di Midtrans. Silakan selesaikan pembayaran lalu klik Cek Status Pembayaran.',
        };

        return [
            'paid' => $result['paid'],
            'newly_paid' => $result['newly_paid'],
            'failed' => $result['failed'],
            'status' => $result['status'],
            'message' => $message,
        ];
    }

    /**
     * Verifikasi aktif ke Midtrans + proses settlement idempoten untuk Promosi All-in-One Penjual.
     *
     * @return array{paid:bool,newly_paid:bool,failed:bool,status:string,message:string,count:int}
     */
    public function verifyAndSettlePromotion(Promotion $promotion): array
    {
        $midtransOrderId = (string) $promotion->midtrans_order_id;
        if ($midtransOrderId === '') {
            return [
                'paid' => $promotion->payment_status === 'paid',
                'newly_paid' => false,
                'failed' => false,
                'status' => $promotion->status,
                'message' => $promotion->payment_status === 'paid'
                    ? 'Pembayaran promosi berhasil diverifikasi! Pengajuan promosi kamu sudah masuk antrean aktif.'
                    : 'Kode transaksi Midtrans tidak ditemukan.',
                'count' => 1,
            ];
        }

        $batch = Promotion::where('midtrans_order_id', $midtransOrderId)->get();
        if ($batch->isNotEmpty() && $batch->every(fn (Promotion $p) => $p->payment_status === 'paid')) {
            return [
                'paid' => true,
                'newly_paid' => false,
                'failed' => false,
                'status' => $batch->first()->status,
                'message' => 'Pembayaran promosi berhasil diverifikasi! Pengajuan promosi kamu sudah diterima.',
                'count' => $batch->count(),
            ];
        }

        $api = $this->checkTransactionStatus($midtransOrderId);
        if (! $api['ok']) {
            return [
                'paid' => false,
                'newly_paid' => false,
                'failed' => false,
                'status' => $api['transaction_status'],
                'message' => 'Pembayaran promosi belum terdeteksi lunas di Midtrans. Selesaikan pembayaran lalu coba cek kembali.',
                'count' => max(1, $batch->count()),
            ];
        }

        return $this->settlePromotionBatchFromMidtrans(
            $midtransOrderId,
            $api['transaction_status'],
            $api['fraud_status'],
            $api['payment_type']
        );
    }

    /**
     * Handler settlement idempoten (digunakan bersama oleh Webhook & Verifikasi Aktif) untuk Promosi Penjual.
     *
     * @return array{paid:bool,newly_paid:bool,failed:bool,status:string,message:string,count:int}
     */
    public function settlePromotionBatchFromMidtrans(string $midtransOrderId, string $transactionStatus, ?string $fraudStatus = null, ?string $paymentType = null): array
    {
        $isPaid = self::isPaidStatus($transactionStatus, $fraudStatus);
        $isFailed = in_array(strtolower($transactionStatus), ['expire', 'cancel', 'deny'], true);

        $result = DB::transaction(function () use ($midtransOrderId, $isPaid, $isFailed, $transactionStatus) {
            $rows = Promotion::where('midtrans_order_id', $midtransOrderId)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                return [
                    'paid' => false,
                    'newly_paid' => false,
                    'failed' => false,
                    'status' => 'not_found',
                    'count' => 0,
                    'first' => null,
                ];
            }

            if ($rows->every(fn (Promotion $p) => $p->payment_status === 'paid')) {
                return [
                    'paid' => true,
                    'newly_paid' => false,
                    'failed' => false,
                    'status' => $rows->first()->status,
                    'count' => $rows->count(),
                    'first' => $rows->first(),
                ];
            }

            if ($isPaid) {
                Promotion::where('midtrans_order_id', $midtransOrderId)
                    ->where('payment_status', '!=', 'paid')
                    ->update([
                        'payment_status' => 'paid',
                        'status' => Promotion::STATUS_PENDING_APPROVAL,
                    ]);

                return [
                    'paid' => true,
                    'newly_paid' => true,
                    'failed' => false,
                    'status' => Promotion::STATUS_PENDING_APPROVAL,
                    'count' => $rows->count(),
                    'first' => $rows->first(),
                ];
            }

            if ($isFailed) {
                Promotion::where('midtrans_order_id', $midtransOrderId)
                    ->where('status', Promotion::STATUS_PENDING_PAYMENT)
                    ->update(['status' => Promotion::STATUS_EXPIRED]);

                return [
                    'paid' => false,
                    'newly_paid' => false,
                    'failed' => true,
                    'status' => Promotion::STATUS_EXPIRED,
                    'count' => $rows->count(),
                    'first' => $rows->first(),
                ];
            }

            return [
                'paid' => false,
                'newly_paid' => false,
                'failed' => false,
                'status' => strtolower($transactionStatus ?: 'pending'),
                'count' => $rows->count(),
                'first' => $rows->first(),
            ];
        });

        if ($result['newly_paid'] && $result['first'] instanceof Promotion) {
            $first = $result['first']->loadMissing(['store.user', 'product', 'package']);
            $this->dispatchPromotionPaidNotifications($first, (int) $result['count'], $paymentType);
        }

        $message = match (true) {
            $result['paid'] => "Pembayaran promosi berhasil diverifikasi untuk {$result['count']} produk! Pengajuan promosi telah masuk untuk penayangan.",
            $result['failed'] => 'Pembayaran promosi kedaluwarsa atau dibatalkan di Midtrans. Slot dilepas kembali.',
            default => 'Pembayaran promosi masih menunggu penyelesaian di Midtrans.',
        };

        return [
            'paid' => $result['paid'],
            'newly_paid' => $result['newly_paid'],
            'failed' => $result['failed'],
            'status' => $result['status'],
            'message' => $message,
            'count' => (int) $result['count'],
        ];
    }

    /**
     * Generate Snap Token Midtrans untuk pelunasan Tagihan Fee COD Penjual.
     */
    public function createCodFeeSnapToken(CodFeePayment $payment): ?string
    {
        if (empty(config('midtrans.server_key')) || (int) $payment->amount <= 0) {
            return null;
        }

        $payment->loadMissing('store.user');
        $seller = $payment->store?->user;

        $params = [
            'transaction_details' => [
                'order_id' => $payment->midtrans_order_id,
                'gross_amount' => (int) $payment->amount,
            ],
            'item_details' => [
                [
                    'id' => 'COD-FEE-'.$payment->store_id,
                    'price' => (int) $payment->amount,
                    'quantity' => 1,
                    'name' => mb_substr('Pelunasan Tagihan Fee COD - '.($payment->store?->name ?? 'Toko'), 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $seller?->name ?? ($payment->store?->name ?? 'Penjual'),
                'email' => $seller?->email ?? 'penjual@student.ac.id',
                'phone' => $seller?->phone ?? ($payment->store?->phone ?? ''),
            ],
            'enabled_payments' => [
                'other_qris',
                'gopay',
                'shopeepay',
                'bca_va',
                'bni_va',
                'bri_va',
                'permata_va',
            ],
            'callbacks' => [
                'finish' => route('seller.cod-fee.finish', $payment->id),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (Throwable $e) {
            Log::error('Gagal membuat Snap Token Tagihan Fee COD: '.$e->getMessage(), [
                'midtrans_order_id' => $payment->midtrans_order_id,
                'amount' => $payment->amount,
            ]);

            return null;
        }
    }

    public function verifyAndSettleCodFeePayment(CodFeePayment $payment): array
    {
        if ($payment->status === CodFeePayment::STATUS_PAID) {
            return [
                'paid' => true,
                'newly_paid' => false,
                'status' => 'paid',
                'message' => 'Tagihan fee COD sudah lunas! Fitur COD di tokomu telah aktif kembali.',
            ];
        }

        $api = $this->checkTransactionStatus((string) $payment->midtrans_order_id);
        if (! $api['ok']) {
            return [
                'paid' => false,
                'newly_paid' => false,
                'status' => $api['transaction_status'],
                'message' => 'Pembayaran tagihan fee COD belum terdeteksi lunas di Midtrans.',
            ];
        }

        return $this->settleCodFeePaymentFromMidtrans(
            (string) $payment->midtrans_order_id,
            $api['transaction_status'],
            $api['fraud_status']
        );
    }

    public function settleCodFeePaymentFromMidtrans(string $midtransOrderId, string $transactionStatus, ?string $fraudStatus = null): array
    {
        $isPaid = self::isPaidStatus($transactionStatus, $fraudStatus);
        $isFailed = in_array(strtolower($transactionStatus), ['expire', 'cancel', 'deny'], true);

        return DB::transaction(function () use ($midtransOrderId, $isPaid, $isFailed, $transactionStatus) {
            $locked = CodFeePayment::where('midtrans_order_id', $midtransOrderId)->lockForUpdate()->first();
            if (! $locked) {
                return ['paid' => false, 'newly_paid' => false, 'status' => 'not_found', 'message' => 'Tagihan tidak ditemukan.'];
            }

            if ($locked->status === CodFeePayment::STATUS_PAID) {
                return ['paid' => true, 'newly_paid' => false, 'status' => 'paid', 'message' => 'Tagihan fee COD sudah lunas!'];
            }

            if ($isPaid) {
                $locked->status = CodFeePayment::STATUS_PAID;
                $locked->paid_at = now();
                $locked->save();

                $store = Store::where('id', $locked->store_id)->lockForUpdate()->first();
                if ($store) {
                    $store->cod_fee_debt = max(0, (int) $store->cod_fee_debt - (int) $locked->amount);
                    $store->save();
                }

                return [
                    'paid' => true,
                    'newly_paid' => true,
                    'status' => 'paid',
                    'message' => 'Pelunasan tagihan fee COD berhasil! Fitur COD di tokomu sekarang aktif kembali.',
                ];
            }

            if ($isFailed) {
                $locked->status = CodFeePayment::STATUS_EXPIRED;
                $locked->save();

                return ['paid' => false, 'newly_paid' => false, 'status' => 'expired', 'message' => 'Transaksi pelunasan kedaluwarsa di Midtrans.'];
            }

            return ['paid' => false, 'newly_paid' => false, 'status' => strtolower($transactionStatus ?: 'pending'), 'message' => 'Menunggu pembayaran di Midtrans.'];
        });
    }

    protected function dispatchOrderPaidNotifications(Order $order, ?string $paymentType = null): void
    {
        $order->loadMissing(['buyer', 'store.user']);
        $channelLabel = $paymentType ? strtoupper(str_replace('_', ' ', $paymentType)) : 'Midtrans';
        $buyerUrl = route('buyer.order', $order->order_code);
        $sellerUrl = route('seller.order', $order->order_code);

        if ($order->buyer) {
            $title = "Pembayaran pesanan {$order->order_code} berhasil diverifikasi";
            $body = $order->payment_scheme === 'cod_dp'
                ? "DP 20% (".rp($order->dp_amount).") diterima via {$channelLabel}. Siapkan sisa tunai ".rp($order->remaining_cash).' saat serah terima.'
                : "Pembayaran ".rp($order->total_amount)." diterima via {$channelLabel}. Dana aman di escrow, silakan koordinasi titik temu dengan penjual.";

            try {
                $order->buyer->notify(new BankVerificationNotification($title, $body, 'approved', $buyerUrl, 'orders'));
            } catch (Throwable) {
            }

            try {
                if (! empty($order->buyer->email)) {
                    Mail::to($order->buyer->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: $title,
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Lihat Detail Pesanan',
                        ctaUrl: $buyerUrl
                    ));
                }
            } catch (Throwable) {
            }
        }

        $seller = $order->store?->user;
        if ($seller) {
            $sTitle = "Pesanan {$order->order_code} sudah dibayar";
            $sBody = ($order->buyer?->name ?? 'Pembeli')." telah menyelesaikan pembayaran via {$channelLabel}. Segera konfirmasi dan proses pesanan.";

            try {
                $seller->notify(new BankVerificationNotification($sTitle, $sBody, 'approved', $sellerUrl, 'orders'));
            } catch (Throwable) {
            }
        }
    }

    protected function dispatchPromotionPaidNotifications(Promotion $promotion, int $productCount = 1, ?string $paymentType = null): void
    {
        $admins = User::where('role', 'admin')->get();
        $adminUrl = route('admin.promotions');
        $storeName = $promotion->store?->name ?? 'Toko';
        $prodName = $promotion->product?->name ?? 'Produk';
        $totalPaid = (int) $promotion->price_paid * max(1, $productCount);
        $channelLabel = $paymentType ? ' via '.strtoupper(str_replace('_', ' ', $paymentType)) : '';

        $title = "Pengajuan Promosi Lunas: {$storeName}";
        $body = $productCount > 1
            ? "Toko {$storeName} telah melunasi Paket Promosi All-in-One untuk {$productCount} produk (total ".rp($totalPaid)."{$channelLabel}). Silakan tinjau untuk ditayangkan hari ini."
            : "Toko {$storeName} telah melunasi Paket Promosi All-in-One untuk produk \"{$prodName}\" (".rp($totalPaid)."{$channelLabel}). Silakan tinjau untuk ditayangkan hari ini.";

        foreach ($admins as $admin) {
            try {
                $admin->notify(new BankVerificationNotification($title, $body, 'pending', $adminUrl, 'orders'));
            } catch (Throwable) {
            }

            try {
                if (! empty($admin->email)) {
                    Mail::to($admin->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: 'Pengajuan Promosi Menunggu Persetujuan',
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Tinjau Promosi',
                        ctaUrl: $adminUrl
                    ));
                }
            } catch (Throwable) {
            }
        }
    }
}
