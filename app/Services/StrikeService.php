<?php

namespace App\Services;

use App\Mail\BankVerificationMail;
use App\Models\Dispute;
use App\Models\Store;
use App\Models\StrikeAuditLog;
use App\Models\User;
use App\Notifications\BankVerificationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StrikeService
{
    /**
     * Terapkan sistem sanksi 3-tier (Pembeli atau Penjual) secara atomik + tulis strike_audit_logs.
     *
     * @return array{level:int,summary:string,duration_days:?int}
     */
    public function issueStrike(
        string $targetType,
        User $targetUser,
        ?Store $targetStore,
        ?Dispute $dispute,
        User $admin,
        string $reason,
        string $durationMode = 'auto'
    ): array {
        $durationDays = null;
        $summary = '';

        if ($targetType === 'seller' && $targetStore) {
            $newLevel = min(3, (int) $targetStore->strike_count + 1);
            $targetStore->strike_count = $newLevel;
            $targetStore->suspension_reason = $reason;

            if ($durationMode === 'permanent' || $newLevel >= 3) {
                $targetStore->is_permanently_suspended = true;
                $targetStore->suspended_until = null;
                $targetStore->is_open = false;
                $targetUser->seller_verification_status = 'revoked';
                $summary = "Penjual {$targetStore->name} mendapat Strike {$newLevel}/3 (Toko dinonaktifkan permanen & lencana terverifikasi dicabut).";
            } elseif ($durationMode === '7d' || $newLevel === 2) {
                $durationDays = $durationMode === '7d' ? 7 : 3;
                $targetStore->suspended_until = now()->addDays($durationDays);
                $untilStr = $targetStore->suspended_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
                $summary = "Penjual {$targetStore->name} mendapat Strike {$newLevel}/3 (Toko dijeda sementara {$durationDays} hari hingga {$untilStr}).";
            } else {
                $summary = "Penjual {$targetStore->name} mendapat Strike 1/3 (Peringatan resmi).";
            }

            $targetStore->save();
            $targetUser->strike_count = max((int) $targetUser->strike_count, $newLevel);
            $targetUser->save();
        } else {
            $targetType = 'buyer';
            $newLevel = min(3, (int) $targetUser->strike_count + 1);
            $targetUser->strike_count = $newLevel;
            $targetUser->suspension_reason = $reason;

            if ($durationMode === 'permanent' || $newLevel >= 3) {
                $targetUser->cod_permanently_locked = true;
                $targetUser->cod_allowed = false;
                $targetUser->is_permanently_suspended = true;
                $targetUser->suspended_until = null;
                $summary = "Pembeli {$targetUser->name} mendapat Strike {$newLevel}/3 (COD terkunci permanen & akun dibekukan permanen).";
            } elseif ($durationMode === '7d' || $newLevel === 2) {
                $durationDays = $durationMode === '7d' ? 7 : 3;
                $targetUser->cod_permanently_locked = true;
                $targetUser->cod_allowed = false;
                $targetUser->suspended_until = now()->addDays($durationDays);
                $untilStr = $targetUser->suspended_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
                $summary = "Pembeli {$targetUser->name} mendapat Strike {$newLevel}/3 (COD terkunci permanen & akun dibekukan {$durationDays} hari hingga {$untilStr}).";
            } else {
                $durationDays = 7;
                $targetUser->cod_locked_until = now()->addDays(7);
                $untilStr = $targetUser->cod_locked_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
                $summary = "Pembeli {$targetUser->name} mendapat Strike 1/3 (Peringatan resmi & fitur COD dikunci 7 hari hingga {$untilStr}).";
            }

            $targetUser->save();
        }

        StrikeAuditLog::create([
            'target_type' => $targetType,
            'target_user_id' => $targetUser->id,
            'store_id' => $targetStore?->id,
            'dispute_id' => $dispute?->id,
            'action' => StrikeAuditLog::ACTION_STRIKE_ISSUED,
            'strike_level' => $newLevel,
            'duration_days' => $durationDays,
            'reason' => $reason,
            'admin_id' => $admin->id,
            'created_at' => now(),
        ]);

        return [
            'level' => $newLevel,
            'summary' => $summary,
            'duration_days' => $durationDays,
        ];
    }

    public function unlockBuyerCod(User $buyer, User $admin, string $reason): void
    {
        DB::transaction(function () use ($buyer, $admin, $reason) {
            $buyer->cod_allowed = true;
            $buyer->cod_permanently_locked = false;
            $buyer->cod_locked_until = null;
            $buyer->save();

            StrikeAuditLog::create([
                'target_type' => 'buyer',
                'target_user_id' => $buyer->id,
                'store_id' => null,
                'dispute_id' => null,
                'action' => StrikeAuditLog::ACTION_COD_UNLOCKED,
                'strike_level' => (int) $buyer->strike_count,
                'duration_days' => null,
                'reason' => $reason,
                'admin_id' => $admin->id,
                'created_at' => now(),
            ]);
        });

        $this->notifyRecovery(
            $buyer,
            'Fitur COD Akun Kamu Dibuka Kembali',
            'Admin Kampus telah membuka kembali akses metode pembayaran COD pada akunmu.',
            $reason,
            route('buyer.home')
        );
    }

    public function unsuspendTarget(string $targetType, User $user, ?Store $store, User $admin, string $reason): void
    {
        DB::transaction(function () use ($targetType, $user, $store, $admin, $reason) {
            if ($targetType === 'seller' && $store) {
                $store->is_permanently_suspended = false;
                $store->suspended_until = null;
                $store->suspension_reason = null;
                $store->is_open = true;
                $store->save();

                if ($user->seller_verification_status === 'revoked') {
                    $user->seller_verification_status = 'approved';
                    $user->save();
                }
            } else {
                $user->is_permanently_suspended = false;
                $user->suspended_until = null;
                $user->suspension_reason = null;
                $user->save();
            }

            StrikeAuditLog::create([
                'target_type' => $targetType,
                'target_user_id' => $user->id,
                'store_id' => $store?->id,
                'dispute_id' => null,
                'action' => StrikeAuditLog::ACTION_UNSUSPENDED,
                'strike_level' => $targetType === 'seller' && $store ? (int) $store->strike_count : (int) $user->strike_count,
                'duration_days' => null,
                'reason' => $reason,
                'admin_id' => $admin->id,
                'created_at' => now(),
            ]);
        });

        $url = $targetType === 'seller' ? route('seller.dashboard') : route('buyer.home');
        $title = $targetType === 'seller' ? 'Toko Kamu Diaktifkan Kembali' : 'Akun Kamu Diaktifkan Kembali';
        $body = $targetType === 'seller'
            ? 'Admin Kampus telah mengaktifkan kembali tokomu. Produkmu kini kembali tampil di katalog pembeli.'
            : 'Admin Kampus telah mengangkat pembekuan pada akunmu. Kamu dapat kembali bertransaksi seperti biasa.';

        $this->notifyRecovery($user, $title, $body, $reason, $url);
    }

    public function resetOrReduceStrike(string $targetType, User $user, ?Store $store, User $admin, int $newLevel, string $reason): void
    {
        $newLevel = max(0, min(2, $newLevel));

        DB::transaction(function () use ($targetType, $user, $store, $admin, $newLevel, $reason) {
            if ($targetType === 'seller' && $store) {
                $store->strike_count = $newLevel;
                if ($newLevel === 0) {
                    $store->is_permanently_suspended = false;
                    $store->suspended_until = null;
                    $store->suspension_reason = null;
                    $store->is_open = true;
                    if ($user->seller_verification_status === 'revoked') {
                        $user->seller_verification_status = 'approved';
                    }
                }
                $store->save();
                $user->strike_count = min((int) $user->strike_count, $newLevel);
                $user->save();
            } else {
                $user->strike_count = $newLevel;
                if ($newLevel === 0) {
                    $user->cod_allowed = true;
                    $user->cod_permanently_locked = false;
                    $user->cod_locked_until = null;
                    $user->is_permanently_suspended = false;
                    $user->suspended_until = null;
                    $user->suspension_reason = null;
                }
                $user->save();
            }

            StrikeAuditLog::create([
                'target_type' => $targetType,
                'target_user_id' => $user->id,
                'store_id' => $store?->id,
                'dispute_id' => null,
                'action' => StrikeAuditLog::ACTION_STRIKE_RESET,
                'strike_level' => $newLevel,
                'duration_days' => null,
                'reason' => $reason,
                'admin_id' => $admin->id,
                'created_at' => now(),
            ]);
        });

        $url = $targetType === 'seller' ? route('seller.dashboard') : route('buyer.home');
        $this->notifyRecovery(
            $user,
            'Pembaruan Status Strike Akun',
            "Admin Kampus telah menyesuaikan jumlah strike menjadi {$newLevel}/3.",
            $reason,
            $url
        );
    }

    protected function notifyRecovery(User $user, string $title, string $body, string $reason, string $url): void
    {
        try {
            $user->notify(new BankVerificationNotification($title, $body." Catatan: {$reason}", 'approved', $url, 'reports'));
        } catch (Throwable) {
        }

        try {
            if (! empty($user->email)) {
                Mail::to($user->email)->send(new BankVerificationMail(
                    mailSubject: "[FoodieCampus] {$title}",
                    heading: $title,
                    messageBody: $body,
                    reason: $reason,
                    ctaLabel: 'Buka FoodieCampus',
                    ctaUrl: $url
                ));
            }
        } catch (Throwable) {
        }
    }
}
