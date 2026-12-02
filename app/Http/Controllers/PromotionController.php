<?php

namespace App\Http\Controllers;

use App\Mail\BankVerificationMail;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionPackage;
use App\Models\Store;
use App\Models\User;
use App\Notifications\BankVerificationNotification;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PromotionController extends Controller
{
    /* =========================================================================
       SELLER: PAKET PROMOSI ALL-IN-ONE (1–2 PRODUK SEKALIGUS, WIB)
    ========================================================================= */

    public function sellerIndex(): View
    {
        Promotion::releaseExpiredHolds();

        $store = Store::where('user_id', Auth::id())->first();
        $today = Promotion::todayWib();

        $package = PromotionPackage::allInOne()
            ?? PromotionPackage::where('is_active', true)->orderBy('id')->first();

        $globalUsed = Promotion::whereDate('promo_date', $today)
            ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
            ->count();

        $dailyQuota = (int) ($package?->daily_quota ?? 5);
        $globalRemaining = max(0, $dailyQuota - $globalUsed);

        $sellerUsedToday = $store
            ? Promotion::where('store_id', $store->id)
                ->whereDate('promo_date', $today)
                ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                ->count()
            : 0;

        $sellerRemaining = max(0, Promotion::MAX_PER_SELLER_PER_DAY - $sellerUsedToday);
        $maxSelectable = ($package && $package->is_active)
            ? min($sellerRemaining, $globalRemaining)
            : 0;

        $bookedTodayProductIds = $store
            ? Promotion::where('store_id', $store->id)
                ->whereDate('promo_date', $today)
                ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $eligibleProducts = $store
            ? Product::with('images')
                ->where('store_id', $store->id)
                ->where('moderation_status', 'approved')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->filter(function (Product $p) use ($bookedTodayProductIds) {
                    if (in_array((int) $p->id, $bookedTodayProductIds, true)) {
                        return false;
                    }
                    if ($p->is_preorder) {
                        return (int) $p->quota > 0;
                    }
                    if ($p->ready_stock_mode === 'out_of_stock' || $p->is_ready_available === false) {
                        return false;
                    }
                    if ($p->ready_stock_mode === 'limited') {
                        return (int) ($p->ready_stock_qty ?? 0) > 0;
                    }

                    return true;
                })
                ->values()
            : collect();

        $myPromotions = $store
            ? Promotion::with(['product.images', 'package'])
                ->where('store_id', $store->id)
                ->latest()
                ->limit(30)
                ->get()
            : collect();

        return view('seller.promo', [
            'store' => $store,
            'todayWib' => $today,
            'package' => $package,
            'globalUsed' => $globalUsed,
            'globalRemaining' => $globalRemaining,
            'sellerUsedToday' => $sellerUsedToday,
            'sellerRemaining' => $sellerRemaining,
            'maxSellerPerDay' => Promotion::MAX_PER_SELLER_PER_DAY,
            'maxSelectable' => $maxSelectable,
            'eligibleProducts' => $eligibleProducts,
            'myPromotions' => $myPromotions,
        ]);
    }

    public function store(Request $request, MidtransService $midtrans): JsonResponse
    {
        Promotion::releaseExpiredHolds();

        $store = Store::where('user_id', Auth::id())->first();
        if (! $store) {
            return response()->json(['ok' => false, 'message' => 'Toko penjual belum ditemukan.'], 403);
        }

        if ($store->isSuspended()) {
            return response()->json([
                'ok' => false,
                'message' => 'Pengajuan promosi dikunci sementara karena toko sedang dalam masa pembekuan ('.($store->suspensionLabel() ?: 'dijeda').').',
            ], 403);
        }

        $minProductPrice = (int) config('foodiecampus.min_product_price', 5000);

        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:1', 'max:2'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'tagline' => ['nullable', 'string', 'max:80'],
            'discounts' => ['nullable', 'array'],
            'discounts.*.discount_type' => ['nullable', 'in:none,real_discount,markup_discount'],
            'discounts.*.promo_price' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'discounts.*.markup_percentage' => ['nullable', 'integer', 'min:1'],
            'discounts.*.tagline' => ['nullable', 'string', 'max:80'],
        ], [
            'product_ids.required' => 'Pilih minimal 1 produk untuk dipromosikan.',
            'product_ids.min' => 'Pilih minimal 1 produk untuk dipromosikan.',
            'product_ids.max' => 'Maksimal 2 produk dapat dipilih sekaligus.',
            'product_ids.*.distinct' => 'Produk yang dipilih tidak boleh sama.',
            'tagline.max' => 'Tagline promosi maksimal 80 karakter.',
            'discounts.*.discount_type.in' => 'Mode diskon promosi tidak valid.',
            'discounts.*.promo_price.integer' => 'Harga diskon harus berupa angka bulat.',
            'discounts.*.markup_percentage.integer' => 'Persentase kenaikan harus berupa angka bulat.',
            'discounts.*.markup_percentage.min' => 'Persentase kenaikan minimal 1%.',
            'discounts.*.tagline.max' => 'Tagline promosi masing-masing produk maksimal 80 karakter.',
        ]);

        $rawDiscounts = is_array($data['discounts'] ?? null) ? $data['discounts'] : [];

        $productIds = array_values(array_unique(array_map('intval', $data['product_ids'])));
        $requestedCount = count($productIds);

        // Validasi semua produk milik penjual, aktif, lulus moderasi, dan stok tersedia
        $products = Product::where('store_id', $store->id)
            ->where('moderation_status', 'approved')
            ->where('is_active', true)
            ->whereIn('id', $productIds)
            ->get();

        if ($products->count() !== $requestedCount) {
            return response()->json([
                'ok' => false,
                'message' => 'Semua produk yang dipilih harus milik tokomu, aktif, dan sudah lulus moderasi admin.',
            ], 422);
        }

        $discountPlan = [];
        foreach ($products as $product) {
            $isOutOfStock = $product->is_preorder
                ? (int) $product->quota <= 0
                : ($product->ready_stock_mode === 'out_of_stock'
                    || $product->is_ready_available === false
                    || ($product->ready_stock_mode === 'limited' && (int) ($product->ready_stock_qty ?? 0) <= 0));

            if ($isOutOfStock) {
                return response()->json([
                    'ok' => false,
                    'message' => "Produk \"{$product->name}\" sedang habis stok atau kuota PO sehingga tidak dapat dipromosikan.",
                ], 422);
            }

            $cfg = $rawDiscounts[(string) $product->id] ?? $rawDiscounts[$product->id] ?? [];
            $itemTagline = filled($cfg['tagline'] ?? null)
                ? trim((string) $cfg['tagline'])
                : (filled($data['tagline'] ?? null) ? trim((string) $data['tagline']) : null);
            $mode = (string) ($cfg['discount_type'] ?? 'none');
            if (! in_array($mode, ['none', 'real_discount', 'markup_discount'], true)) {
                $mode = 'none';
            }

            if ($mode === 'real_discount') {
                $pPrice = isset($cfg['promo_price']) && $cfg['promo_price'] !== '' ? (int) $cfg['promo_price'] : null;
                if ((int) $product->price <= $minProductPrice) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Produk \"{$product->name}\" (harga normal ".rp($product->price).") tidak memenuhi syarat Harga Promo karena harga promo wajib minimal ".rp($minProductPrice).'.',
                    ], 422);
                }
                if ($pPrice === null || $pPrice < $minProductPrice || $pPrice >= (int) $product->price) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Harga Promo untuk \"{$product->name}\" wajib minimal ".rp($minProductPrice).' dan lebih murah dari harga normal ('.rp($product->price).').',
                    ], 422);
                }
                $discountPlan[$product->id] = [
                    'discount_type' => 'real_discount',
                    'promo_price' => $pPrice,
                    'markup_percentage' => null,
                    'display_original_price' => null,
                    'tagline' => $itemTagline,
                ];
            } elseif ($mode === 'markup_discount') {
                $pct = isset($cfg['markup_percentage']) && $cfg['markup_percentage'] !== '' ? (int) $cfg['markup_percentage'] : 0;
                if ($pct < 1) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Persentase kenaikan untuk \"{$product->name}\" minimal 1%.",
                    ], 422);
                }
                $displayOriginal = (int) round((int) $product->price * (1 + ($pct / 100)));
                $discountPlan[$product->id] = [
                    'discount_type' => 'markup_discount',
                    'promo_price' => null,
                    'markup_percentage' => $pct,
                    'display_original_price' => $displayOriginal,
                    'tagline' => $itemTagline,
                ];
            } else {
                $discountPlan[$product->id] = [
                    'discount_type' => 'none',
                    'promo_price' => null,
                    'markup_percentage' => null,
                    'display_original_price' => null,
                    'tagline' => $itemTagline,
                ];
            }
        }

        $today = Promotion::todayWib();
        $errorMessage = null;
        $midtransOrderId = null;

        /** @var \Illuminate\Support\Collection<int, Promotion>|null $createdPromotions */
        $createdPromotions = DB::transaction(function () use ($store, $products, $productIds, $requestedCount, $data, $discountPlan, $today, &$errorMessage, &$midtransOrderId) {
            $package = PromotionPackage::where('slug', PromotionPackage::SLUG_ALL_IN_ONE)
                ->lockForUpdate()
                ->first();

            if (! $package || ! $package->is_active) {
                $errorMessage = 'Paket Promosi All-in-One sedang tidak aktif.';

                return null;
            }

            // Lepas hold unpaid > 15 menit di dalam transaksi
            Promotion::where('status', Promotion::STATUS_PENDING_PAYMENT)
                ->where('created_at', '<', now()->subMinutes(Promotion::UNPAID_HOLD_MINUTES))
                ->update(['status' => Promotion::STATUS_EXPIRED]);

            // Cek batas per penjual (maks. 2 produk/hari)
            $sellerUsed = Promotion::where('store_id', $store->id)
                ->whereDate('promo_date', $today)
                ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                ->count();

            $sellerRemaining = max(0, Promotion::MAX_PER_SELLER_PER_DAY - $sellerUsed);
            if ($requestedCount > $sellerRemaining) {
                $errorMessage = $sellerRemaining === 0
                    ? 'Batas maksimal 2 produk promosi per hari untuk tokomu sudah tercapai.'
                    : "Sisa kuota promosi tokomu hari ini hanya {$sellerRemaining} produk.";

                return null;
            }

            // Cek sisa kuota harian global
            $globalUsed = Promotion::whereDate('promo_date', $today)
                ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                ->count();

            $globalRemaining = max(0, (int) $package->daily_quota - $globalUsed);
            if ($requestedCount > $globalRemaining) {
                $errorMessage = $globalRemaining === 0
                    ? 'Maaf, kuota promosi harian sudah penuh hari ini.'
                    : "Maaf, sisa kuota promosi harian hanya {$globalRemaining} slot.";

                return null;
            }

            // Cek tidak ada produk yang sudah dibooking hari ini
            $alreadyBooked = Promotion::where('store_id', $store->id)
                ->whereIn('product_id', $productIds)
                ->whereDate('promo_date', $today)
                ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
                ->exists();

            if ($alreadyBooked) {
                $errorMessage = 'Salah satu produk yang dipilih sudah terdaftar promosi hari ini.';

                return null;
            }

            $midtransOrderId = 'PROMO-'.strtoupper(substr(md5($store->id.'-'.implode('-', $productIds).'-'.microtime(true)), 0, 10));
            $tagline = filled($data['tagline'] ?? null) ? trim((string) $data['tagline']) : null;

            $rows = collect();
            foreach ($products as $product) {
                $plan = $discountPlan[$product->id] ?? [
                    'discount_type' => 'none',
                    'promo_price' => null,
                    'markup_percentage' => null,
                    'display_original_price' => null,
                    'tagline' => $tagline,
                ];
                $rows->push(Promotion::create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'promotion_package_id' => $package->id,
                    'promo_date' => $today,
                    'price_paid' => (int) $package->price,
                    'discount_type' => $plan['discount_type'],
                    'promo_price' => $plan['promo_price'],
                    'markup_percentage' => $plan['markup_percentage'],
                    'display_original_price' => $plan['display_original_price'],
                    'tagline' => $plan['tagline'] ?? $tagline,
                    'payment_status' => 'unpaid',
                    'midtrans_order_id' => $midtransOrderId,
                    'status' => Promotion::STATUS_PENDING_PAYMENT,
                ]));
            }

            return $rows;
        });

        if (! $createdPromotions || $createdPromotions->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => $errorMessage ?? 'Tidak dapat memesan slot promosi saat ini.',
            ], 422);
        }

        $snapToken = $midtrans->createPromotionBatchSnapToken($createdPromotions, (string) $midtransOrderId);
        if ($snapToken) {
            Promotion::where('midtrans_order_id', $midtransOrderId)->update(['snap_token' => $snapToken]);
        }

        $firstPromo = $createdPromotions->first();

        return response()->json([
            'ok' => true,
            'promotion_id' => $firstPromo->id,
            'count' => $createdPromotions->count(),
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $snapToken,
            'confirm_url' => route('seller.promo.verify-payment', $firstPromo->id),
            'verify_url' => route('seller.promo.verify-payment', $firstPromo->id),
            'message' => $snapToken
                ? "Berhasil mengunci {$createdPromotions->count()} slot promosi selama 15 menit. Selesaikan pembayaran via Midtrans."
                : 'Slot dikunci, namun token Midtrans belum tersedia. Periksa konfigurasi MIDTRANS_SERVER_KEY.',
        ], 201);
    }

    public function verifyPayment(Request $request, Promotion $promotion, MidtransService $midtrans): JsonResponse
    {
        $store = Store::where('user_id', Auth::id())->first();
        if (! $store || (int) $promotion->store_id !== (int) $store->id) {
            abort(403, 'Anda tidak memiliki akses ke promosi ini.');
        }

        $res = $midtrans->verifyAndSettlePromotion($promotion);

        if ($res['paid']) {
            session()->flash('toast', [
                'msg' => 'Pembayaran promosi berhasil diverifikasi! Promosi produk kamu sekarang aktif diproses.',
                'ok' => true,
            ]);
        }

        return response()->json([
            'ok' => (bool) $res['paid'],
            'paid' => (bool) $res['paid'],
            'status' => (string) $res['status'],
            'message' => (string) $res['message'],
            'redirect_url' => route('seller.promo'),
        ]);
    }

    public function paymentFinish(Request $request, Promotion $promotion, MidtransService $midtrans): RedirectResponse
    {
        $store = Store::where('user_id', Auth::id())->first();
        if (! $store || (int) $promotion->store_id !== (int) $store->id) {
            abort(403, 'Anda tidak memiliki akses ke promosi ini.');
        }

        $res = $midtrans->verifyAndSettlePromotion($promotion);

        if ($res['paid']) {
            return redirect()->route('seller.promo')->with('toast', [
                'msg' => 'Pembayaran promosi berhasil diverifikasi! Promosi produk kamu sekarang aktif diproses.',
                'ok' => true,
            ]);
        }

        return redirect()->route('seller.promo')->with('toast', [
            'msg' => $res['message'],
            'ok' => false,
        ]);
    }

    public function confirmPayment(Request $request, Promotion $promotion, MidtransService $midtrans): JsonResponse
    {
        return $this->verifyPayment($request, $promotion, $midtrans);
    }

    public function cancel(Promotion $promotion): RedirectResponse
    {
        $store = Store::where('user_id', Auth::id())->first();
        if (! $store || (int) $promotion->store_id !== (int) $store->id) {
            abort(403, 'Anda tidak memiliki akses ke promosi ini.');
        }

        if ($promotion->status !== Promotion::STATUS_PENDING_PAYMENT) {
            return back()->with('toast', [
                'msg' => 'Hanya pengajuan yang belum dibayar yang dapat dibatalkan.',
                'ok' => false,
            ]);
        }

        // Batalkan semua baris unpaid yang berbagi midtrans_order_id yang sama
        $cancelledCount = ! empty($promotion->midtrans_order_id)
            ? Promotion::where('store_id', $store->id)
                ->where('midtrans_order_id', $promotion->midtrans_order_id)
                ->where('status', Promotion::STATUS_PENDING_PAYMENT)
                ->update(['status' => Promotion::STATUS_EXPIRED])
            : (int) $promotion->update(['status' => Promotion::STATUS_EXPIRED]);

        return back()->with('toast', [
            'msg' => "Pengajuan promosi ({$cancelledCount} slot) dibatalkan dan kuota harian langsung dilepas kembali.",
            'ok' => true,
        ]);
    }

    /* =========================================================================
       ADMIN: PENGATURAN PAKET ALL-IN-ONE & PERSETUJUAN PROMOSI
    ========================================================================= */

    public function adminIndex(Request $request): View
    {
        Promotion::releaseExpiredHolds();

        $today = Promotion::todayWib();
        $filter = (string) $request->query('status', 'pending_approval');
        if (! in_array($filter, ['pending_approval', 'approved', 'rejected', 'all'], true)) {
            $filter = 'pending_approval';
        }

        $package = PromotionPackage::allInOne()
            ?? PromotionPackage::orderBy('id')->first();

        $globalUsedToday = Promotion::whereDate('promo_date', $today)
            ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
            ->count();

        $counts = [
            'pending_approval' => Promotion::where('status', Promotion::STATUS_PENDING_APPROVAL)->count(),
            'approved' => Promotion::where('status', Promotion::STATUS_APPROVED)
                ->whereDate('promo_date', $today)
                ->count(),
            'rejected' => Promotion::where('status', Promotion::STATUS_REJECTED)->count(),
            'all' => Promotion::whereIn('status', [
                Promotion::STATUS_PENDING_APPROVAL,
                Promotion::STATUS_APPROVED,
                Promotion::STATUS_REJECTED,
                Promotion::STATUS_EXPIRED,
            ])->count(),
        ];

        $query = Promotion::with(['store.user', 'product.images', 'package']);
        if ($filter === 'pending_approval') {
            $query->where('status', Promotion::STATUS_PENDING_APPROVAL);
        } elseif ($filter === 'approved') {
            $query->where('status', Promotion::STATUS_APPROVED)->whereDate('promo_date', $today);
        } elseif ($filter === 'rejected') {
            $query->where('status', Promotion::STATUS_REJECTED);
        } else {
            $query->whereIn('status', [
                Promotion::STATUS_PENDING_APPROVAL,
                Promotion::STATUS_APPROVED,
                Promotion::STATUS_REJECTED,
                Promotion::STATUS_EXPIRED,
            ]);
        }

        $promotions = $query->latest()->limit(50)->get();

        return view('admin.promotions', [
            'todayWib' => $today,
            'package' => $package,
            'globalUsedToday' => $globalUsedToday,
            'promotions' => $promotions,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function updatePackage(Request $request, PromotionPackage $package): RedirectResponse
    {
        $data = $request->validate([
            'daily_quota' => ['required', 'integer', 'min:0', 'max:50'],
            'price' => ['required', 'integer', 'min:1000', 'max:5000000'],
        ], [
            'daily_quota.required' => 'Kuota harian wajib diisi.',
            'daily_quota.min' => 'Kuota harian minimal 0.',
            'daily_quota.max' => 'Kuota harian maksimal 50 slot.',
            'price.required' => 'Harga per produk/hari wajib diisi.',
            'price.min' => 'Harga per produk/hari minimal Rp1.000.',
        ]);

        $package->update([
            'daily_quota' => (int) $data['daily_quota'],
            'price' => (int) $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('toast', [
            'msg' => "Pengaturan {$package->name} berhasil diperbarui.",
            'ok' => true,
        ]);
    }

    public function approve(Promotion $promotion): RedirectResponse
    {
        $promotion->loadMissing(['store.user', 'product', 'package']);

        if ($promotion->status !== Promotion::STATUS_PENDING_APPROVAL) {
            return back()->with('toast', [
                'msg' => 'Promosi ini tidak berada pada status menunggu persetujuan.',
                'ok' => false,
            ]);
        }

        $expiresAt = Carbon::now('Asia/Jakarta')->endOfDay();

        $promotion->update([
            'status' => Promotion::STATUS_APPROVED,
            'approved_at' => now(),
            'expires_at' => $expiresAt,
            'rejection_reason' => null,
        ]);

        $seller = $promotion->store?->user;
        if ($seller) {
            $prodName = $promotion->product?->name ?? 'Produk';
            $title = "Promosi All-in-One Tayang Hari Ini: {$prodName}";
            $body = "Produk \"{$prodName}\" telah disetujui Admin dan kini tayang sekaligus di Homepage Banner, Story Highlight, dan Top Search hingga pukul 23.59 WIB.";
            $url = route('seller.promo');

            try {
                $seller->notify(new BankVerificationNotification($title, $body, 'approved', $url));
            } catch (\Throwable) {
            }
            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: 'Promosi All-in-One Produkmu Sedang Tayang!',
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Lihat Halaman Promosi',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }

        \App\Support\CacheHelper::clearPromotions();

        return back()->with('toast', [
            'msg' => "Promosi \"{$promotion->product?->name}\" disetujui dan langsung tayang di semua penempatan hingga 23.59 WIB.",
            'ok' => true,
        ]);
    }

    public function reject(Request $request, Promotion $promotion): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 255 karakter.',
        ]);

        $promotion->loadMissing(['store.user', 'product', 'package']);
        $reason = trim($data['rejection_reason']);

        $promotion->update([
            'status' => Promotion::STATUS_REJECTED,
            'payment_status' => 'refunded',
            'rejection_reason' => $reason,
        ]);

        \App\Support\CacheHelper::clearPromotions();

        $seller = $promotion->store?->user;
        if ($seller) {
            $prodName = $promotion->product?->name ?? 'Produk';
            $title = "Pengajuan Promosi Ditolak: {$prodName}";
            $body = "Pengajuan Paket Promosi All-in-One untuk produk \"{$prodName}\" ditolak oleh Admin. Dana sebesar ".rp($promotion->price_paid)." akan dikembalikan (refund) dan 1 slot kuota harian telah dilepas kembali.";
            $url = route('seller.promo');

            try {
                $seller->notify(new BankVerificationNotification($title, "{$body} Alasan: {$reason}", 'rejected', $url));
            } catch (\Throwable) {
            }
            try {
                if (! empty($seller->email)) {
                    Mail::to($seller->email)->send(new BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: 'Pengajuan Promosi Ditolak (Dana Dikembalikan)',
                        messageBody: $body,
                        reason: $reason,
                        ctaLabel: 'Lihat Riwayat Promosi',
                        ctaUrl: $url
                    ));
                }
            } catch (\Throwable) {
            }
        }

        return back()->with('toast', [
            'msg' => "Promosi \"{$promotion->product?->name}\" ditolak, status refund dicatat, dan 1 slot harian dilepas kembali.",
            'ok' => true,
        ]);
    }

    private function notifyAdminsNewPromotion(Promotion $promotion, int $productCount = 1): void
    {
        $admins = User::where('role', 'admin')->get();
        $adminUrl = route('admin.promotions');
        $storeName = $promotion->store?->name ?? 'Toko';
        $prodName = $promotion->product?->name ?? 'Produk';
        $totalPaid = (int) $promotion->price_paid * max(1, $productCount);
        $title = "Pengajuan Promosi Lunas: {$storeName}";
        $body = $productCount > 1
            ? "Toko {$storeName} telah melunasi Paket Promosi All-in-One untuk {$productCount} produk (total ".rp($totalPaid)."). Silakan tinjau untuk ditayangkan hari ini."
            : "Toko {$storeName} telah melunasi Paket Promosi All-in-One untuk produk \"{$prodName}\" (".rp($totalPaid)."). Silakan tinjau untuk ditayangkan hari ini.";

        foreach ($admins as $admin) {
            try {
                $admin->notify(new BankVerificationNotification($title, $body, 'pending', $adminUrl));
            } catch (\Throwable) {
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
            } catch (\Throwable) {
            }
        }
    }
}
