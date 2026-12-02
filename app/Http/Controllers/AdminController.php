<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use App\Support\ViewPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    protected function pendingVerifications(): array
    {
        return User::with('store')
            ->where('seller_verification_status', 'pending')
            ->latest('updated_at')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username ?? '—',
                'nim' => $u->nim ?? '—',
                'angkatan' => $u->angkatan ?? '—',
                'fakultas' => $u->fakultas ?? '—',
                'prodi' => $u->prodi ?? '—',
                'email' => $u->email,
                'campus_email' => $u->campus_email ?? '—',
                'store_name' => $u->store?->name ?? '—',
                'store_logo' => $u->store?->logo,
                'phone' => $u->phone ?? $u->store?->phone ?? '—',
                'role' => 'Calon Penjual',
                'role_key' => $u->role,
                'time' => $u->updated_at?->diffForHumans() ?? 'Baru saja',
            ])
            ->all();
    }

    protected function pendingModeration(): array
    {
        return Product::with(['store', 'category'])
            ->where('moderation_status', 'pending')
            ->latest()
            ->get()
            ->map(fn (Product $p) => ViewPresenter::product($p))
            ->all();
    }

    protected function openDisputes(): array
    {
        return Dispute::with(['order.buyer', 'order.store', 'reporter'])
            ->where('status', 'open')
            ->latest()
            ->get()
            ->map(fn (Dispute $d) => ViewPresenter::dispute($d))
            ->all();
    }

    protected function allPayouts(): array
    {
        return Payout::with('store.user')
            ->latest()
            ->get()
            ->map(fn (Payout $p) => ViewPresenter::payout($p))
            ->all();
    }

    public function dashboard()
    {
        $orders = Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Order $o) => ViewPresenter::order($o))
            ->all();

        $totalUsers = User::count();
        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();
        $activeSellers = Store::count();
        $newStoresThisMonth = Store::where('created_at', '>=', now()->startOfMonth())->count();
        $gmvThisMonth = (int) Order::where('created_at', '>=', now()->startOfMonth())
            ->where('order_status', '>=', 0)
            ->sum('total_amount');
        $totalTransactions = Order::count();
        $completedTransactions = Order::where('order_status', 3)->count();
        $pendingBankCount = Store::where('bank_verification_status', 'pending')->count();

        // Grafik transaksi nyata 7 hari terakhir (WIB)
        $dayNames = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $todayJkt = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
        $recentOrders = Order::where('created_at', '>=', $todayJkt->copy()->subDays(6)->timezone('UTC'))->get(['created_at', 'total_amount', 'order_status']);

        $dailyCounts = [];
        $weeklyTxCount = 0;
        $weeklyGmv = 0;

        for ($i = 6; $i >= 0; $i--) {
            $day = $todayJkt->copy()->subDays($i);
            $dayOrders = $recentOrders->filter(fn (Order $o) => $o->created_at && $o->created_at->copy()->timezone('Asia/Jakarta')->isSameDay($day));
            $cnt = $dayOrders->count();
            $weeklyTxCount += $cnt;
            $weeklyGmv += (int) $dayOrders->where('order_status', '>=', 0)->sum('total_amount');
            $dailyCounts[] = [
                'label' => $dayNames[$day->dayOfWeekIso] ?? $day->format('D'),
                'count' => $cnt,
                'is_today' => $i === 0,
            ];
        }

        $maxDaily = max(1, (int) collect($dailyCounts)->max('count'));
        $chart = array_map(fn (array $d) => [
            $d['label'],
            $d['count'] > 0 ? max(12, (int) round(($d['count'] / $maxDaily) * 100)) : 0,
            $d['count'],
            $d['is_today'],
        ], $dailyCounts);

        return view('admin.dashboard', [
            'verify' => $this->pendingVerifications(),
            'moderation' => $this->pendingModeration(),
            'disputes' => $this->openDisputes(),
            'payouts' => $this->allPayouts(),
            'orders' => $orders,
            'totalUsers' => $totalUsers,
            'newUsersThisMonth' => $newUsersThisMonth,
            'activeSellers' => $activeSellers,
            'newStoresThisMonth' => $newStoresThisMonth,
            'gmvThisMonth' => $gmvThisMonth,
            'totalTransactions' => $totalTransactions,
            'completedTransactions' => $completedTransactions,
            'pendingBankCount' => $pendingBankCount,
            'weeklyTxCount' => $weeklyTxCount,
            'weeklyGmv' => $weeklyGmv,
            'chart' => $chart,
        ]);
    }

    public function verify()
    {
        return view('admin.verify', ['verify' => $this->pendingVerifications()]);
    }

    public function bankVerifications(Request $request)
    {
        $filter = (string) $request->query('status', 'pending');
        if (! in_array($filter, ['pending', 'verified', 'rejected', 'all'], true)) {
            $filter = 'pending';
        }

        $counts = [
            'pending' => Store::where('bank_verification_status', 'pending')->count(),
            'verified' => Store::where('bank_verification_status', 'verified')->count(),
            'rejected' => Store::where('bank_verification_status', 'rejected')->count(),
        ];
        $counts['all'] = $counts['pending'] + $counts['verified'] + $counts['rejected'];

        $query = Store::with('user')
            ->whereIn('bank_verification_status', ['pending', 'verified', 'rejected']);

        if ($filter !== 'all') {
            $query->where('bank_verification_status', $filter);
        } else {
            $query->orderByRaw("CASE WHEN bank_verification_status = 'pending' THEN 0 WHEN bank_verification_status = 'rejected' THEN 1 ELSE 2 END");
        }

        $stores = $query->latest('updated_at')->get();

        return view('admin.bank-verifications', [
            'stores' => $stores,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function approveBankVerification(Store $store)
    {
        $store->loadMissing('user');

        $store->update([
            'bank_verification_status' => 'verified',
            'bank_verified_at' => now(),
            'bank_rejection_reason' => null,
        ]);

        $seller = $store->user;
        if ($seller) {
            $title = 'Rekening Pencairan Terverifikasi';
            $body = "Rekening {$store->bank_name} ({$store->bank_account_number}) a.n. {$store->bank_account_holder} untuk toko {$store->name} telah disetujui admin. Pencairan dana kini aktif.";
            $storeUrl = route('seller.store').'#rekening-pencairan';

            try {
                $seller->notify(new \App\Notifications\BankVerificationNotification(
                    $title,
                    $body,
                    'verified',
                    $storeUrl
                ));
            } catch (\Throwable) {
            }

            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(
                        new \App\Mail\BankVerificationMail(
                            mailSubject: "[FoodieCampus] {$title}",
                            heading: $title,
                            messageBody: $body,
                            reason: null,
                            ctaLabel: 'Lihat Profil Toko',
                            ctaUrl: $storeUrl
                        )
                    );
                }
            } catch (\Throwable) {
            }
        }

        return back()->with('toast', [
            'msg' => "Rekening toko {$store->name} berhasil diverifikasi.",
            'ok' => true,
        ]);
    }

    public function rejectBankVerification(Request $request, Store $store)
    {
        $data = $request->validate([
            'bank_rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'bank_rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'bank_rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'bank_rejection_reason.max' => 'Alasan penolakan maksimal 255 karakter.',
        ]);

        $reason = trim($data['bank_rejection_reason']);
        $store->loadMissing('user');

        $store->update([
            'bank_verification_status' => 'rejected',
            'bank_rejection_reason' => $reason,
            'bank_verified_at' => null,
        ]);

        $seller = $store->user;
        if ($seller) {
            $title = 'Verifikasi Rekening Pencairan Ditolak';
            $body = "Pengajuan rekening {$store->bank_name} ({$store->bank_account_number}) a.n. {$store->bank_account_holder} untuk toko {$store->name} ditolak oleh admin. Silakan perbaiki data rekening lalu ajukan ulang.";
            $storeUrl = route('seller.store').'#rekening-pencairan';

            try {
                $seller->notify(new \App\Notifications\BankVerificationNotification(
                    $title,
                    "{$body} Alasan: {$reason}",
                    'rejected',
                    $storeUrl
                ));
            } catch (\Throwable) {
            }

            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(
                        new \App\Mail\BankVerificationMail(
                            mailSubject: "[FoodieCampus] {$title}",
                            heading: $title,
                            messageBody: $body,
                            reason: $reason,
                            ctaLabel: 'Perbaiki Data Rekening',
                            ctaUrl: $storeUrl
                        )
                    );
                }
            } catch (\Throwable) {
            }
        }

        return back()->with('toast', [
            'msg' => "Verifikasi rekening toko {$store->name} telah ditolak.",
            'ok' => true,
        ]);
    }

    public function users()
    {
        $users = User::with('store')
            ->latest()
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username ?? '—',
                'email' => $u->email,
                'campus_email' => $u->campus_email,
                'nim' => $u->nim ?? '—',
                'store_name' => $u->store?->name,
                'role_raw' => $u->role,
                'role' => match ($u->role) {
                    'seller' => 'Penjual',
                    'admin' => 'Admin',
                    default => 'Pembeli',
                },
                'status' => match (true) {
                    $u->seller_verification_status === 'pending' => 'Pengajuan Penjual',
                    ! $u->cod_allowed => 'COD Diblokir',
                    default => 'Aktif',
                },
                'strike_count' => (int) $u->strike_count,
                'cod_allowed' => (bool) $u->cod_allowed,
            ])
            ->all();

        return view('admin.users', [
            'users' => $users,
            'pendingSellers' => $this->pendingVerifications(),
        ]);
    }

    public function approveSeller(int $id)
    {
        $user = User::with('store')->findOrFail($id);

        DB::transaction(function () use ($user) {
            $user->update([
                'role' => 'seller',
                'is_verified' => true,
                'seller_verification_status' => 'approved',
                'seller_rejection_note' => null,
            ]);

            if ($user->store) {
                $user->store->update(['is_open' => true]);
            }
        });

        \App\Support\CacheHelper::clearAdminBadges();

        $storeName = $user->store?->name ?: 'Tokomu';
        $title = 'Pengajuan Penjual Disetujui';
        $body = "Selamat! Toko {$storeName} telah disetujui dan aktif. Kamu sekarang dapat mulai menambahkan menu dan menerima pesanan.";
        $url = route('seller.dashboard');

        try {
            $user->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'approved', $url, 'seller_verification'));
        } catch (\Throwable) {
        }

        try {
            if (! empty($user->email)) {
                Mail::to($user->email)->send(new \App\Mail\BankVerificationMail(
                    mailSubject: "[FoodieCampus] {$title}",
                    heading: $title,
                    messageBody: $body,
                    reason: null,
                    ctaLabel: 'Buka Dashboard Penjual',
                    ctaUrl: $url
                ));
            }
        } catch (\Throwable) {
        }

        return back()->with('toast', [
            'msg' => "Pengajuan penjual {$user->name} disetujui! Role diubah menjadi Penjual dan toko kini aktif.",
            'ok' => true,
        ]);
    }

    public function rejectSeller(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi sebelum menolak pengajuan.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $user = User::with('store')->findOrFail($id);
        $reason = trim($data['reason']);

        DB::transaction(function () use ($user, $reason) {
            $user->update([
                'seller_verification_status' => 'rejected',
                'seller_rejection_note' => $reason,
            ]);

            if ($user->store) {
                $user->store->update(['is_open' => false]);
            }
        });

        \App\Support\CacheHelper::clearAdminBadges();

        $storeName = $user->store?->name ?: 'Tokomu';
        $title = 'Pengajuan Penjual Ditolak';
        $body = "Pengajuan toko {$storeName} belum dapat disetujui. Alasan: {$reason}. Silakan perbaiki data dan ajukan kembali.";
        $url = route('buyer.upgrade-seller');

        try {
            $user->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'rejected', $url, 'seller_verification'));
        } catch (\Throwable) {
        }

        try {
            if (! empty($user->email)) {
                Mail::to($user->email)->send(new \App\Mail\BankVerificationMail(
                    mailSubject: "[FoodieCampus] {$title}",
                    heading: $title,
                    messageBody: $body,
                    reason: $reason,
                    ctaLabel: 'Perbaiki Pengajuan Penjual',
                    ctaUrl: $url
                ));
            }
        } catch (\Throwable) {
        }

        return back()->with('toast', [
            'msg' => "Pengajuan penjual {$user->name} ditolak beserta catatan perbaikan.",
            'ok' => true,
        ]);
    }

    public function destroyUser(User $user)
    {
        // 1. Proteksi Akun Admin & akun sendiri yang sedang login
        if ($user->role === 'admin' || (int) $user->id === (int) Auth::id()) {
            return back()->with('toast', [
                'msg' => 'Akun Admin tidak dapat dihapus.',
                'ok' => false,
            ]);
        }

        // 2. Cek transaksi berjalan / dana belum selesai (pembeli maupun penjual)
        $storeIds = Store::where('user_id', $user->id)->pluck('id')->all();

        $hasActiveBuyerOrders = Order::where('buyer_id', $user->id)
            ->where(function ($q) {
                $q->whereIn('order_status', [0, 1, 2])
                    ->orWhere('is_disputed', true)
                    ->orWhereIn('payment_status', ['paid_held', 'dp_paid']);
            })
            ->exists();

        $hasActiveSellerOrders = ! empty($storeIds) && Order::whereIn('store_id', $storeIds)
            ->where(function ($q) {
                $q->whereIn('order_status', [0, 1, 2])
                    ->orWhere('is_disputed', true)
                    ->orWhereIn('payment_status', ['paid_held', 'dp_paid']);
            })
            ->exists();

        $hasOpenDisputes = Dispute::where('status', Dispute::STATUS_OPEN)
            ->where(function ($q) use ($user) {
                $q->where('reporter_id', $user->id)
                    ->orWhere('reported_user_id', $user->id);
            })
            ->exists();

        $hasPendingWithdrawal = Withdrawal::where('user_id', $user->id)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->exists();

        $hasUnpaidCodDebt = ! empty($storeIds) && Store::whereIn('id', $storeIds)
            ->where('cod_fee_debt', '>', 0)
            ->exists();

        if ($hasActiveBuyerOrders || $hasActiveSellerOrders || $hasOpenDisputes || $hasPendingWithdrawal || $hasUnpaidCodDebt) {
            return back()->with('toast', [
                'msg' => 'Akun tidak dapat dihapus karena masih memiliki pesanan aktif atau dana transaksi yang belum selesai.',
                'ok' => false,
            ]);
        }

        // 3. Proses Soft Delete + Anonimisasi di dalam DB::transaction
        DB::transaction(function () use ($user, $storeIds) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! empty($storeIds)) {
                Store::whereIn('id', $storeIds)->update([
                    'is_open' => false,
                    'is_permanently_suspended' => true,
                    'suspension_reason' => 'Akun penjual telah dihapus oleh Admin.',
                ]);

                Product::whereIn('store_id', $storeIds)->update([
                    'is_active' => false,
                ]);

                Promotion::whereIn('store_id', $storeIds)
                    ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                    ->update([
                        'status' => Promotion::STATUS_EXPIRED,
                        'expires_at' => now(),
                    ]);
            }

            CartItem::where('user_id', $lockedUser->id)->delete();

            $lockedUser->forceFill([
                'name' => 'Pengguna Terhapus',
                'email' => 'deleted_'.$lockedUser->id.'_'.time().'@deleted.foodiecampus.local',
                'username' => null,
                'campus_email' => null,
                'nim' => null,
                'phone' => null,
                'angkatan' => null,
                'fakultas' => null,
                'prodi' => null,
                'otp_code' => null,
                'otp_expires_at' => null,
                'email_verified_at' => null,
                'is_verified' => false,
                'password' => Hash::make(Str::random(32)),
                'remember_token' => null,
            ])->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $lockedUser->id)->delete();
            }

            $lockedUser->delete();
        });

        return back()->with('toast', [
            'msg' => 'Akun berhasil dihapus dan data pribadinya telah dianonimkan.',
            'ok' => true,
        ]);
    }

    public function categories()
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'count' => (int) $c->products_count,
                'active' => (bool) $c->is_active,
            ])
            ->all();

        return view('admin.categories', ['categories' => $categories]);
    }

    public function moderation()
    {
        $pendingProducts = Product::with(['store', 'category', 'images'])
            ->where('moderation_status', 'pending')
            ->latest()
            ->get();

        $moderationHistory = Product::with(['store', 'category', 'images'])
            ->whereIn('moderation_status', ['approved', 'rejected'])
            ->orderByRaw('COALESCE(moderated_at, updated_at) DESC')
            ->limit(20)
            ->get();

        return view('admin.moderation', [
            'pendingProducts' => $pendingProducts,
            'moderationHistory' => $moderationHistory,
        ]);
    }

    public function approveProduct(Product $product)
    {
        $product->loadMissing('store.user');

        $product->update([
            'moderation_status' => 'approved',
            'moderated_at' => now(),
            'moderation_note' => null,
            'is_active' => true,
        ]);

        $seller = $product->store?->user;
        if ($seller) {
            $title = 'Produk Disetujui Admin';
            $body = "Produk \"{$product->name}\" telah disetujui admin dan kini tampil di katalog pembeli FoodieCampus.";
            $url = route('seller.products');

            try {
                $seller->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'approved', $url));
            } catch (\Throwable) {
            }

            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(new \App\Mail\BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}: {$product->name}",
                        heading: $title,
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Lihat Daftar Produk',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }

        \App\Support\CacheHelper::clearAdminBadges();
        \App\Support\CacheHelper::clearPromotions();

        return back()->with('toast', [
            'msg' => "Produk \"{$product->name}\" disetujui dan langsung tampil di katalog pembeli.",
            'ok' => true,
        ]);
    }

    public function rejectProduct(Request $request, Product $product)
    {
        $data = $request->validate([
            'moderation_note' => ['nullable', 'string', 'max:255'],
        ]);

        $note = filled($data['moderation_note'] ?? null) ? trim((string) $data['moderation_note']) : null;
        $product->loadMissing('store.user');

        $product->update([
            'moderation_status' => 'rejected',
            'moderated_at' => now(),
            'moderation_note' => $note,
            'is_active' => false,
        ]);

        \App\Support\CacheHelper::clearAdminBadges();
        \App\Support\CacheHelper::clearPromotions();

        $seller = $product->store?->user;
        if ($seller) {
            $title = 'Produk Ditolak saat Moderasi';
            $body = "Produk \"{$product->name}\" belum dapat ditampilkan di katalog pembeli.".($note ? " Catatan: {$note}" : '');
            $url = route('seller.products');

            try {
                $seller->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'rejected', $url));
            } catch (\Throwable) {
            }

            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(new \App\Mail\BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}: {$product->name}",
                        heading: $title,
                        messageBody: $body,
                        reason: $note,
                        ctaLabel: 'Perbaiki Produk',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }

        return back()->with('toast', [
            'msg' => "Produk \"{$product->name}\" telah ditolak.",
            'ok' => true,
        ]);
    }

    public function promotions()
    {
        return view('admin.promotions', ['promos' => []]);
    }

    public function transactions()
    {
        $ordersCollection = Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category'])
            ->latest()
            ->get();

        $orders = $ordersCollection->map(fn (Order $o) => ViewPresenter::order($o))->all();

        $gmv = (int) $ordersCollection->sum('total_amount');
        $held = (int) $ordersCollection
            ->whereIn('payment_status', ['paid_held', 'dp_paid'])
            ->sum(fn (Order $o) => $o->payment_status === 'dp_paid' ? $o->dp_amount : $o->total_amount);

        return view('admin.transactions', [
            'orders' => $orders,
            'gmv' => $gmv,
            'held' => $held,
            'disputeCount' => Dispute::where('status', 'open')->count(),
        ]);
    }

    public function disputes()
    {
        return view('admin.disputes', ['disputes' => $this->openDisputes()]);
    }

    public function resolveDispute(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:refunded_buyer,released_seller'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $dispute = Dispute::with(['order.buyer'])->findOrFail($id);

        if ($dispute->status !== 'open') {
            return back()->with('toast', ['msg' => 'Sengketa ini sudah diselesaikan sebelumnya.', 'ok' => false]);
        }

        $strikeMessage = '';

        DB::transaction(function () use ($dispute, $data, &$strikeMessage) {
            $dispute->update([
                'status' => $data['decision'],
                'admin_note' => $data['admin_note'] ?? null,
            ]);

            $order = $dispute->order;
            if (! $order) {
                return;
            }

            if ($data['decision'] === 'refunded_buyer') {
                $order->update([
                    'payment_status' => 'refunded',
                    'order_status' => -1,
                ]);
            } else {
                $order->update([
                    'payment_status' => 'released',
                ]);

                // Pembeli dinyatakan bersalah (misalnya no-show COD): +1 strike, blokir COD jika strike >= 2
                if ($buyer = $order->buyer) {
                    $buyer->strike_count = (int) $buyer->strike_count + 1;
                    if ($buyer->strike_count >= 2) {
                        $buyer->cod_allowed = false;
                        $strikeMessage = " Pembeli {$buyer->shortName()} mendapat strike ke-{$buyer->strike_count} dan fitur COD otomatis dikunci.";
                    } else {
                        $strikeMessage = " Pembeli {$buyer->shortName()} mendapat strike ke-{$buyer->strike_count}.";
                    }
                    $buyer->save();
                }
            }
        });

        $msg = $data['decision'] === 'refunded_buyer'
            ? 'Sengketa ditutup: dana dikembalikan ke pembeli (refunded).'
            : 'Sengketa ditutup: dana diteruskan ke penjual.'.$strikeMessage;

        return back()->with('toast', ['msg' => $msg, 'ok' => true]);
    }

    public function payouts()
    {
        $payouts = $this->allPayouts();
        $ready = array_filter($payouts, fn ($p) => $p['raw_status'] === 'ready');

        $allOrders = Order::with('disputes')->get();
        $heldOrders = $allOrders->filter(fn (Order $o) => $o->heldEscrowAmount() > 0);
        $heldEscrow = (int) $heldOrders->sum(fn (Order $o) => $o->heldEscrowAmount());
        $completedOrders = $allOrders->filter(fn (Order $o) => $o->isWithdrawableForSeller());
        $platformCommission = (int) $completedOrders->sum(fn (Order $o) => Order::sellerCommissionFor((int) $o->subtotal) + (int) ($o->service_fee ?: Order::buyerServiceFee()));

        return view('admin.payouts', [
            'payouts' => $payouts,
            'readyCount' => count($ready),
            'readyTotal' => array_sum(array_column($ready, 'amount')),
            'heldEscrow' => $heldEscrow,
            'heldCount' => $heldOrders->count(),
            'platformCommission' => $platformCommission,
        ]);
    }

    public function orderDetail(string $id)
    {
        $order = Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category', 'conversation.messages.sender', 'messages.sender'])
            ->where(function ($q) use ($id) {
                $q->where('order_code', $id);
                if (ctype_digit($id)) {
                    $q->orWhere('id', (int) $id);
                }
            })
            ->firstOrFail();

        return view('admin.order-detail', ['o' => ViewPresenter::order($order)]);
    }

    public function productPreview(Product $product)
    {
        $product->load(['store.user', 'category', 'images', 'optionGroups.options']);

        return view('admin.product-preview', [
            'p' => ViewPresenter::product($product),
            'product' => $product,
        ]);
    }
}
