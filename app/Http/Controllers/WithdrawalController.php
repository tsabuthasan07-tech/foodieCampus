<?php

namespace App\Http\Controllers;

use App\Mail\BankVerificationMail;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use App\Notifications\BankVerificationNotification;
use App\Services\CloudinaryService;
use App\Services\SellerBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class WithdrawalController extends Controller
{
    /**
     * Penjual mengajukan pencairan saldo (POST /seller/withdrawals).
     */
    public function store(Request $request, SellerBalanceService $balanceService): RedirectResponse
    {
        $minAmount = SellerBalanceService::minAmount();
        $transferFee = SellerBalanceService::transferFee();

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$minAmount],
        ], [
            'amount.required' => 'Nominal penarikan wajib diisi.',
            'amount.integer' => 'Nominal penarikan harus berupa angka bulat.',
            'amount.min' => 'Minimal penarikan saldo adalah '.rp($minAmount).'.',
        ]);

        $requestedAmount = (int) $data['amount'];
        $errorMsg = null;
        $withdrawal = null;

        DB::transaction(function () use ($requestedAmount, $transferFee, $balanceService, &$errorMsg, &$withdrawal) {
            $store = Store::where('user_id', Auth::id())->lockForUpdate()->first();
            if (! $store) {
                $errorMsg = 'Toko penjual tidak ditemukan.';

                return;
            }

            $summary = $balanceService->summary($store);

            if (! $summary['can_withdraw']) {
                $errorMsg = $summary['cannot_withdraw_reason'] ?: 'Pengajuan pencairan belum memenuhi syarat.';

                return;
            }

            if ($requestedAmount > (int) $summary['withdrawable_balance']) {
                $errorMsg = 'Nominal penarikan melebihi Saldo Tersedia ('.rp($summary['withdrawable_balance']).').';

                return;
            }

            $withdrawal = Withdrawal::create([
                'store_id' => $store->id,
                'user_id' => Auth::id(),
                'amount' => $requestedAmount,
                'transfer_fee' => $transferFee,
                'net_amount' => max(0, $requestedAmount - $transferFee),
                'bank_name' => (string) $store->bank_name,
                'account_number' => (string) $store->bank_account_number,
                'account_holder' => (string) ($store->bank_account_holder ?: Auth::user()?->name ?? 'Penjual'),
                'status' => Withdrawal::STATUS_PENDING,
            ]);
        });

        if (! $withdrawal) {
            return back()->withInput()->with('toast', [
                'msg' => $errorMsg ?? 'Gagal mengajukan pencairan dana.',
                'ok' => false,
            ]);
        }

        $this->notifyAdminsNewWithdrawal($withdrawal->loadMissing(['store', 'user']));

        return redirect()->route('seller.earnings')->with('toast', [
            'msg' => 'Pengajuan pencairan '.rp($withdrawal->amount).' berhasil dikirim! Admin akan memproses maksimal 1x24 jam kerja.',
            'ok' => true,
        ]);
    }

    /**
     * Halaman Admin Pencairan Dana (KPI tersinkron + 2 Tab: Permintaan Pencairan & Saldo Toko Siap Cair).
     */
    public function adminIndex(Request $request, SellerBalanceService $balanceService)
    {
        $tab = $request->query('tab') === 'balances' ? 'balances' : 'requests';
        $filter = in_array($request->query('filter'), ['pending', 'completed', 'rejected', 'all'], true)
            ? (string) $request->query('filter')
            : 'pending';

        // 1. Hitung Saldo & Liabilitas seluruh toko secara real-time via SellerBalanceService
        $stores = Store::with('user')->get();
        $readyTotal = 0;
        $readyStoreCount = 0;
        $storeBalances = [];

        foreach ($stores as $st) {
            $sum = $balanceService->summary($st);
            $wb = (int) $sum['withdrawable_balance'];
            $pendingAmt = (int) $sum['pending_withdrawal_amount'];

            if ($sum['is_bank_verified'] && ($wb > 0 || $pendingAmt > 0)) {
                $readyTotal += ($wb + $pendingAmt);
                $readyStoreCount++;
            }

            if ($wb > 0 || $pendingAmt > 0) {
                $eligibilityLabel = match (true) {
                    $sum['can_withdraw'] => ['label' => 'Siap ditarik', 'tone' => 'green'],
                    $sum['has_pending_withdrawal'] => ['label' => 'Menunggu proses transfer', 'tone' => 'amber'],
                    ! $sum['is_bank_verified'] => ['label' => 'Rekening belum terverifikasi', 'tone' => 'red'],
                    $sum['cod_fee_debt'] > 0 => ['label' => 'Ada tagihan COD ('.rp($sum['cod_fee_debt']).')', 'tone' => 'amber'],
                    $sum['is_in_cooldown'] => ['label' => 'Menunggu jeda mingguan', 'tone' => 'gray'],
                    default => ['label' => 'Belum mencapai min. '.rp($sum['min_amount']), 'tone' => 'gray'],
                };

                $storeBalances[] = [
                    'store' => $st,
                    'summary' => $sum,
                    'withdrawable_balance' => $wb,
                    'pending_amount' => $pendingAmt,
                    'eligibility' => $eligibilityLabel,
                ];
            }
        }

        usort($storeBalances, fn ($a, $b) => ($b['withdrawable_balance'] + $b['pending_amount']) <=> ($a['withdrawable_balance'] + $a['pending_amount']));

        // 2. Hitung Ditahan Escrow & Komisi Platform
        $allOrders = Order::with('disputes')->get();
        $heldOrders = $allOrders->filter(fn (Order $o) => $o->heldEscrowAmount() > 0);
        $heldEscrow = (int) $heldOrders->sum(fn (Order $o) => $o->heldEscrowAmount());
        $completedOrders = $allOrders->filter(fn (Order $o) => $o->isWithdrawableForSeller());
        $platformCommission = (int) $completedOrders->sum(fn (Order $o) => Order::sellerCommissionFor((int) $o->subtotal) + (int) ($o->service_fee ?: Order::buyerServiceFee()));

        // 3. Permintaan Pencairan
        $reqCounts = [
            'pending' => Withdrawal::where('status', Withdrawal::STATUS_PENDING)->count(),
            'completed' => Withdrawal::where('status', Withdrawal::STATUS_COMPLETED)->count(),
            'rejected' => Withdrawal::where('status', Withdrawal::STATUS_REJECTED)->count(),
            'all' => Withdrawal::count(),
        ];

        $withdrawalsQuery = Withdrawal::with(['store.user', 'user', 'processor'])->latest('created_at');
        if ($filter !== 'all') {
            $withdrawalsQuery->where('status', $filter);
        }
        $withdrawals = $withdrawalsQuery->get();

        return view('admin.payouts', [
            'tab' => $tab,
            'filter' => $filter,
            'readyTotal' => $readyTotal,
            'readyCount' => $readyStoreCount,
            'heldEscrow' => $heldEscrow,
            'heldCount' => $heldOrders->count(),
            'platformCommission' => $platformCommission,
            'reqCounts' => $reqCounts,
            'withdrawals' => $withdrawals,
            'storeBalances' => $storeBalances,
        ]);
    }

    /**
     * Admin menyetujui & mengunggah bukti transfer pencairan (PATCH /admin/payouts/{withdrawal}/approve).
     */
    public function approve(Request $request, Withdrawal $withdrawal, CloudinaryService $cloudinary): RedirectResponse
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $data = $request->validate([
            'transfer_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'transfer_proof.required' => 'Bukti transfer wajib diunggah sebelum menyelesaikan pencairan.',
            'transfer_proof.image' => 'Bukti transfer harus berupa file gambar.',
            'transfer_proof.mimes' => 'Format bukti transfer harus JPG, PNG, atau WEBP.',
            'transfer_proof.max' => 'Ukuran bukti transfer maksimal 3 MB.',
        ]);

        if ($withdrawal->status !== Withdrawal::STATUS_PENDING) {
            return back()->with('toast', ['msg' => 'Permintaan pencairan ini sudah diproses sebelumnya.', 'ok' => false]);
        }

        $proofUrl = $cloudinary->upload($request->file('transfer_proof'), 'withdrawals', 1600);
        $note = filled($data['admin_note'] ?? null) ? trim((string) $data['admin_note']) : null;

        DB::transaction(function () use ($withdrawal, $proofUrl, $note, $admin) {
            $locked = Withdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Withdrawal::STATUS_PENDING) {
                return;
            }
            $locked->update([
                'status' => Withdrawal::STATUS_COMPLETED,
                'transfer_proof_url' => $proofUrl,
                'admin_note' => $note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);
        });

        $withdrawal->refresh()->loadMissing(['store', 'user']);
        $this->notifySellerWithdrawalOutcome($withdrawal, true, $note);

        return back()->with('toast', [
            'msg' => 'Pencairan '.rp($withdrawal->amount).' ke '.$withdrawal->bank_name.' selesai diproses & bukti transfer tersimpan.',
            'ok' => true,
        ]);
    }

    /**
     * Admin menolak permintaan pencairan (PATCH /admin/payouts/{withdrawal}/reject).
     * Saldo tersedia langsung pulih dan TIDAK memicu jeda mingguan 7 hari.
     */
    public function reject(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $data = $request->validate([
            'admin_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'admin_note.required' => 'Alasan penolakan wajib diisi.',
            'admin_note.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($withdrawal->status !== Withdrawal::STATUS_PENDING) {
            return back()->with('toast', ['msg' => 'Permintaan pencairan ini sudah diproses sebelumnya.', 'ok' => false]);
        }

        $note = trim((string) $data['admin_note']);

        DB::transaction(function () use ($withdrawal, $note, $admin) {
            $locked = Withdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Withdrawal::STATUS_PENDING) {
                return;
            }
            $locked->update([
                'status' => Withdrawal::STATUS_REJECTED,
                'admin_note' => $note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);
        });

        $withdrawal->refresh()->loadMissing(['store', 'user']);
        $this->notifySellerWithdrawalOutcome($withdrawal, false, $note);

        return back()->with('toast', [
            'msg' => 'Permintaan pencairan ditolak. Saldo telah dikembalikan ke Saldo Tersedia penjual tanpa memotong kuota mingguan.',
            'ok' => true,
        ]);
    }

    protected function notifyAdminsNewWithdrawal(Withdrawal $withdrawal): void
    {
        $admins = User::where('role', 'admin')->get();
        $url = route('admin.payouts');
        $storeName = $withdrawal->store?->name ?? 'Toko';
        $title = "Permintaan Pencairan Baru: {$storeName}";
        $body = "Toko {$storeName} mengajukan pencairan dana sebesar ".rp($withdrawal->amount)." ke {$withdrawal->bank_name} · {$withdrawal->account_number} (a.n. {$withdrawal->account_holder}). Gratis biaya transfer.";

        foreach ($admins as $admin) {
            try {
                $admin->notify(new BankVerificationNotification($title, $body, 'pending', $url, 'orders'));
            } catch (Throwable) {
            }
            try {
                if (! empty($admin->email)) {
                    Mail::to($admin->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: $title,
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Proses Pencairan Dana',
                        ctaUrl: $url
                    ));
                }
            } catch (Throwable) {
            }
        }
    }

    protected function notifySellerWithdrawalOutcome(Withdrawal $withdrawal, bool $approved, ?string $note): void
    {
        $seller = $withdrawal->user;
        if (! $seller) {
            return;
        }

        $url = route('seller.earnings');
        if ($approved) {
            $title = 'Pencairan Dana Berhasil Ditransfer!';
            $body = 'Pencairan sebesar '.rp($withdrawal->net_amount)." telah ditransfer ke {$withdrawal->bank_name} · {$withdrawal->account_number} (a.n. {$withdrawal->account_holder}) tanpa potongan biaya transfer. Kamu dapat melihat bukti transfer di halaman Pendapatan.";
        } else {
            $title = 'Permintaan Pencairan Dana Ditolak';
            $body = 'Permintaan pencairan sebesar '.rp($withdrawal->amount).' belum dapat diproses. Saldo telah dikembalikan ke Saldo Tersedia dan kamu dapat mengajukan ulang setelah perbaikan.';
        }

        try {
            $seller->notify(new BankVerificationNotification($title, $body, $approved ? 'approved' : 'rejected', $url, 'orders'));
        } catch (Throwable) {
        }

        try {
            if (! empty($seller->email)) {
                Mail::to($seller->email)->send(new BankVerificationMail(
                    mailSubject: "[FoodieCampus] {$title}",
                    heading: $title,
                    messageBody: $body,
                    reason: $note,
                    ctaLabel: 'Buka Halaman Pendapatan',
                    ctaUrl: $url
                ));
            }
        } catch (Throwable) {
        }
    }
}
