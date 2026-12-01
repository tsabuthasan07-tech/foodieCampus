<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Models\Withdrawal;
use Carbon\Carbon;

class SellerBalanceService
{
    public static function minAmount(): int
    {
        return (int) config('foodiecampus.withdrawal_min_amount', 30000);
    }

    public static function cooldownDays(): int
    {
        return (int) config('foodiecampus.withdrawal_cooldown_days', 7);
    }

    public static function transferFee(): int
    {
        return (int) config('foodiecampus.withdrawal_transfer_fee', 0);
    }

    /**
     * Single Source of Truth untuk Saldo Tersedia, Cooldown Mingguan, & Kelayakan Penarikan.
     * Digunakan identik oleh halaman Pendapatan Penjual dan halaman Pencairan Dana Admin.
     */
    public function summary(?Store $store): array
    {
        $minAmount = self::minAmount();
        $cooldownDays = self::cooldownDays();
        $transferFee = self::transferFee();

        if (! $store) {
            return [
                'midtrans_subtotal' => 0,
                'cod_subtotal' => 0,
                'total_revenue' => 0,
                'platform_fee' => 0,
                'completed_midtrans_net' => 0,
                'auto_deducted_cod_fees' => 0,
                'pending_withdrawal_amount' => 0,
                'total_withdrawn_amount' => 0,
                'reserved_or_paid_withdrawals' => 0,
                'withdrawable_balance' => 0,
                'held_amount' => 0,
                'cod_fee_debt' => 0,
                'frozen_dispute_count' => 0,
                'has_pending_withdrawal' => false,
                'pending_withdrawal' => null,
                'next_eligible_withdrawal_at' => null,
                'next_eligible_label' => null,
                'is_in_cooldown' => false,
                'is_bank_verified' => false,
                'can_withdraw' => false,
                'cannot_withdraw_reason' => 'Toko belum ditemukan.',
                'min_amount' => $minAmount,
                'cooldown_days' => $cooldownDays,
                'transfer_fee' => $transferFee,
            ];
        }

        $orders = Order::with('disputes')
            ->where('store_id', $store->id)
            ->get();

        $completedValid = $orders->filter(fn (Order $o) => $o->isWithdrawableForSeller());
        $midtransDone = $completedValid->filter(fn (Order $o) => ! $o->isPureCod());
        $codDone = $completedValid->filter(fn (Order $o) => $o->isPureCod());

        $midtransSubtotal = (int) $midtransDone->sum('subtotal');
        $codSubtotal = (int) $codDone->sum('subtotal');
        $platformFee = (int) $midtransDone->sum(fn (Order $o) => Order::sellerCommissionFor((int) $o->subtotal));
        $completedMidtransNet = max(0, $midtransSubtotal - $platformFee);
        $autoDeductedCodFees = (int) $orders->sum('cod_fee_deducted_from_balance');

        $pendingWithdrawal = Withdrawal::where('store_id', $store->id)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->latest('created_at')
            ->first();

        $pendingAmount = (int) Withdrawal::where('store_id', $store->id)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->sum('amount');

        $totalWithdrawn = (int) Withdrawal::where('store_id', $store->id)
            ->where('status', Withdrawal::STATUS_COMPLETED)
            ->sum('amount');

        $reservedOrPaid = $pendingAmount + $totalWithdrawn;
        $withdrawableBalance = max(0, $completedMidtransNet - $autoDeductedCodFees - $reservedOrPaid);

        $heldAmount = (int) $orders->sum(fn (Order $o) => $o->heldEscrowAmount());
        $codFeeDebt = (int) ($store->cod_fee_debt ?? 0);
        $frozenDisputeCount = $orders->where('is_disputed', true)->count();

        // Cooldown mingguan (7 hari) HANYA dihitung dari penarikan berstatus 'completed' (bukan 'rejected')
        $lastCompleted = Withdrawal::where('store_id', $store->id)
            ->where('status', Withdrawal::STATUS_COMPLETED)
            ->orderByDesc('processed_at')
            ->orderByDesc('created_at')
            ->first();

        $nextEligibleAt = null;
        $isInCooldown = false;
        if ($lastCompleted) {
            $baseTime = ($lastCompleted->processed_at ?? $lastCompleted->created_at)?->copy()->timezone('Asia/Jakarta');
            if ($baseTime) {
                $candidate = $baseTime->copy()->addDays($cooldownDays);
                if ($candidate->isFuture()) {
                    $nextEligibleAt = $candidate;
                    $isInCooldown = true;
                }
            }
        }

        $nextEligibleLabel = $nextEligibleAt
            ? $nextEligibleAt->format('d M Y, H.i').' WIB'
            : null;

        $isBankVerified = $store->bank_verification_status === 'verified'
            && ! empty($store->bank_name)
            && ! empty($store->bank_account_number);

        $reason = null;
        if (! $isBankVerified) {
            $reason = 'Verifikasi rekening terlebih dahulu';
        } elseif ($codFeeDebt > 0) {
            $reason = 'Lunasi tagihan COD sebelum menarik saldo';
        } elseif ($pendingWithdrawal !== null) {
            $reason = 'Pengajuan sebelumnya sedang diproses Admin';
        } elseif ($isInCooldown && $nextEligibleLabel) {
            $reason = "Kuota penarikan mingguan terpakai — tersedia lagi pada {$nextEligibleLabel}";
        } elseif ($withdrawableBalance < $minAmount) {
            $reason = 'Minimal penarikan '.rp($minAmount);
        }

        return [
            'midtrans_subtotal' => $midtransSubtotal,
            'cod_subtotal' => $codSubtotal,
            'total_revenue' => $midtransSubtotal + $codSubtotal,
            'platform_fee' => $platformFee,
            'completed_midtrans_net' => $completedMidtransNet,
            'auto_deducted_cod_fees' => $autoDeductedCodFees,
            'pending_withdrawal_amount' => $pendingAmount,
            'total_withdrawn_amount' => $totalWithdrawn,
            'reserved_or_paid_withdrawals' => $reservedOrPaid,
            'withdrawable_balance' => $withdrawableBalance,
            'held_amount' => $heldAmount,
            'cod_fee_debt' => $codFeeDebt,
            'frozen_dispute_count' => $frozenDisputeCount,
            'has_pending_withdrawal' => $pendingWithdrawal !== null,
            'pending_withdrawal' => $pendingWithdrawal,
            'next_eligible_withdrawal_at' => $nextEligibleAt,
            'next_eligible_label' => $nextEligibleLabel,
            'is_in_cooldown' => $isInCooldown,
            'is_bank_verified' => $isBankVerified,
            'can_withdraw' => $reason === null,
            'cannot_withdraw_reason' => $reason,
            'min_amount' => $minAmount,
            'cooldown_days' => $cooldownDays,
            'transfer_fee' => $transferFee,
        ];
    }
}
