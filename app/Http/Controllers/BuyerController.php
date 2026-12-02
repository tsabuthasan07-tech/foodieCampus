<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderMessage;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Store;
use App\Services\MidtransService;
use App\Support\ViewPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BuyerController extends Controller
{
    /** @return array<int, array{cart_item_id: int, p: array<string, mixed>, product: Product, qty: int, extra_price: int, selected_options: array<int, array<string, mixed>>}> */
    protected function cartItems(): array
    {
        $rows = CartItem::with(['product.store', 'product.category', 'product.activePromotions'])
            ->where('user_id', Auth::id())
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            if (! $row->product || $row->product->moderation_status !== 'approved' || ! $row->product->is_active) {
                continue;
            }

            $p = ViewPresenter::product($row->product);
            $extra = (int) $row->extra_price;
            $effectiveBase = (int) $row->product->effective_price;
            $p['base_price'] = $effectiveBase;
            $p['original_unit_price'] = (int) $row->product->display_original_price + $extra;
            $p['price'] = $effectiveBase + $extra;

            $out[] = [
                'cart_item_id' => $row->id,
                'p' => $p,
                'product' => $row->product,
                'qty' => (int) $row->qty,
                'extra_price' => $extra,
                'selected_options' => is_array($row->selected_options) ? $row->selected_options : [],
            ];
        }

        return $out;
    }

    protected function cartSubtotal(array $items): int
    {
        return array_sum(array_map(fn ($x) => $x['p']['price'] * $x['qty'], $items));
    }

    protected function categoryFilters(): array
    {
        $names = Category::where('is_active', true)->orderBy('id')->pluck('name')->all();

        return array_merge(['Semua'], $names);
    }

    protected function findBuyerOrder(?string $identifier = null): ?Order
    {
        $query = Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category', 'messages.sender', 'disputes.reporter', 'disputes.reportedUser', 'disputes.resolver', 'disputes.logs.actor'])
            ->where('buyer_id', Auth::id());

        if ($identifier) {
            $order = (clone $query)
                ->where(function ($q) use ($identifier) {
                    $q->where('order_code', $identifier);
                    if (ctype_digit($identifier)) {
                        $q->orWhere('id', (int) $identifier);
                    }
                })
                ->first();

            if ($order) {
                return $order;
            }
        }

        return $query->latest()->first();
    }

    public function home(Request $request)
    {
        \App\Models\Promotion::releaseExpiredHolds();
        $todayWib = \App\Models\Promotion::todayWib();

        $activePromos = \App\Models\Promotion::with(['product.store', 'product.images', 'package'])
            ->where('status', \App\Models\Promotion::STATUS_APPROVED)
            ->whereDate('promo_date', $todayWib)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('product', fn ($q) => $q->where('moderation_status', 'approved')->where('is_active', true)->whereHas('store', fn ($s) => $s->notSuspended()))
            ->latest('approved_at')
            ->get();

        $homepageBanners = $activePromos
            ->filter(fn ($pr) => in_array($pr->package?->slug, [
                \App\Models\PromotionPackage::SLUG_ALL_IN_ONE,
                \App\Models\PromotionPackage::SLUG_HOMEPAGE_BANNER,
            ], true))
            ->values();

        $storyHighlights = $activePromos
            ->filter(fn ($pr) => in_array($pr->package?->slug, [
                \App\Models\PromotionPackage::SLUG_ALL_IN_ONE,
                \App\Models\PromotionPackage::SLUG_STORY_HIGHLIGHT,
            ], true))
            ->values();

        $topSearchProductIds = $activePromos
            ->filter(fn ($pr) => in_array($pr->package?->slug, [
                \App\Models\PromotionPackage::SLUG_ALL_IN_ONE,
                \App\Models\PromotionPackage::SLUG_TOP_SEARCH,
            ], true))
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'preorder', 'ready', 'low_stock', 'active_seller'], true)) {
            $filter = 'all';
        }

        $productModels = Product::with(['store', 'category', 'images', 'activePromotions'])
            ->withCount('optionGroups')
            ->withSum(['orderItems as sold_qty_sum' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where(fn ($w) => $w->where('order_status', 3)->orWhereIn('payment_status', ['paid', 'released', 'settlement'])))], 'qty')
            ->where('moderation_status', 'approved')
            ->where('is_active', true)
            ->whereHas('store', fn ($s) => $s->notSuspended())
            ->orderByDesc('sold_count')
            ->get();

        $allProducts = $productModels->map(function (Product $p) use ($topSearchProductIds) {
            $item = ViewPresenter::product($p);
            $storeStatus = $p->store?->active_status ?? [];
            $item['seller_active_now'] = (bool) ($storeStatus['is_active_now'] ?? false);
            $item['is_promoted'] = in_array((int) $p->id, $topSearchProductIds, true);

            return $item;
        })
            ->sortByDesc(fn (array $p) => $p['is_promoted'] ? 1 : 0)
            ->values();

        // 1. Lagi buka PO: ketat hanya produk Pre-Order aktif dengan sisa kuota > 0
        $poProducts = $allProducts
            ->filter(fn (array $p) => $p['is_preorder'] === true && (int) $p['quota'] > 0)
            ->values();

        // 2. Ready Stock: ketat hanya produk non-PO
        $readyProducts = $allProducts
            ->filter(fn (array $p) => $p['is_preorder'] === false)
            ->values();

        // 3. Segera tutup / Hampir Habis: PO sisa kuota <= threshold ATAU Ready Stock limited (> 0)
        $urgentProducts = $allProducts
            ->filter(function (array $p) {
                if ($p['is_preorder']) {
                    $quota = (int) $p['quota'];
                    $threshold = max(1, (int) ($p['po_low_stock_threshold'] ?? 5));

                    return $quota > 0 && $quota <= $threshold;
                }

                return $p['ready_stock_mode'] === 'limited' && (int) ($p['ready_stock_qty'] ?? 0) > 0;
            })
            ->sortBy(fn (array $p) => $p['is_preorder'] ? (int) $p['quota'] : (int) ($p['ready_stock_qty'] ?? 99))
            ->values();

        // 4. Penjual Aktif: toko sedang berada di dalam jadwal jam aktif (WIB)
        $activeSellerProducts = $allProducts
            ->filter(fn (array $p) => ! empty($p['seller_active_now']))
            ->values();

        $filterCounts = [
            'all' => $allProducts->count(),
            'preorder' => $poProducts->count(),
            'ready' => $readyProducts->count(),
            'low_stock' => $urgentProducts->count(),
            'active_seller' => $activeSellerProducts->count(),
        ];

        $filteredProducts = match ($filter) {
            'preorder' => $poProducts->all(),
            'ready' => $readyProducts->all(),
            'low_stock' => $urgentProducts->all(),
            'active_seller' => $activeSellerProducts->all(),
            default => $allProducts->all(),
        };

        $filteredHeading = match ($filter) {
            'preorder' => 'Menu Pre-Order',
            'ready' => 'Menu Ready Stock',
            'low_stock' => 'Hampir Habis',
            'active_seller' => 'Dari Penjual Aktif Sekarang',
            default => 'Semua Menu',
        };

        return view('buyer.home', [
            'name' => Auth::user()->shortName(),
            'categories' => $this->categoryFilters(),
            'filter' => $filter,
            'filterCounts' => $filterCounts,
            'filteredProducts' => $filteredProducts,
            'filteredHeading' => $filteredHeading,
            'poProducts' => $poProducts->all(),
            'urgentProducts' => $urgentProducts->all(),
            'readyProducts' => $readyProducts->all(),
            'homepageBanners' => $homepageBanners,
            'storyHighlights' => $storyHighlights,
        ]);
    }

    public function search(Request $request)
    {
        \App\Models\Promotion::releaseExpiredHolds();
        $todayWib = \App\Models\Promotion::todayWib();

        $topSearchProductIds = \App\Models\Promotion::where('status', \App\Models\Promotion::STATUS_APPROVED)
            ->whereDate('promo_date', $todayWib)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('package', fn ($q) => $q->whereIn('slug', [
                \App\Models\PromotionPackage::SLUG_ALL_IN_ONE,
                \App\Models\PromotionPackage::SLUG_TOP_SEARCH,
            ]))
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $q = trim((string) $request->query('q', ''));
        $cat = (string) $request->query('cat', 'Semua');

        $query = Product::with(['store', 'category', 'images', 'activePromotions'])
            ->withCount('optionGroups')
            ->withSum(['orderItems as sold_qty_sum' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where(fn ($w) => $w->where('order_status', 3)->orWhereIn('payment_status', ['paid', 'released', 'settlement'])))], 'qty')
            ->where('moderation_status', 'approved')
            ->where('is_active', true);

        if ($cat !== 'Semua' && $cat !== '') {
            $query->whereHas('category', fn ($c) => $c->where('name', $cat));
        }

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereHas('store', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        $list = $query->orderByDesc('sold_count')
            ->get()
            ->map(function (Product $p) use ($topSearchProductIds) {
                $item = ViewPresenter::product($p);
                $item['is_promoted'] = in_array((int) $p->id, $topSearchProductIds, true);

                return $item;
            })
            ->sortByDesc(fn (array $p) => $p['is_promoted'] ? 1 : 0)
            ->values()
            ->all();

        return view('buyer.search', [
            'list' => $list,
            'q' => $q,
            'cat' => $cat,
            'categories' => $this->categoryFilters(),
        ]);
    }

    public function product(string $id)
    {
        $product = Product::with(['store.user', 'category', 'optionGroups.options', 'images'])->findOrFail($id);

        return view('buyer.product', [
            'p' => ViewPresenter::product($product),
            'store' => ViewPresenter::store($product->store),
        ]);
    }

    public function store(string $id)
    {
        $store = Store::with('user')->findOrFail($id);
        $items = Product::with(['store', 'category', 'images', 'activePromotions'])
            ->withCount('optionGroups')
            ->withSum(['orderItems as sold_qty_sum' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where(fn ($w) => $w->where('order_status', 3)->orWhereIn('payment_status', ['paid', 'released', 'settlement'])))], 'qty')
            ->where('store_id', $store->id)
            ->where('moderation_status', 'approved')
            ->where('is_active', true)
            ->orderByDesc('sold_count')
            ->get()
            ->map(fn (Product $p) => ViewPresenter::product($p))
            ->all();

        return view('buyer.store', [
            'store' => ViewPresenter::store($store),
            'items' => $items,
        ]);
    }

    /* ----------------------------- Keranjang ----------------------------- */

    public function cart()
    {
        $items = $this->cartItems();
        $closedStore = null;
        foreach ($items as $itemRow) {
            $st = $itemRow['product']->store ?? null;
            if ($st && ($st->isOutsideActiveHours() || ! $st->is_open)) {
                $closedStore = $st;
                break;
            }
        }

        return view('buyer.cart', [
            'items' => $items,
            'subtotal' => $this->cartSubtotal($items),
            'count' => array_sum(array_column($items, 'qty')),
            'storeOutsideActiveHours' => $closedStore !== null,
            'storeNextOpenLabel' => $closedStore ? $closedStore->nextOpenScheduleLabel() : null,
            'closedStoreName' => $closedStore?->name,
        ]);
    }

    public function cartAdd(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:20'],
            'options' => ['nullable', 'array'],
        ]);

        $product = Product::with(['store', 'optionGroups.options'])
            ->where('moderation_status', 'approved')
            ->where('is_active', true)
            ->findOrFail($data['id']);

        $store = $product->store;
        if ($store && ($store->isOutsideActiveHours() || ! $store->is_open)) {
            $nextSchedule = $store->nextOpenScheduleLabel();
            $msg = "Maaf, penjual sedang di luar jam aktif. Pesanan dapat dibuat kembali pada {$nextSchedule}.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 422);
            }

            return back()->with('toast', [
                'msg' => $msg,
                'ok' => false,
            ]);
        }

        if ($product->is_preorder && (int) $product->quota <= 0) {
            return back()->with('toast', [
                'msg' => 'Maaf, kuota Pre-Order untuk menu ini sudah habis.',
                'ok' => false,
            ]);
        }

        if (! $product->is_preorder) {
            if ($product->ready_stock_mode === 'out_of_stock' || $product->is_ready_available === false) {
                return back()->with('toast', [
                    'msg' => 'Maaf, stok produk ini sedang habis.',
                    'ok' => false,
                ]);
            }

            if ($product->ready_stock_mode === 'limited') {
                $availableQty = (int) ($product->ready_stock_qty ?? 0);
                $inCartTotal = (int) CartItem::where('user_id', Auth::id())
                    ->where('product_id', $product->id)
                    ->sum('qty');
                $reqQty = (int) ($data['qty'] ?? 1);

                if ($availableQty <= 0) {
                    return back()->with('toast', [
                        'msg' => 'Maaf, stok produk ini sedang habis.',
                        'ok' => false,
                    ]);
                }

                if (($inCartTotal + $reqQty) > $availableQty) {
                    return back()->with('toast', [
                        'msg' => "Maaf, sisa stok hanya {$availableQty} porsi.",
                        'ok' => false,
                    ]);
                }
            }
        }

        $submittedOptions = is_array($data['options'] ?? null) ? $data['options'] : [];
        $selectedOptions = [];
        $signatureParts = [];
        $extraPrice = 0;

        foreach ($product->optionGroups as $group) {
            $chosenId = $submittedOptions[$group->id] ?? null;

            if ($chosenId === null || $chosenId === '') {
                if ($group->is_required) {
                    if ($request->input('redirect_to') === 'checkout') {
                        return redirect()->route('buyer.product', $product->id)->with('toast', [
                            'msg' => "Pilih varian \"{$group->name}\" terlebih dahulu sebelum checkout.",
                            'ok' => false,
                        ]);
                    }

                    return back()->withInput()->with('toast', [
                        'msg' => "Pilihan \"{$group->name}\" wajib dipilih sebelum menambahkan ke keranjang.",
                        'ok' => false,
                    ]);
                }
                continue;
            }

            $option = $group->options->firstWhere('id', (int) $chosenId);
            if (! $option) {
                return back()->withInput()->with('toast', [
                    'msg' => "Opsi yang dipilih untuk \"{$group->name}\" tidak valid.",
                    'ok' => false,
                ]);
            }

            $optExtra = (int) $option->extra_price;
            $extraPrice += $optExtra;
            $signatureParts[$group->id] = $option->id;
            $selectedOptions[] = [
                'group_name' => $group->name,
                'option_name' => $option->name,
                'extra_price' => $optExtra,
            ];
        }

        ksort($signatureParts);
        $signature = md5(json_encode($signatureParts));
        $qty = (int) ($data['qty'] ?? 1);
        $maxQty = max(1, min(20, $product->quota ?: 20));

        $existing = CartItem::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->where('options_signature', $signature)
            ->first();

        if ($existing) {
            $existing->update([
                'qty' => min($existing->qty + $qty, $maxQty),
                'selected_options' => $selectedOptions,
                'extra_price' => $extraPrice,
            ]);
        } else {
            CartItem::create([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'qty' => min($qty, $maxQty),
                'selected_options' => $selectedOptions,
                'options_signature' => $signature,
                'extra_price' => $extraPrice,
            ]);
        }

        if ($request->input('redirect_to') === 'checkout') {
            return redirect()->route('buyer.checkout');
        }

        return back()->with('toast', ['msg' => "{$qty} × {$product->name} ditambahkan ke keranjang.", 'ok' => true]);
    }

    public function cartUpdate(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'op' => ['required', 'in:plus,minus,remove'],
        ]);

        $item = CartItem::where('user_id', Auth::id())->findOrFail((int) $data['id']);

        if ($data['op'] === 'remove') {
            $item->delete();

            return back()->with('toast', ['msg' => 'Produk dihapus dari keranjang.', 'ok' => true]);
        }

        if ($data['op'] === 'plus') {
            $item->loadMissing('product');
            $prod = $item->product;
            if ($prod && ! $prod->is_preorder && $prod->ready_stock_mode === 'limited') {
                $avail = (int) ($prod->ready_stock_qty ?? 0);
                $totalInCart = (int) CartItem::where('user_id', Auth::id())
                    ->where('product_id', $prod->id)
                    ->sum('qty');
                if ($totalInCart + 1 > $avail) {
                    return back()->with('toast', [
                        'msg' => "Maaf, sisa stok hanya {$avail} porsi.",
                        'ok' => false,
                    ]);
                }
            }
            $item->update(['qty' => min($item->qty + 1, 20)]);
        } elseif ($item->qty <= 1) {
            $item->delete();
        } else {
            $item->decrement('qty');
        }

        return back();
    }

    /* ----------------------------- Checkout & Aturan COD ----------------------------- */

    protected function evaluateCodEligibility(\App\Models\User $user, ?Store $store, int $totalAmount): array
    {
        if ($user->isSuspended()) {
            return ['eligible' => false, 'reason' => $user->suspensionLabel() ?: 'Akun sedang dibekukan sementara'];
        }
        if (! $user->is_verified) {
            return ['eligible' => false, 'reason' => 'Verifikasi email akunmu terlebih dahulu untuk menggunakan COD'];
        }
        if ($user->isCodLocked()) {
            return ['eligible' => false, 'reason' => $user->codLockLabel() ?: 'Fitur COD akun kamu sedang terkunci'];
        }
        if ($totalAmount > Order::COD_MAX_AMOUNT) {
            return ['eligible' => false, 'reason' => 'Maksimal COD Rp50.000 — gunakan QRIS/Midtrans'];
        }
        $activeCodCount = Order::where('buyer_id', $user->id)
            ->where('payment_method', 'cod')
            ->whereBetween('order_status', [0, 2])
            ->count();
        if ($activeCodCount >= Order::COD_MAX_ACTIVE_ORDERS) {
            return ['eligible' => false, 'reason' => 'Maksimal 2 pesanan COD aktif bersamaan'];
        }
        if (! $store || ! $store->isCodAvailable()) {
            return ['eligible' => false, 'reason' => 'COD sementara tidak tersedia di toko ini'];
        }

        return ['eligible' => true, 'reason' => null];
    }

    public function checkout()
    {
        $items = $this->cartItems();
        if (! $items) {
            return redirect()->route('buyer.cart');
        }

        $subtotal = $this->cartSubtotal($items);
        $totalAmount = $subtotal + Order::SERVICE_FEE;
        $user = Auth::user();
        $primaryStore = $items[0]['product']->store ?? null;
        $codEval = $this->evaluateCodEligibility($user, $primaryStore, $totalAmount);

        $closedStore = null;
        foreach ($items as $itemRow) {
            $st = $itemRow['product']->store ?? null;
            if ($st && ($st->isOutsideActiveHours() || ! $st->is_open)) {
                $closedStore = $st;
                break;
            }
        }

        $pickups = PickupPoint::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (PickupPoint $pk) => ViewPresenter::pickup($pk))
            ->all();

        return view('buyer.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'pickups' => $pickups,
            'store' => ViewPresenter::store($primaryStore),
            'codEligible' => $codEval['eligible'],
            'codDisabledReason' => $codEval['reason'],
            'buyerSuspended' => $user->isSuspended(),
            'buyerSuspensionLabel' => $user->suspensionLabel(),
            'buyerSuspensionReason' => $user->suspension_reason,
            'storeSuspended' => $primaryStore ? $primaryStore->isSuspended() : false,
            'storeOutsideActiveHours' => $closedStore !== null,
            'storeNextOpenLabel' => $closedStore ? $closedStore->nextOpenScheduleLabel() : null,
        ]);
    }

    public function placeOrder(Request $request, MidtransService $midtrans)
    {
        $data = $request->validate([
            'method' => ['required', 'in:ewallet,cash,qris_escrow,cod,midtrans'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $items = $this->cartItems();
        if (! $items) {
            $msg = 'Keranjang masih kosong.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 422);
            }

            return redirect()->route('buyer.cart')
                ->with('toast', ['msg' => $msg, 'ok' => false]);
        }

        $user = Auth::user();
        if ($user->isSuspended()) {
            $msg = ($user->suspensionLabel() ?: 'Akun kamu sedang dibekukan.').($user->suspension_reason ? ' Alasan: '.$user->suspension_reason : '');
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 422);
            }

            return back()->with('toast', [
                'msg' => $msg,
                'ok' => false,
            ]);
        }

        $primaryStore = $items[0]['product']->store ?? null;
        if ($primaryStore && $primaryStore->isSuspended()) {
            $msg = 'Maaf, toko ini sedang dijeda sementara oleh Admin Kampus sehingga tidak dapat menerima pesanan.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 422);
            }

            return redirect()->route('buyer.cart')->with('toast', [
                'msg' => $msg,
                'ok' => false,
            ]);
        }

        // Validasi jam aktif penjual (WIB / Asia/Jakarta) sebelum memproses pesanan
        foreach ($items as $itemRow) {
            $itemStore = $itemRow['product']->store ?? null;
            if ($itemStore && ($itemStore->isOutsideActiveHours() || ! $itemStore->is_open)) {
                $nextSchedule = $itemStore->nextOpenScheduleLabel();
                $msg = "Maaf, penjual sedang di luar jam aktif. Pesanan dapat dibuat kembali pada {$nextSchedule}.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg, 'ok' => false], 422);
                }

                return back()->withInput()->with('toast', [
                    'msg' => $msg,
                    'ok' => false,
                ]);
            }
        }

        $subtotal = $this->cartSubtotal($items);
        $serviceFee = Order::SERVICE_FEE;
        $totalAmount = $subtotal + $serviceFee;
        $wantsCod = in_array($data['method'], ['cash', 'cod'], true);

        if ($wantsCod) {
            $codEval = $this->evaluateCodEligibility($user, $primaryStore, $totalAmount);
            if (! $codEval['eligible']) {
                $msg = $codEval['reason'] ?: 'Metode COD tidak tersedia untuk pesanan ini.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg, 'ok' => false], 422);
                }

                return back()->withInput()->with('toast', [
                    'msg' => $msg,
                    'ok' => false,
                ]);
            }
            $paymentMethod = 'cod';
            $paymentScheme = 'cod_pure';
            $dpAmount = 0;
            $remainingCash = $totalAmount;
        } else {
            $paymentMethod = 'qris_escrow';
            $paymentScheme = 'full_qris';
            $dpAmount = 0;
            $remainingCash = 0;
        }

        $primaryStoreId = (int) $items[0]['product']->store_id;
        $firstProductId = (int) $items[0]['product']->id;
        $sellerUserId = (int) Store::whereKey($primaryStoreId)->value('user_id');

        $stockError = null;
        try {
            $order = DB::transaction(function () use (
                $user,
                $primaryStoreId,
                $paymentMethod,
                $paymentScheme,
                $subtotal,
                $serviceFee,
                $totalAmount,
                $dpAmount,
                $remainingCash,
                $data,
                $items,
                &$stockError
            ) {
                // Kunci stok produk dengan lockForUpdate() sebelum membuat pesanan
                $lockedProducts = [];
                $qtyByProduct = [];
                foreach ($items as $x) {
                    $pid = (int) $x['product']->id;
                    $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int) $x['qty'];
                }

                foreach ($qtyByProduct as $pid => $neededQty) {
                    $locked = Product::with('activePromotions')->whereKey($pid)->lockForUpdate()->firstOrFail();
                    if (! $locked->is_preorder) {
                        if ($locked->ready_stock_mode === 'out_of_stock' || $locked->is_ready_available === false) {
                            $stockError = "Maaf, stok produk {$locked->name} sedang habis.";

                            return null;
                        }
                        if ($locked->ready_stock_mode === 'limited') {
                            $avail = (int) ($locked->ready_stock_qty ?? 0);
                            if ($avail <= 0) {
                                $stockError = "Maaf, stok produk {$locked->name} sedang habis.";

                                return null;
                            }
                            if ($neededQty > $avail) {
                                $stockError = "Maaf, sisa stok {$locked->name} hanya {$avail} porsi.";

                                return null;
                            }
                        }
                    } elseif ((int) $locked->quota < $neededQty) {
                        $stockError = "Maaf, sisa kuota PO {$locked->name} hanya {$locked->quota} porsi.";

                        return null;
                    }
                    $lockedProducts[$pid] = $locked;
                }

                do {
                    $code = 'FC-'.random_int(1000, 9999);
                } while (Order::where('order_code', $code)->exists());

                $order = Order::create([
                    'order_code' => $code,
                    'buyer_id' => $user->id,
                    'store_id' => $primaryStoreId,
                    'pickup_label' => 'Disepakati lewat Obrolan',
                    'pickup_time' => 'Menunggu kesepakatan',
                    'payment_method' => $paymentMethod,
                    'payment_scheme' => $paymentScheme,
                    'subtotal' => $subtotal,
                    'service_fee' => $serviceFee,
                    'total_amount' => $totalAmount,
                    'dp_amount' => $dpAmount,
                    'remaining_cash' => $remainingCash,
                    'payment_status' => 'unpaid',
                    'order_status' => 0,
                    'confirm_deadline' => now()->addMinutes(30),
                    'buyer_note' => $data['note'] ?? null,
                ]);

                foreach ($items as $x) {
                    /** @var Product $product */
                    $product = $lockedProducts[(int) $x['product']->id];
                    $qty = (int) $x['qty'];
                    $extraPrice = (int) ($x['extra_price'] ?? 0);
                    $unitPrice = (int) $product->effective_price + $extraPrice;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'selected_options' => $x['selected_options'] ?? [],
                        'extra_price' => $extraPrice,
                        'subtotal' => $unitPrice * $qty,
                    ]);
                }

                foreach ($qtyByProduct as $pid => $orderedQty) {
                    $locked = $lockedProducts[$pid];
                    if ($locked->is_preorder) {
                        $locked->update([
                            'quota' => max(0, (int) $locked->quota - $orderedQty),
                        ]);
                    } elseif ($locked->ready_stock_mode === 'limited') {
                        $newQty = max(0, (int) $locked->ready_stock_qty - $orderedQty);
                        if ($newQty === 0) {
                            $locked->update([
                                'ready_stock_qty' => 0,
                                'ready_stock_mode' => 'out_of_stock',
                                'is_ready_available' => false,
                            ]);
                        } else {
                            $locked->update([
                                'ready_stock_qty' => $newQty,
                            ]);
                        }
                    }
                }

                CartItem::where('user_id', $user->id)->delete();

                return $order;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal membuat pesanan saat checkout: '.$e->getMessage(), [
                'buyer_id' => $user->id,
                'store_id' => $primaryStoreId,
                'method' => $data['method'] ?? null,
                'exception' => $e,
            ]);

            $msg = 'Maaf, terjadi kendala saat memproses pesananmu. Silakan coba lagi beberapa saat.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 500);
            }

            return back()->withInput()->with('toast', [
                'msg' => $msg,
                'ok' => false,
            ]);
        }

        if (! $order) {
            $msg = $stockError ?? 'Maaf, stok produk tidak mencukupi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'ok' => false], 422);
            }

            return redirect()->route('buyer.cart')
                ->with('toast', ['msg' => $msg, 'ok' => false]);
        }

        // Buat (atau gunakan ulang) 1 percakapan Obrolan per pasangan (buyer_id, store_id)
        // Dibungkus try-catch agar kendala chat tidak pernah membatalkan / menyebabkan 500 pada pesanan
        if ($sellerUserId > 0 && $sellerUserId !== (int) $user->id) {
            try {
                $conversation = \App\Models\Conversation::firstOrCreate(
                    [
                        'buyer_id' => $user->id,
                        'store_id' => $primaryStoreId,
                    ],
                    [
                        'seller_id' => $sellerUserId,
                        'product_id' => $firstProductId,
                        'active_order_id' => $order->id,
                        'last_message_at' => now(),
                    ]
                );

                $conversation->update([
                    'seller_id' => $sellerUserId,
                    'product_id' => $firstProductId,
                    'active_order_id' => $order->id,
                    'last_message_at' => now(),
                ]);

                $orderContextExists = \App\Models\Message::where('conversation_id', $conversation->id)
                    ->where('order_id', $order->id)
                    ->where('type', \App\Models\Message::TYPE_ORDER_CONTEXT)
                    ->exists();

                if (! $orderContextExists) {
                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'order_id' => $order->id,
                        'sender_id' => $user->id,
                        'type' => \App\Models\Message::TYPE_ORDER_CONTEXT,
                        'body' => "Pesanan #{$order->order_code} · Total ".rp($totalAmount),
                        'is_read' => true,
                    ]);
                }

                $initialNote = trim((string) ($data['note'] ?? ''));
                if ($initialNote !== '') {
                    \App\Models\Message::create([
                        'conversation_id' => $conversation->id,
                        'order_id' => $order->id,
                        'sender_id' => $user->id,
                        'type' => \App\Models\Message::TYPE_TEXT,
                        'body' => $initialNote,
                        'is_read' => false,
                    ]);
                    $conversation->update(['last_message_at' => now()]);
                }
            } catch (\Throwable $e) {
                Log::error('Gagal membuat/memperbarui obrolan otomatis untuk pesanan '.$order->order_code.': '.$e->getMessage(), [
                    'order_id' => $order->id,
                    'buyer_id' => $user->id,
                    'store_id' => $primaryStoreId,
                ]);
            }
        }

        session([
            'buyer.active_order' => $order->order_code,
        ]);

        if ($paymentScheme === 'cod_pure') {
            try {
                $order->loadMissing('store.user');
                $sellerUser = $order->store?->user;
                if ($sellerUser) {
                    $title = "Pesanan COD Baru ({$order->order_code})";
                    $body = "{$user->name} memesan dengan metode Bayar Tunai di Titik Temu (COD) sebesar ".rp($remainingCash).'. Konfirmasi atau tolak pesanan di halaman Detail Pesanan.';
                    $url = route('seller.order', $order->order_code);
                    $sellerUser->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'pending', $url, 'orders'));
                    if (! empty($sellerUser->email)) {
                        \Illuminate\Support\Facades\Mail::to($sellerUser->email)->send(new \App\Mail\BankVerificationMail(
                            mailSubject: "[FoodieCampus] {$title}",
                            heading: $title,
                            messageBody: $body,
                            reason: null,
                            ctaLabel: 'Lihat Detail Pesanan',
                            ctaUrl: $url
                        ));
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim notifikasi pesanan COD '.$order->order_code.': '.$e->getMessage(), [
                    'order_id' => $order->id,
                ]);
            }

            return redirect()->route('buyer.order', $order->order_code)->with('toast', [
                'msg' => 'Pesanan COD berhasil dibuat dan menunggu konfirmasi penjual. Siapkan uang tunai '.rp($remainingCash).' saat serah terima.',
                'ok' => true,
            ]);
        }

        try {
            $snapToken = $midtrans->createSnapToken($order);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal memanggil Midtrans Snap saat checkout '.$order->order_code.': '.$e->getMessage(), [
                'order_id' => $order->id,
            ]);
        }

        return redirect()->route('buyer.payment')->with('toast', [
            'msg' => 'Pesanan dibuat. Selesaikan pembayaran QRIS / Virtual Account via Midtrans.',
            'ok' => true,
        ]);
    }

    public function payment(Request $request, MidtransService $midtrans)
    {
        $orderIdentifier = $request->query('order') ?: session('buyer.active_order');
        $order = $this->findBuyerOrder($orderIdentifier ? (string) $orderIdentifier : null);
        if (! $order) {
            return redirect()->route('buyer.orders');
        }

        if ($order->payment_scheme === 'cod_pure') {
            return redirect()->route('buyer.status');
        }

        if (in_array($order->payment_status, ['paid_held', 'dp_paid', 'released'], true)) {
            return redirect()->route('buyer.order', $order->order_code)->with('toast', [
                'msg' => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
                'ok' => true,
            ]);
        }

        if ($request->boolean('verify') || $request->filled('transaction_status')) {
            $res = $midtrans->verifyAndSettleOrder($order);
            if ($res['paid']) {
                return redirect()->route('buyer.order', $order->order_code)->with('toast', [
                    'msg' => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
                    'ok' => true,
                ]);
            }
        }

        if (empty($order->snap_token)) {
            $snapToken = $midtrans->createSnapToken($order);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }
        }

        return view('buyer.payment', ['o' => ViewPresenter::order($order)]);
    }

    public function paymentFinish(Request $request, string $order, MidtransService $midtrans)
    {
        $model = $this->findBuyerOrder($order);
        if (! $model) {
            return redirect()->route('buyer.orders');
        }

        session(['buyer.active_order' => $model->order_code]);
        $res = $midtrans->verifyAndSettleOrder($model);

        if ($res['paid']) {
            return redirect()->route('buyer.order', $model->order_code)->with('toast', [
                'msg' => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
                'ok' => true,
            ]);
        }

        return redirect()->route('buyer.payment', ['order' => $model->order_code])->with('toast', [
            'msg' => $res['message'],
            'ok' => false,
        ]);
    }

    public function verifyOrderPayment(Request $request, string $order, MidtransService $midtrans): \Illuminate\Http\JsonResponse
    {
        $model = Order::where('buyer_id', Auth::id())
            ->where(function ($q) use ($order) {
                $q->where('order_code', $order);
                if (ctype_digit($order)) {
                    $q->orWhere('id', (int) $order);
                }
            })
            ->first();

        if (! $model) {
            return response()->json([
                'paid' => false,
                'status' => 'not_found',
                'message' => 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.',
                'redirect_url' => route('buyer.orders'),
            ], 403);
        }

        $res = $midtrans->verifyAndSettleOrder($model);
        $redirectUrl = route('buyer.order', $model->order_code);

        if ($res['paid']) {
            session()->flash('toast', [
                'msg' => 'Pembayaran berhasil diverifikasi! Dana aman di escrow, silakan koordinasi titik temu dengan penjual.',
                'ok' => true,
            ]);
        }

        return response()->json([
            'paid' => (bool) $res['paid'],
            'status' => (string) $res['status'],
            'message' => (string) $res['message'],
            'redirect_url' => $redirectUrl,
        ]);
    }

    public function pay()
    {
        $order = $this->findBuyerOrder(session('buyer.active_order'));
        if (! $order) {
            return redirect()->route('buyer.orders');
        }

        if ($order->payment_scheme === 'full_qris') {
            $order->update(['payment_status' => 'paid_held']);
            $msg = 'Pembayaran diterima. Dana ditahan di escrow sampai pesanan selesai.';
        } elseif ($order->payment_scheme === 'cod_dp') {
            $order->update(['payment_status' => 'dp_paid']);
            $msg = 'DP 20% ('.rp($order->dp_amount).') diterima. Siapkan sisa tunai '.rp($order->remaining_cash).' saat serah terima.';
        } else {
            $msg = 'Pesanan COD dikunci. Siapkan uang tunai '.rp($order->remaining_cash).' saat serah terima.';
        }

        try {
            $order->buyer?->notify(new \App\Notifications\BankVerificationNotification(
                title: "Pembayaran pesanan {$order->order_code} terkonfirmasi",
                body: $msg,
                status: 'approved',
                actionUrl: route('buyer.order', $order->order_code),
                category: 'orders'
            ));
        } catch (\Throwable) {
        }

        return redirect()->route('buyer.status')->with('toast', ['msg' => $msg, 'ok' => true]);
    }

    public function status()
    {
        $order = $this->findBuyerOrder(session('buyer.active_order'));
        if (! $order) {
            return redirect()->route('buyer.orders');
        }

        return view('buyer.status', ['o' => ViewPresenter::order($order)]);
    }

    public function orders(Request $request)
    {
        app(\App\Services\CodSettlementService::class)->autoCompleteExpiredCodHandovers(null, (int) Auth::id());

        $tab = in_array($request->query('tab'), ['active', 'done'], true) ? $request->query('tab') : 'all';

        $query = Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category'])
            ->where('buyer_id', Auth::id())
            ->latest();

        if ($tab === 'active') {
            $query->whereBetween('order_status', [0, 2]);
        } elseif ($tab === 'done') {
            $query->where('order_status', '>=', 3);
        }

        $list = $query->get()->map(fn (Order $o) => ViewPresenter::order($o))->all();

        return view('buyer.orders', ['list' => $list, 'tab' => $tab]);
    }

    public function orderDetail(string $id)
    {
        app(\App\Services\CodSettlementService::class)->autoCompleteExpiredCodHandovers(null, (int) Auth::id());

        $order = $this->findBuyerOrder($id);
        abort_unless($order, 404);

        return view('buyer.order-detail', ['o' => ViewPresenter::order($order)]);
    }

    public function confirmCodHandover(string $id, \App\Services\CodSettlementService $codService)
    {
        $order = $this->findBuyerOrder($id);
        abort_unless($order, 404);

        if (! $order->isPureCod() || ! $order->isAwaitingBuyerHandoverConfirm() || $order->is_disputed) {
            return back()->with('toast', [
                'msg' => 'Pesanan ini tidak sedang menunggu konfirmasi serah terima COD.',
                'ok' => false,
            ]);
        }

        $codService->finalizeCodOrder($order, 'buyer_confirm');

        return back()->with('toast', [
            'msg' => 'Pesanan COD dikonfirmasi diterima! Terima kasih telah berbelanja di FoodieCampus.',
            'ok' => true,
        ]);
    }

    public function cancelOrder(string $id)
    {
        $order = $this->findBuyerOrder($id);
        abort_unless($order, 404);

        if ((int) $order->order_status !== 0 || $order->is_disputed || $order->disputes()->exists()) {
            return back()->with('toast', [
                'msg' => 'Pembatalan mandiri tidak tersedia untuk pesanan ini.',
                'ok' => false,
            ]);
        }

        DB::transaction(function () use ($order) {
            $locked = Order::with('items.product')->where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->order_status !== 0 || $locked->is_disputed) {
                return;
            }

            $locked->order_status = -1;
            if (in_array($locked->payment_status, ['paid_held', 'dp_paid'], true)) {
                $locked->payment_status = 'refunded';
            }
            $locked->save();

            foreach ($locked->items as $item) {
                $product = $item->product;
                if (! $product) {
                    continue;
                }
                if ($product->is_preorder) {
                    $product->increment('quota', (int) $item->qty);
                } elseif ($product->ready_stock_mode === 'limited' && $product->ready_stock_qty !== null) {
                    $product->increment('ready_stock_qty', (int) $item->qty);
                }
            }
        });

        return back()->with('toast', [
            'msg' => 'Pesanan berhasil dibatalkan.',
            'ok' => true,
        ]);
    }

    public function sendMessage(Request $request, string $id)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
        ]);

        $order = $this->findBuyerOrder($id);
        abort_unless($order, 404);

        OrderMessage::create([
            'order_id' => $order->id,
            'sender_id' => Auth::id(),
            'message' => trim($data['message']),
        ]);

        return back()->with('toast', ['msg' => 'Pesan terkirim dan tercatat sebagai log koordinasi.', 'ok' => true]);
    }

    public function reportDispute(Request $request, string $id)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'Alasan laporan wajib diisi.',
            'reason.min' => 'Jelaskan kendala minimal 10 karakter.',
        ]);

        $order = $this->findBuyerOrder($id);
        abort_unless($order, 404);

        if ((int) $order->order_status !== 3 || ! $order->completed_at) {
            return back()->with('toast', [
                'msg' => 'Laporan masalah hanya dapat diajukan setelah pesanan selesai di titik temu.',
                'ok' => false,
            ]);
        }

        if (now()->greaterThan($order->completed_at->copy()->addHours(2))) {
            return back()->with('toast', [
                'msg' => 'Batas waktu pengajuan komplain (maksimal 2 jam setelah selesai) telah berakhir.',
                'ok' => false,
            ]);
        }

        if ($order->disputes()->where('status', 'open')->exists()) {
            return back()->with('toast', [
                'msg' => 'Laporan sengketa untuk pesanan ini sudah terdaftar dan sedang ditinjau admin.',
                'ok' => false,
            ]);
        }

        DB::transaction(function () use ($order, $data) {
            Dispute::create([
                'order_id' => $order->id,
                'reporter_id' => Auth::id(),
                'reason' => trim($data['reason']),
                'status' => 'open',
            ]);

            if ($order->payment_status === 'released' && $order->payment_method === 'qris_escrow') {
                $order->update(['payment_status' => 'paid_held']);
            }
        });

        return back()->with('toast', [
            'msg' => 'Laporan sengketa berhasil dikirim ke Admin Kampus untuk mediasi.',
            'ok' => true,
        ]);
    }

    public function profile()
    {
        $user = Auth::user();
        $unreadNotifCount = 0;
        try {
            $unreadNotifCount = $user->unreadNotifications()->count();
        } catch (\Throwable) {
        }

        return view('buyer.profile', [
            'user' => ViewPresenter::user($user),
            'totalOrders' => $user->orders()->count(),
            'completedOrders' => $user->completedOrdersCount(),
            'unreadNotifCount' => $unreadNotifCount,
        ]);
    }

    public function notifications()
    {
        $user = Auth::user();
        $notifications = collect();
        try {
            $notifications = $user->notifications()->latest()->limit(30)->get();
            $user->unreadNotifications()->update(['read_at' => now()]);
        } catch (\Throwable) {
        }

        return view('buyer.notifications', [
            'notifications' => $notifications,
        ]);
    }

    /* ----------------------------- Upgrade Pembeli ke Penjual ----------------------------- */

    public function showUpgradeSeller()
    {
        $user = Auth::user()->load('store');

        return view('buyer.upgrade-seller', [
            'user' => $user,
            'store' => $user->store,
        ]);
    }

    public function submitUpgradeSeller(Request $request)
    {
        $user = Auth::user();

        if ($user->isApprovedSeller()) {
            return redirect()->route('seller.dashboard')
                ->with('toast', ['msg' => 'Akun kamu sudah aktif sebagai Penjual.', 'ok' => true]);
        }

        // Normalisasi NIM secara defensif: hapus spasi & strip domain jika pengguna menempel email lengkap
        $rawNim = trim((string) $request->input('nim', ''));
        if (str_contains($rawNim, '@')) {
            $rawNim = strstr($rawNim, '@', true) ?: '';
        }
        $cleanNim = preg_replace('/\s+/', '', $rawNim) ?? '';
        $request->merge(['nim' => $cleanNim]);

        $data = $request->validate([
            'store_logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'nim' => ['required', 'regex:/^\d{8,15}$/', 'unique:users,nim,'.$user->id],
            'fakultas' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'digits:4'],
            'prodi' => ['required', 'string', 'max:100'],
            'store_name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{9,16}$/'],
        ], [
            'store_logo.required' => 'Foto logo toko wajib diunggah.',
            'store_logo.image' => 'File logo toko harus berupa gambar.',
            'store_logo.mimes' => 'Format foto logo toko harus JPG, PNG, atau WEBP.',
            'store_logo.max' => 'Ukuran foto logo toko maksimal 2 MB.',
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'nim.regex' => 'NIM harus berupa angka 8–15 digit tanpa spasi.',
            'nim.unique' => 'NIM / email kampus ini sudah terdaftar pada akun lain.',
            'fakultas.required' => 'Fakultas wajib diisi.',
            'angkatan.required' => 'Tahun angkatan wajib diisi.',
            'angkatan.digits' => 'Tahun angkatan harus berupa 4 digit angka (contoh: 2023).',
            'prodi.required' => 'Jurusan / Program Studi wajib diisi.',
            'store_name.required' => 'Nama toko wajib diisi.',
            'store_name.min' => 'Nama toko minimal 3 karakter.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor HP / WhatsApp tidak valid.',
        ]);

        // Konstruksi email kampus secara ketat di server (jangan pernah percaya domain dari klien)
        $campusEmail = $data['nim'].'@student.walisongo.ac.id';

        $emailTaken = \App\Models\User::where('campus_email', $campusEmail)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailTaken) {
            return back()->withInput()->withErrors([
                'nim' => 'NIM / email kampus ini sudah terdaftar pada akun lain.',
            ]);
        }

        $cloudinary = app(\App\Services\CloudinaryService::class);
        $oldLogo = $user->store?->logo;
        $logoPath = $cloudinary->upload($request->file('store_logo'), 'stores', 600);
        if ($oldLogo && $oldLogo !== $logoPath) {
            $cloudinary->deleteByUrl($oldLogo);
        }

        DB::transaction(function () use ($user, $data, $campusEmail, $logoPath) {
            $user->update([
                'nim' => $data['nim'],
                'campus_email' => $campusEmail,
                'fakultas' => trim($data['fakultas']),
                'angkatan' => trim($data['angkatan']),
                'prodi' => trim($data['prodi']),
                'phone' => trim($data['phone']),
                'seller_verification_status' => 'pending',
                'seller_rejection_note' => null,
            ]);

            Store::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => trim($data['store_name']),
                    'logo' => $logoPath,
                    'phone' => trim($data['phone']),
                    'is_open' => false,
                ]
            );
        });

        try {
            \Illuminate\Support\Facades\Mail::to($campusEmail)->send(new \App\Mail\BankVerificationMail(
                mailSubject: '[FoodieCampus] Pengajuan Buka Toko Diterima',
                heading: 'Pengajuan Buka Toko Sedang Diverifikasi',
                messageBody: "Halo {$user->name}, pengajuan buka toko \"".trim($data['store_name'])."\" dengan NIM {$data['nim']} ({$campusEmail}) telah diterima dan sedang ditinjau oleh Admin Kampus.",
                reason: null,
                ctaLabel: 'Lihat Status Pengajuan',
                ctaUrl: route('buyer.upgrade-seller')
            ));
        } catch (\Throwable) {
        }

        return redirect()->route('buyer.upgrade-seller')
            ->with('toast', ['msg' => "Pengajuan buka toko dengan email {$campusEmail} terkirim! Menunggu verifikasi Admin Kampus.", 'ok' => true]);
    }
}
