<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderMessage;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\Store;
use App\Support\ViewPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SellerController extends Controller
{
    protected function currentStore(): ?Store
    {
        return Store::with('user')->where('user_id', Auth::id())->first()
            ?? Store::with('user')->first();
    }

    protected function storeOrders(?Store $store)
    {
        if (! $store) {
            return collect();
        }

        return Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category', 'messages.sender', 'disputes.reporter', 'disputes.reportedUser', 'disputes.resolver', 'disputes.logs.actor'])
            ->where('store_id', $store->id)
            ->latest()
            ->get();
    }

    protected function findSellerOrder(string $identifier): ?Order
    {
        $store = $this->currentStore();
        if (! $store) {
            return null;
        }

        return Order::with(['buyer', 'store.user', 'items.product.store', 'items.product.category', 'messages.sender', 'disputes.reporter', 'disputes.reportedUser', 'disputes.resolver', 'disputes.logs.actor'])
            ->where('store_id', $store->id)
            ->where(function ($q) use ($identifier) {
                $q->where('order_code', $identifier);
                if (ctype_digit($identifier)) {
                    $q->orWhere('id', (int) $identifier);
                }
            })
            ->first();
    }

    public function dashboard(\App\Services\CodSettlementService $codService)
    {
        $store = $this->currentStore();
        if ($store) {
            $codService->autoCompleteExpiredCodHandovers($store->id);
            $store->refresh();
        }
        $orders = $this->storeOrders($store);

        $activeOrders = $orders->filter(fn (Order $o) => $o->order_status >= 0 && $o->order_status < 3);
        $active = $activeOrders
            ->map(fn (Order $o) => ViewPresenter::order($o))
            ->values()
            ->all();

        $pendingConfirmCount = $orders->where('order_status', 0)->count();
        $doneOrders = $orders->filter(fn (Order $o) => $o->isWithdrawableForSeller());
        $revenue = (int) $doneOrders->sum('total_amount');

        $poQuery = $store
            ? Product::with(['store', 'category'])
                ->where('store_id', $store->id)
                ->where('is_preorder', true)
                ->where('is_active', true)
                ->get()
            : collect();

        $poTotalQuota = (int) $poQuery->sum('total_quota');
        $poRemainingQuota = (int) $poQuery->sum('quota');
        $poSoldQuota = max(0, $poTotalQuota - $poRemainingQuota);
        $poSoldPct = $poTotalQuota > 0 ? (int) round(($poSoldQuota / $poTotalQuota) * 100) : 0;

        $closing = $poQuery
            ->filter(fn (Product $p) => (int) $p->quota > 0)
            ->sortBy('quota')
            ->take(3)
            ->map(fn (Product $p) => ViewPresenter::product($p))
            ->values()
            ->all();

        // Grafik pesanan nyata 7 hari terakhir (WIB)
        $dayNames = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $todayJkt = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
        $dailyCounts = [];
        $weeklyOrdersCount = 0;
        $weeklyGmv = 0;

        for ($i = 6; $i >= 0; $i--) {
            $day = $todayJkt->copy()->subDays($i);
            $dayOrders = $orders->filter(function (Order $o) use ($day) {
                return $o->created_at && $o->created_at->copy()->timezone('Asia/Jakarta')->isSameDay($day);
            });
            $cnt = $dayOrders->count();
            $weeklyOrdersCount += $cnt;
            $weeklyGmv += (int) $dayOrders->where('order_status', '>=', 0)->sum('total_amount');
            $dailyCounts[] = [
                'label' => $dayNames[$day->dayOfWeekIso] ?? $day->format('D'),
                'count' => $cnt,
                'is_today' => $i === 0,
            ];
        }

        $maxDaily = max(1, (int) collect($dailyCounts)->max('count'));
        $chart = array_map(function (array $d) use ($maxDaily) {
            return [
                $d['label'],
                $d['count'] > 0 ? max(12, (int) round(($d['count'] / $maxDaily) * 100)) : 0,
                $d['count'],
                $d['is_today'],
            ];
        }, $dailyCounts);

        return view('seller.dashboard', [
            'storeName' => $store?->name ?? 'Toko Saya',
            'storeModel' => $store,
            'active' => $active,
            'pendingConfirmCount' => $pendingConfirmCount,
            'revenue' => $revenue,
            'doneCount' => $doneOrders->count(),
            'poSoldQuota' => $poSoldQuota,
            'poTotalQuota' => $poTotalQuota,
            'poSoldPct' => $poSoldPct,
            'activePoCount' => $poQuery->count(),
            'unreadChatCount' => chat_unread_count('seller'),
            'closing' => $closing,
            'chart' => $chart,
            'weeklyOrdersCount' => $weeklyOrdersCount,
            'weeklyGmv' => $weeklyGmv,
        ]);
    }

    public function orders(Request $request)
    {
        $store = $this->currentStore();
        $tab = max(0, min(3, (int) $request->query('tab', 0)));
        $orders = $this->storeOrders($store);
        $all = $orders->map(fn (Order $o) => ViewPresenter::order($o))->all();

        return view('seller.orders', [
            'storeName' => $store?->name ?? 'Toko Saya',
            'tab' => $tab,
            'tabs' => [[0, 'Baru'], [1, 'Diproses'], [2, 'Siap'], [3, 'Selesai']],
            'all' => $all,
            'list' => array_values(array_filter($all, fn ($o) => $o['status'] === $tab)),
            'activeCount' => $orders->filter(fn (Order $o) => $o->order_status >= 0 && $o->order_status < 3)->count(),
        ]);
    }

    public function orderDetail(string $id)
    {
        $order = $this->findSellerOrder($id);
        abort_unless($order, 404);

        return view('seller.order-detail', ['o' => ViewPresenter::order($order)]);
    }

    public function sendMessage(Request $request, string $id)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
        ]);

        $order = $this->findSellerOrder($id);
        abort_unless($order, 404);

        OrderMessage::create([
            'order_id' => $order->id,
            'sender_id' => Auth::id(),
            'message' => trim($data['message']),
        ]);

        return back()->with('toast', ['msg' => 'Pesan terkirim ke pembeli dan tercatat di log pesanan.', 'ok' => true]);
    }

    public function updateStatus(Request $request, string $id)
    {
        $order = $this->findSellerOrder($id);
        abort_unless($order, 404);

        if ($order->is_disputed) {
            return back()->with('toast', ['msg' => 'Status pesanan sedang dibekukan karena ada laporan sengketa aktif dalam tinjauan Admin.', 'ok' => false]);
        }

        $current = (int) $order->order_status;
        if ($current < 0 || $current >= 3) {
            return back()->with('toast', ['msg' => 'Status pesanan tidak dapat diperbarui lagi.', 'ok' => false]);
        }

        if ($order->isPureCod() && $current === 2) {
            return back()->with('toast', [
                'msg' => 'Untuk pesanan COD, unggah foto bukti serah terima terlebih dahulu di halaman Detail Pesanan.',
                'ok' => false,
            ]);
        }

        $next = $current + 1;

        DB::transaction(function () use ($order, $next) {
            $order->order_status = $next;

            if ($next === 3) {
                $order->completed_at = now();

                if (! $order->disputes()->where('status', 'open')->exists()) {
                    $order->payment_status = 'released';
                }

                $order->loadMissing(['store', 'items.product']);
                $totalQty = (int) $order->items->sum('qty');
                if ($order->store && $totalQty > 0) {
                    $order->store->increment('total_sold', $totalQty);
                }
                foreach ($order->items as $item) {
                    if ($item->product) {
                        $item->product->increment('sold_count', (int) $item->qty);
                    }
                }
            }

            $order->save();
        });

        if ($next === 3 && ! $order->isPureCod()) {
            app(\App\Services\CodSettlementService::class)->autoOffsetDebtOnMidtransCompletion($order);
        }

        $msg = match ($next) {
            1 => 'Pesanan dikonfirmasi dan mulai diproses.',
            2 => 'Pesanan ditandai siap di titik temu.',
            3 => 'Pesanan selesai di titik temu. Dana dilepaskan jika tidak ada sengketa.',
            default => 'Status pesanan diperbarui.',
        };

        try {
            $order->loadMissing(['buyer', 'store']);
            if ($order->buyer) {
                $notifTitle = match ($next) {
                    1 => "Pesanan {$order->order_code} sedang diproses",
                    2 => "Pesanan {$order->order_code} siap di titik temu",
                    3 => "Pesanan {$order->order_code} telah selesai",
                    default => "Pembaruan pesanan {$order->order_code}",
                };
                $storeName = $order->store?->name ?? 'Penjual';
                $order->buyer->notify(new \App\Notifications\BankVerificationNotification(
                    title: $notifTitle,
                    body: "{$storeName}: {$msg}",
                    status: $next === 3 ? 'approved' : 'pending',
                    actionUrl: route('buyer.order', $order->order_code),
                    category: 'orders'
                ));
            }
        } catch (\Throwable) {
        }

        return back()->with('toast', ['msg' => $msg, 'ok' => true]);
    }

    public function declineCodOrder(string $id)
    {
        $order = $this->findSellerOrder($id);
        abort_unless($order, 404);

        if (! $order->isPureCod() || (int) $order->order_status !== 0 || $order->is_disputed) {
            return back()->with('toast', [
                'msg' => 'Hanya pesanan COD yang belum dikonfirmasi yang dapat ditolak.',
                'ok' => false,
            ]);
        }

        DB::transaction(function () use ($order) {
            $locked = Order::with('items.product')->where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->order_status !== 0) {
                return;
            }
            $locked->order_status = -1;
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

        try {
            $order->loadMissing(['buyer', 'store']);
            if ($order->buyer) {
                $title = "Pesanan COD {$order->order_code} ditolak penjual";
                $body = ($order->store?->name ?? 'Penjual').' tidak dapat memproses pesanan COD ini saat ini. Kamu dapat memesan ulang atau memilih metode QRIS/Midtrans.';
                $url = route('buyer.order', $order->order_code);
                $order->buyer->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'rejected', $url, 'orders'));
            }
        } catch (\Throwable) {
        }

        return back()->with('toast', [
            'msg' => "Pesanan COD {$order->order_code} ditolak tanpa penalti strike. Stok telah dikembalikan.",
            'ok' => true,
        ]);
    }

    public function submitCodHandover(Request $request, string $id, \App\Services\CloudinaryService $cloudinary)
    {
        $order = $this->findSellerOrder($id);
        abort_unless($order, 404);

        if (! $order->isPureCod() || (int) $order->order_status !== 2 || $order->is_disputed) {
            return back()->with('toast', [
                'msg' => 'Bukti serah terima COD hanya dapat diunggah saat pesanan siap di titik temu.',
                'ok' => false,
            ]);
        }

        $request->validate([
            'handover_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'handover_photo.required' => 'Foto bukti serah terima wajib diunggah.',
            'handover_photo.image' => 'File bukti serah terima harus berupa gambar.',
            'handover_photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'handover_photo.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $photoUrl = $cloudinary->upload($request->file('handover_photo'), 'handovers', 1600);

        $order->update([
            'handover_photo_url' => $photoUrl,
            'handover_submitted_at' => now(),
        ]);

        try {
            $order->loadMissing(['buyer', 'store']);
            if ($order->buyer) {
                $title = "Bukti serah terima COD {$order->order_code} diunggah";
                $body = ($order->store?->name ?? 'Penjual').' telah mengunggah foto bukti serah terima & pembayaran tunai. Konfirmasi "Pesanan Diterima" dalam 2 jam atau laporkan jika ada kendala.';
                $url = route('buyer.order', $order->order_code);
                $order->buyer->notify(new \App\Notifications\BankVerificationNotification($title, $body, 'pending', $url, 'orders'));
                if (! empty($order->buyer->email)) {
                    \Illuminate\Support\Facades\Mail::to($order->buyer->email)->send(new \App\Mail\BankVerificationMail(
                        mailSubject: "[FoodieCampus] {$title}",
                        heading: $title,
                        messageBody: $body,
                        reason: null,
                        ctaLabel: 'Konfirmasi Pesanan Diterima',
                        ctaUrl: $url
                    ));
                }
            }
        } catch (\Throwable) {
        }

        return back()->with('toast', [
            'msg' => 'Foto bukti serah terima berhasil diunggah! Menunggu konfirmasi pembeli (otomatis selesai dalam 2 jam).',
            'ok' => true,
        ]);
    }

    public function products(Request $request)
    {
        $store = $this->currentStore();
        $filter = in_array($request->query('filter'), ['ready', 'preorder'], true)
            ? (string) $request->query('filter')
            : 'all';

        $baseQuery = Product::with(['store', 'category'])
            ->when($store, fn ($q) => $q->where('store_id', $store->id));

        $counts = [
            'all' => $store ? (clone $baseQuery)->count() : 0,
            'ready' => $store ? (clone $baseQuery)->where('is_preorder', false)->count() : 0,
            'preorder' => $store ? (clone $baseQuery)->where('is_preorder', true)->count() : 0,
        ];

        $products = $store
            ? (clone $baseQuery)
                ->when($filter === 'ready', fn ($q) => $q->where('is_preorder', false))
                ->when($filter === 'preorder', fn ($q) => $q->where('is_preorder', true))
                ->latest()
                ->get()
                ->map(fn (Product $p) => ViewPresenter::product($p))
                ->all()
            : [];

        return view('seller.products', [
            'products' => $products,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function productForm(?string $id = null)
    {
        $store = $this->currentStore();
        $product = null;

        if ($id !== null) {
            $product = Product::with(['store', 'category', 'optionGroups.options', 'images'])
                ->when($store, fn ($q) => $q->where('store_id', $store->id))
                ->findOrFail($id);
        }

        return view('seller.product-form', [
            'p' => $product ? ViewPresenter::product($product) : null,
            'categories' => Category::where('is_active', true)->orderBy('id')->pluck('name')->all(),
        ]);
    }

    protected function syncProductOptions(Product $product, array $rawGroups): void
    {
        $product->optionGroups()->delete();

        $groupOrder = 0;
        foreach ($rawGroups as $groupData) {
            $groupName = trim((string) ($groupData['name'] ?? ''));
            if ($groupName === '') {
                continue;
            }

            $rawOptions = is_array($groupData['options'] ?? null) ? $groupData['options'] : [];
            $validOptions = [];
            foreach ($rawOptions as $optData) {
                $optName = trim((string) ($optData['name'] ?? ''));
                if ($optName === '') {
                    continue;
                }
                $validOptions[] = [
                    'name' => $optName,
                    'extra_price' => max(0, (int) ($optData['extra_price'] ?? 0)),
                ];
            }

            if (! $validOptions) {
                continue;
            }

            $group = ProductOptionGroup::create([
                'product_id' => $product->id,
                'name' => $groupName,
                'is_required' => ! empty($groupData['is_required']),
                'sort_order' => $groupOrder++,
            ]);

            foreach ($validOptions as $optOrder => $opt) {
                ProductOption::create([
                    'product_option_group_id' => $group->id,
                    'name' => $opt['name'],
                    'extra_price' => $opt['extra_price'],
                    'sort_order' => $optOrder,
                ]);
            }
        }
    }

    protected function syncProductGallery(Product $product, Request $request): array
    {
        $product->loadMissing('images');
        $cloudinary = app(\App\Services\CloudinaryService::class);

        $oldPaths = $product->images->pluck('image_path')->all();
        if (! empty($product->image_url) && ! in_array($product->image_url, $oldPaths, true)) {
            $oldPaths[] = $product->image_url;
        }

        $existingInput = is_array($request->input('gallery_existing')) ? $request->input('gallery_existing') : [];
        $finalPaths = [];

        for ($i = 0; $i < 3; $i++) {
            if ($request->hasFile("gallery_files.{$i}")) {
                $finalPaths[] = $cloudinary->upload($request->file("gallery_files.{$i}"), 'products', 1200);
            } else {
                $candidate = trim((string) ($existingInput[$i] ?? ''));
                if ($candidate !== '' && in_array($candidate, $oldPaths, true)) {
                    $finalPaths[] = $candidate;
                }
            }
        }

        // Fallback untuk upload tunggal legacy jika ada
        if (empty($finalPaths) && $request->hasFile('image')) {
            $finalPaths[] = $cloudinary->upload($request->file('image'), 'products', 1200);
        }

        // Hapus file yatim dari Cloudinary atau disk lokal
        foreach ($oldPaths as $oldPath) {
            if ($oldPath && ! in_array($oldPath, $finalPaths, true)) {
                $cloudinary->deleteByUrl($oldPath);
            }
        }

        $product->images()->delete();
        foreach ($finalPaths as $order => $path) {
            \App\Models\ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $path,
                'sort_order' => $order,
                'is_primary' => $order === 0,
            ]);
        }

        $product->update([
            'image_url' => $finalPaths[0] ?? null,
        ]);

        return $finalPaths;
    }

    public function storeProduct(Request $request)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $minProductPrice = (int) config('foodiecampus.min_product_price', 5000);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'cat' => ['required', 'string', 'exists:categories,name'],
            'price' => ['required', 'integer', 'min:'.$minProductPrice, 'max:10000000'],
            'discount_price' => ['nullable', 'integer', 'min:1', 'lt:price'],
            'desc' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_files' => ['nullable', 'array', 'max:3'],
            'gallery_files.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'option_groups' => ['nullable', 'array'],
            'option_groups.*.name' => ['nullable', 'string', 'max:120'],
            'option_groups.*.options' => ['nullable', 'array'],
            'option_groups.*.options.*.name' => ['nullable', 'string', 'max:120'],
            'option_groups.*.options.*.extra_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'cat.required' => 'Kategori produk wajib dipilih.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga produk minimal Rp'.number_format($minProductPrice, 0, ',', '.').'.',
            'discount_price.integer' => 'Harga diskon harus berupa angka bulat.',
            'discount_price.min' => 'Harga diskon harus lebih besar dari Rp0.',
            'discount_price.lt' => 'Harga diskon harus lebih kecil dari harga normal produk.',
            'gallery_files.*.image' => 'File foto produk harus berupa gambar.',
            'gallery_files.*.mimes' => 'Format foto produk harus JPG, PNG, atau WEBP.',
            'gallery_files.*.max' => 'Ukuran setiap foto produk maksimal 2 MB.',
            'image.image' => 'File foto produk harus berupa gambar.',
            'image.mimes' => 'Format foto produk harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto produk maksimal 2 MB.',
        ]);

        $hasAnyUpload = $request->hasFile('image')
            || $request->hasFile('gallery_files.0')
            || $request->hasFile('gallery_files.1')
            || $request->hasFile('gallery_files.2');

        if (! $hasAnyUpload) {
            return back()->withInput()->withErrors([
                'image' => 'Minimal 1 foto produk (Foto Utama) wajib diunggah.',
            ]);
        }

        $category = Category::where('name', $data['cat'])->firstOrFail();
        $isPreorder = $request->boolean('is_preorder');
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($store, $category, $data, $request, $isPreorder, $isActive) {
            $product = Product::create([
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => trim($data['name']),
                'price' => (int) $data['price'],
                'discount_price' => isset($data['discount_price']) && $data['discount_price'] !== '' ? (int) $data['discount_price'] : null,
                'description' => isset($data['desc']) ? trim($data['desc']) : null,
                'image_url' => null,
                'emoji' => '🍽️',
                'grad' => 'g1',
                'quota' => 20,
                'total_quota' => 20,
                'po_deadline' => $isPreorder ? 'Tutup 20.00' : null,
                'default_pickup' => 'Disepakati lewat Obrolan',
                'rating' => 5.00,
                'sold_count' => 0,
                'moderation_status' => 'pending',
                'is_active' => $isActive,
                'is_preorder' => $isPreorder,
            ]);

            $this->syncProductGallery($product, $request);
            $this->syncProductOptions($product, $request->input('option_groups', []));
        });

        return redirect()->route('seller.products')
            ->with('toast', ['msg' => 'Produk baru berhasil disimpan dan masuk antrean moderasi admin.', 'ok' => true]);
    }

    public function updateProduct(Request $request, int $id)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $product = Product::with('images')->where('store_id', $store->id)->findOrFail($id);
        $minProductPrice = (int) config('foodiecampus.min_product_price', 5000);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'cat' => ['required', 'string', 'exists:categories,name'],
            'price' => ['required', 'integer', 'min:'.$minProductPrice, 'max:10000000'],
            'discount_price' => ['nullable', 'integer', 'min:1', 'lt:price'],
            'desc' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_files' => ['nullable', 'array', 'max:3'],
            'gallery_files.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_existing' => ['nullable', 'array', 'max:3'],
            'option_groups' => ['nullable', 'array'],
            'option_groups.*.name' => ['nullable', 'string', 'max:120'],
            'option_groups.*.options' => ['nullable', 'array'],
            'option_groups.*.options.*.name' => ['nullable', 'string', 'max:120'],
            'option_groups.*.options.*.extra_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'cat.required' => 'Kategori produk wajib dipilih.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga produk minimal Rp'.number_format($minProductPrice, 0, ',', '.').'.',
            'discount_price.integer' => 'Harga diskon harus berupa angka bulat.',
            'discount_price.min' => 'Harga diskon harus lebih besar dari Rp0.',
            'discount_price.lt' => 'Harga diskon harus lebih kecil dari harga normal produk.',
            'gallery_files.*.image' => 'File foto produk harus berupa gambar.',
            'gallery_files.*.mimes' => 'Format foto produk harus JPG, PNG, atau WEBP.',
            'gallery_files.*.max' => 'Ukuran setiap foto produk maksimal 2 MB.',
            'image.image' => 'File foto produk harus berupa gambar.',
            'image.mimes' => 'Format foto produk harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto produk maksimal 2 MB.',
        ]);

        $existingInput = is_array($request->input('gallery_existing')) ? array_filter($request->input('gallery_existing'), fn ($v) => trim((string) $v) !== '') : [];
        $hasAnyPhoto = ! empty($existingInput)
            || $request->hasFile('image')
            || $request->hasFile('gallery_files.0')
            || $request->hasFile('gallery_files.1')
            || $request->hasFile('gallery_files.2');

        if (! $hasAnyPhoto) {
            return back()->withInput()->withErrors([
                'image' => 'Minimal 1 foto produk wajib dipertahankan.',
            ]);
        }

        $category = Category::where('name', $data['cat'])->firstOrFail();
        $isPreorder = $request->boolean('is_preorder');
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($product, $category, $data, $request, $isPreorder, $isActive) {
            $product->update([
                'category_id' => $category->id,
                'name' => trim($data['name']),
                'price' => (int) $data['price'],
                'discount_price' => isset($data['discount_price']) && $data['discount_price'] !== '' ? (int) $data['discount_price'] : null,
                'description' => isset($data['desc']) ? trim($data['desc']) : null,
                'is_active' => $isActive,
                'is_preorder' => $isPreorder,
                'po_deadline' => $isPreorder ? ($product->po_deadline ?: 'Tutup 20.00') : null,
            ]);

            $this->syncProductGallery($product, $request);
            $this->syncProductOptions($product, $request->input('option_groups', []));
        });

        return redirect()->route('seller.products')
            ->with('toast', ['msg' => 'Perubahan produk berhasil disimpan.', 'ok' => true]);
    }

    public function toggleProductActive(int $id)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $product = Product::where('store_id', $store->id)->findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('toast', [
            'msg' => "Status produk {$product->name} diubah menjadi ".($product->is_active ? 'Aktif.' : 'Nonaktif.'),
            'ok' => true,
        ]);
    }

    public function toggleReadyAvailability(int $id)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $product = Product::where('store_id', $store->id)->findOrFail($id);
        $nextState = ! ($product->is_ready_available === null ? true : (bool) $product->is_ready_available);
        $product->update([
            'is_ready_available' => $nextState,
            'ready_stock_mode' => $nextState ? 'unlimited' : 'out_of_stock',
            'ready_stock_qty' => null,
        ]);

        return back()->with('toast', [
            'msg' => "Ketersediaan {$product->name} diubah menjadi ".($nextState ? 'Ready Stock.' : 'Stok Habis.'),
            'ok' => true,
        ]);
    }

    public function updateReadyStock(Request $request, int $id)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $product = Product::where('store_id', $store->id)->findOrFail($id);

        $data = $request->validate([
            'ready_stock_mode' => ['required', 'in:unlimited,limited,out_of_stock'],
            'ready_stock_qty' => ['required_if:ready_stock_mode,limited', 'nullable', 'integer', 'min:1', 'max:9'],
            'ready_low_stock_message' => ['nullable', 'string', 'max:160'],
        ], [
            'ready_stock_qty.required_if' => 'Jumlah sisa porsi (1–9) wajib diisi untuk status Stok Hampir Habis.',
            'ready_stock_qty.min' => 'Jumlah sisa porsi minimal 1.',
            'ready_stock_qty.max' => 'Jumlah sisa porsi maksimal 9.',
        ]);

        $mode = $data['ready_stock_mode'];
        $qty = $mode === 'limited' ? (int) $data['ready_stock_qty'] : null;
        $msg = $mode === 'limited' && isset($data['ready_low_stock_message']) && trim($data['ready_low_stock_message']) !== ''
            ? trim($data['ready_low_stock_message'])
            : null;

        $product->update([
            'ready_stock_mode' => $mode,
            'ready_stock_qty' => $qty,
            'ready_low_stock_message' => $msg,
            'is_ready_available' => $mode !== 'out_of_stock',
        ]);

        $toast = match ($mode) {
            'limited' => "Stok {$product->name} diatur menjadi Hampir Habis (tersisa {$qty} porsi).",
            'out_of_stock' => "Status {$product->name} diubah menjadi Stok Habis.",
            default => "Status {$product->name} diubah menjadi Ready Stock (Tersedia).",
        };

        return back()->with('toast', ['msg' => $toast, 'ok' => true]);
    }

    public function updatePreorder(Request $request, int $id)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $product = Product::where('store_id', $store->id)->findOrFail($id);

        $data = $request->validate([
            'quota' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'close' => ['nullable', 'string', 'max:50'],
            'po_low_stock_threshold' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'po_low_stock_message' => ['nullable', 'string', 'max:160'],
        ]);

        $isPreorder = $request->boolean('close_now') ? false : $request->boolean('is_preorder');
        $orderedQty = (int) OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('order_status', '!=', -1))
            ->sum('qty');

        $totalQuota = isset($data['quota']) ? max(0, (int) $data['quota']) : max(0, (int) $product->total_quota);
        $remaining = max(0, $totalQuota - $orderedQty);

        $deadline = $product->po_deadline;
        if ($isPreorder) {
            if (! empty($data['close']) && str_contains($data['close'], 'T')) {
                $timePart = substr(explode('T', $data['close'])[1], 0, 5);
                $deadline = 'Tutup '.str_replace(':', '.', $timePart);
            } elseif (empty($deadline)) {
                $deadline = 'Tutup 20.00';
            }
        } else {
            $deadline = null;
        }

        $product->update([
            'is_preorder' => $isPreorder,
            'quota' => $remaining,
            'total_quota' => $totalQuota,
            'po_deadline' => $deadline,
            'po_low_stock_threshold' => isset($data['po_low_stock_threshold']) ? (int) $data['po_low_stock_threshold'] : 5,
            'po_low_stock_message' => isset($data['po_low_stock_message']) && trim($data['po_low_stock_message']) !== ''
                ? trim($data['po_low_stock_message'])
                : null,
        ]);

        $msg = $isPreorder
            ? 'Pengaturan Pre-Order diaktifkan dan disimpan.'
            : 'Status Pre-Order dinonaktifkan. Produk tampil sebagai Ready Stock.';

        return back()->with('toast', ['msg' => $msg, 'ok' => true]);
    }

    public function preorder(?string $id = null)
    {
        $store = $this->currentStore();
        $singleMode = $id !== null;

        $query = Product::with(['store', 'category'])
            ->when($store, fn ($q) => $q->where('store_id', $store->id));

        if ($singleMode) {
            $product = $query->findOrFail($id);
            $collection = collect([$product]);
        } else {
            $collection = $query->where('is_preorder', true)->latest()->get();
        }

        $productIds = $collection->pluck('id')->all();
        $orderedMap = $productIds
            ? OrderItem::selectRaw('product_id, COALESCE(SUM(qty), 0) as ordered_total')
                ->whereIn('product_id', $productIds)
                ->whereHas('order', fn ($q) => $q->where('order_status', '!=', -1))
                ->groupBy('product_id')
                ->pluck('ordered_total', 'product_id')
            : collect();

        $poProducts = $collection->map(function (Product $product) use ($orderedMap) {
            $presented = ViewPresenter::product($product);
            $orderedQty = (int) ($orderedMap->get($product->id, 0));
            $totalQuota = max(0, (int) ($product->total_quota ?: $product->quota));
            $remaining = max(0, $totalQuota - $orderedQty);

            $presented['ordered_qty'] = $orderedQty;
            $presented['totalQuota'] = $totalQuota;
            $presented['quota'] = $remaining;

            return $presented;
        })->values()->all();

        $pickups = PickupPoint::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (PickupPoint $pk) => ViewPresenter::pickup($pk))
            ->all();

        return view('seller.preorder', [
            'poProducts' => $poProducts,
            'singleMode' => $singleMode,
            'pickups' => $pickups,
        ]);
    }

    public function pickup()
    {
        $store = $this->currentStore();
        $pickups = PickupPoint::where(function ($q) use ($store) {
            $q->whereNull('store_id');
            if ($store) {
                $q->orWhere('store_id', $store->id);
            }
        })
            ->orderBy('id')
            ->get()
            ->map(fn (PickupPoint $pk) => ViewPresenter::pickup($pk))
            ->all();

        return view('seller.pickup', ['pickups' => $pickups]);
    }

    public function earnings(\App\Services\CodSettlementService $codService, \App\Services\SellerBalanceService $balanceService)
    {
        $store = $this->currentStore();
        if ($store) {
            $codService->autoCompleteExpiredCodHandovers($store->id);
            $store->refresh();
        }
        $orders = $this->storeOrders($store);
        $doneOrders = $orders->filter(fn (Order $o) => $o->isWithdrawableForSeller());
        $bal = $balanceService->summary($store);
        $withdrawals = $store
            ? \App\Models\Withdrawal::where('store_id', $store->id)->latest('created_at')->get()
            : collect();

        return view('seller.earnings', [
            'store' => ViewPresenter::store($store),
            'storeModel' => $store,
            'done' => $doneOrders->map(fn (Order $o) => ViewPresenter::order($o))->values()->all(),
            'revenue' => $bal['total_revenue'],
            'midtransRevenue' => $bal['midtrans_subtotal'],
            'codRevenue' => $bal['cod_subtotal'],
            'platformFee' => $bal['platform_fee'],
            'codFeeDeducted' => $bal['auto_deducted_cod_fees'],
            'availableBalance' => $bal['withdrawable_balance'],
            'heldAmount' => $bal['held_amount'],
            'codFeeDebt' => $bal['cod_fee_debt'],
            'codFeeCap' => Order::codDebtCap(),
            'frozenDisputeCount' => $bal['frozen_dispute_count'],
            'balanceSummary' => $bal,
            'withdrawals' => $withdrawals,
        ]);
    }

    public function createCodFeePayment(\App\Services\MidtransService $midtrans): \Illuminate\Http\JsonResponse
    {
        $store = $this->currentStore();
        abort_unless($store, 403);

        $debt = (int) ($store->cod_fee_debt ?? 0);
        if ($debt <= 0) {
            return response()->json(['ok' => false, 'message' => 'Tidak ada tagihan fee COD yang perlu dibayar.'], 422);
        }

        $orderId = 'CODFEE-'.$store->id.'-'.strtoupper(\Illuminate\Support\Str::random(6));
        $payment = \App\Models\CodFeePayment::create([
            'store_id' => $store->id,
            'midtrans_order_id' => $orderId,
            'amount' => $debt,
            'status' => \App\Models\CodFeePayment::STATUS_PENDING,
        ]);

        $snapToken = $midtrans->createCodFeeSnapToken($payment);
        if ($snapToken) {
            $payment->update(['snap_token' => $snapToken]);
        }

        return response()->json([
            'ok' => (bool) $snapToken,
            'payment_id' => $payment->id,
            'snap_token' => $snapToken,
            'verify_url' => route('seller.cod-fee.verify', $payment->id),
            'message' => $snapToken ? 'Token Midtrans siap.' : 'Gagal membuat token Midtrans. Periksa konfigurasi MIDTRANS_SERVER_KEY.',
        ], $snapToken ? 201 : 422);
    }

    public function verifyCodFeePayment(\App\Models\CodFeePayment $payment, \App\Services\MidtransService $midtrans): \Illuminate\Http\JsonResponse
    {
        $store = $this->currentStore();
        abort_unless($store && (int) $payment->store_id === (int) $store->id, 403);

        $res = $midtrans->verifyAndSettleCodFeePayment($payment);
        if ($res['paid']) {
            session()->flash('toast', ['msg' => $res['message'], 'ok' => true]);
        }

        return response()->json([
            'paid' => (bool) $res['paid'],
            'status' => (string) $res['status'],
            'message' => (string) $res['message'],
            'redirect_url' => route('seller.earnings'),
        ]);
    }

    public function codFeePaymentFinish(\App\Models\CodFeePayment $payment, \App\Services\MidtransService $midtrans)
    {
        $store = $this->currentStore();
        abort_unless($store && (int) $payment->store_id === (int) $store->id, 403);

        $res = $midtrans->verifyAndSettleCodFeePayment($payment);

        return redirect()->route('seller.earnings')->with('toast', [
            'msg' => $res['message'],
            'ok' => (bool) $res['paid'],
        ]);
    }

    public function promo()
    {
        $store = $this->currentStore();
        $products = $store
            ? Product::with(['store', 'category'])
                ->where('store_id', $store->id)
                ->get()
                ->map(fn (Product $p) => ViewPresenter::product($p))
                ->all()
            : [];

        return view('seller.promo', [
            'products' => $products,
            'promos' => [],
            'packages' => [
                ['Homepage Banner', '50.000', 'Tampil di carousel beranda selama 7 hari', 'megaphone'],
                ['Top Search', '35.000', 'Posisi 3 teratas untuk kata kunci terkait', 'search'],
                ['Story Highlight', '20.000', 'Sorotan di halaman toko selama 3 hari', 'star'],
            ],
        ]);
    }

    public function store()
    {
        return view('seller.store', ['store' => ViewPresenter::store($this->currentStore())]);
    }

    public function updateStore(Request $request)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'desc' => ['nullable', 'string', 'max:1000'],
            'hours' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:160'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'schedule_note' => ['nullable', 'string', 'max:160'],
            'active_days' => ['nullable', 'array'],
            'active_hours' => ['nullable', 'array'],
        ], [
            'name.required' => 'Nama toko wajib diisi.',
            'schedule_note.max' => 'Catatan jadwal maksimal 160 karakter.',
        ]);

        $enabledDays = is_array($request->input('active_days')) ? $request->input('active_days') : [];
        $rawHours = is_array($request->input('active_hours')) ? $request->input('active_hours') : [];
        $cleanActiveHours = [];

        foreach (Store::DAYS as $day) {
            if (! in_array($day, $enabledDays, true)) {
                continue;
            }

            $daySlots = is_array($rawHours[$day] ?? null) ? $rawHours[$day] : [];
            $validSlots = [];

            foreach ($daySlots as $slot) {
                $start = is_array($slot) ? trim((string) ($slot['start'] ?? '')) : '';
                $end = is_array($slot) ? trim((string) ($slot['end'] ?? '')) : '';

                if ($start === '' && $end === '') {
                    continue;
                }

                if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                    return back()->withInput()->withErrors([
                        'active_hours' => "Format jam tidak valid pada hari {$day}.",
                    ]);
                }

                if (strcmp($end, $start) <= 0) {
                    return back()->withInput()->withErrors([
                        'active_hours' => "Jam selesai harus lebih besar dari jam mulai pada hari {$day} ({$start} – {$end}).",
                    ]);
                }

                $validSlots[] = ['start' => $start, 'end' => $end];
            }

            if ($validSlots) {
                usort($validSlots, fn ($a, $b) => strcmp($a['start'], $b['start']));
                $cleanActiveHours[$day] = $validSlots;
            }
        }

        $store->update([
            'name' => trim($data['name']),
            'description' => trim((string) ($data['desc'] ?? '')),
            'operating_hours' => trim((string) ($data['hours'] ?? $store->operating_hours ?? '08.00 – 20.00')),
            'campus_area' => trim((string) ($data['area'] ?? $store->campus_area ?? 'Area Kampus')),
            'is_open' => $request->boolean('is_open'),
            'active_hours' => $cleanActiveHours ?: null,
            'schedule_note' => filled($data['schedule_note'] ?? null) ? trim((string) $data['schedule_note']) : null,
        ]);

        return redirect()->route('seller.store')->with('toast', [
            'msg' => 'Profil toko & jam aktif sesuai jadwal kuliah berhasil disimpan.',
            'ok' => true,
        ]);
    }

    public function updateActiveHours(Request $request)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $data = $request->validate([
            'day' => ['required', 'string', 'in:'.implode(',', Store::DAYS)],
            'enabled' => ['required', 'boolean'],
            'slots' => ['nullable', 'array'],
        ]);

        $day = $data['day'];
        $enabled = (bool) $data['enabled'];
        $currentHours = is_array($store->active_hours) ? $store->active_hours : [];
        $validSlots = [];

        if ($enabled) {
            $rawSlots = is_array($data['slots'] ?? null) ? $data['slots'] : [];
            foreach ($rawSlots as $slot) {
                $start = is_array($slot) ? trim((string) ($slot['start'] ?? '')) : '';
                $end = is_array($slot) ? trim((string) ($slot['end'] ?? '')) : '';

                if ($start === '' && $end === '') {
                    continue;
                }

                if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Format jam tidak valid pada hari {$day}.",
                    ], 422);
                }

                if (strcmp($end, $start) <= 0) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Jam selesai harus lebih besar dari jam mulai pada hari {$day} ({$start} – {$end}).",
                    ], 422);
                }

                $validSlots[] = ['start' => $start, 'end' => $end];
            }

            if (empty($validSlots)) {
                return response()->json([
                    'ok' => false,
                    'message' => "Tambahkan minimal satu rentang jam kosong untuk hari {$day}.",
                ], 422);
            }

            usort($validSlots, fn ($a, $b) => strcmp($a['start'], $b['start']));
            $currentHours[$day] = $validSlots;
        } else {
            unset($currentHours[$day]);
        }

        // Susun ulang urutan hari agar selalu rapi
        $orderedHours = [];
        foreach (Store::DAYS as $d) {
            if (! empty($currentHours[$d])) {
                $orderedHours[$d] = $currentHours[$d];
            }
        }

        $store->update([
            'active_hours' => $orderedHours ?: null,
        ]);

        $nowJkt = \Carbon\Carbon::now('Asia/Jakarta');

        return response()->json([
            'ok' => true,
            'day' => $day,
            'enabled' => $enabled,
            'slots' => $validSlots,
            'message' => "Jadwal hari {$day} berhasil disimpan!",
            'saved_at' => $nowJkt->format('H:i'),
            'saved_at_full' => $nowJkt->format('H:i:s'),
        ]);
    }

    public function updateBankAccount(Request $request)
    {
        $store = $this->currentStore();
        abort_unless($store, 403, 'Toko penjual belum ditemukan.');

        $rulesMap = Store::payoutRules();
        $allowedProviders = array_keys($rulesMap);

        $rawBankName = trim((string) $request->input('bank_name', ''));
        $sanitizedNumber = Store::sanitizePayoutNumber($rawBankName, (string) $request->input('bank_account_number', ''));

        $numberRules = ['required', 'string', 'regex:/^\d+$/'];
        $numberRegexMsg = 'Nomor rekening / E-Wallet harus berupa angka saja.';

        if (isset($rulesMap[$rawBankName])) {
            $rule = $rulesMap[$rawBankName];
            if ($rule['type'] === 'ewallet') {
                $numberRules = ['required', 'string', 'regex:/^08[0-9]{8,12}$/'];
                $numberRegexMsg = "Nomor HP {$rawBankName} harus diawali 08 dan terdiri dari 10–14 digit.";
            } else {
                $exact = (int) $rule['exact'];
                $numberRules = ['required', 'string', "regex:/^\\d{{$exact}}$/"];
                $numberRegexMsg = "Nomor rekening {$rawBankName} harus tepat {$exact} digit.";
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make([
            'bank_name' => $rawBankName,
            'bank_account_number' => $sanitizedNumber,
            'bank_account_holder' => trim((string) $request->input('bank_account_holder', '')),
        ], [
            'bank_name' => ['required', 'string', 'in:'.implode(',', $allowedProviders)],
            'bank_account_number' => $numberRules,
            'bank_account_holder' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'bank_name.required' => 'Pilih Bank atau E-Wallet terlebih dahulu.',
            'bank_name.in' => 'Bank atau E-Wallet yang dipilih tidak valid.',
            'bank_account_number.required' => 'Nomor rekening / nomor HP E-Wallet wajib diisi.',
            'bank_account_number.regex' => $numberRegexMsg,
            'bank_account_holder.required' => 'Nama pemilik rekening (Atas Nama) wajib diisi.',
            'bank_account_holder.min' => 'Nama pemilik rekening minimal 3 karakter.',
            'bank_account_holder.max' => 'Nama pemilik rekening maksimal 120 karakter.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $newBank = trim($data['bank_name']);
        $newNumber = trim($data['bank_account_number']);
        $newHolder = trim($data['bank_account_holder']);

        $hasChanged = $newBank !== trim((string) ($store->bank_name ?? ''))
            || $newNumber !== trim((string) ($store->bank_account_number ?? ''))
            || $newHolder !== trim((string) ($store->bank_account_holder ?? ''));

        $currentStatus = $store->bank_verification_status ?: 'unsubmitted';
        $needsVerification = $hasChanged || in_array($currentStatus, ['unsubmitted', 'rejected'], true);

        if ($needsVerification) {
            $store->update([
                'bank_name' => $newBank,
                'bank_account' => $newNumber,
                'bank_account_number' => $newNumber,
                'bank_account_holder' => $newHolder,
                'bank_verification_status' => 'pending',
                'bank_rejection_reason' => null,
                'bank_verified_at' => null,
            ]);

            // Kirim notifikasi dual-channel (in-app bell + email SMTP) ke semua Admin
            $admins = \App\Models\User::where('role', 'admin')->get();
            $adminUrl = route('admin.bank-verifications');
            $notifTitle = "Pengajuan Verifikasi Rekening: {$store->name}";
            $notifBody = "Toko {$store->name} mengajukan rekening {$newBank} ({$newNumber}) a.n. {$newHolder} untuk diverifikasi.";

            foreach ($admins as $admin) {
                try {
                    $admin->notify(new \App\Notifications\BankVerificationNotification(
                        $notifTitle,
                        $notifBody,
                        'pending',
                        $adminUrl
                    ));
                } catch (\Throwable) {
                    // Jangan gagalkan request jika notifikasi DB bermasalah
                }

                try {
                    if (! empty($admin->email)) {
                        \Illuminate\Support\Facades\Mail::to($admin->email)->send(
                            new \App\Mail\BankVerificationMail(
                                mailSubject: "[FoodieCampus] {$notifTitle}",
                                heading: 'Pengajuan Verifikasi Rekening Penjual',
                                messageBody: $notifBody,
                                reason: null,
                                ctaLabel: 'Tinjau Pengajuan Rekening',
                                ctaUrl: $adminUrl
                            )
                        );
                    }
                } catch (\Throwable) {
                    // Jangan gagalkan request jika SMTP tidak terjangkau
                }
            }

            $msg = 'Data rekening berhasil disimpan dan diajukan untuk verifikasi admin.';
        } else {
            $msg = 'Data rekening tidak mengalami perubahan.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'status' => $store->bank_verification_status,
                'bank_name' => $store->bank_name,
                'bank_account_number' => $store->bank_account_number,
                'bank_account_holder' => $store->bank_account_holder,
            ]);
        }

        return redirect()->route('seller.store')->with('toast', ['msg' => $msg, 'ok' => true]);
    }
}
