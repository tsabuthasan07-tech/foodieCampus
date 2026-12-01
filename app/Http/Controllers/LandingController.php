<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\Store;
use App\Models\User;
use App\Support\ViewPresenter;

class LandingController extends Controller
{
    public function index()
    {
        Promotion::releaseExpiredHolds();
        $todayWib = Promotion::todayWib();

        // Kasus A: Cek apakah ada produk promosi aktif & disetujui hari ini (toko tidak sedang dibekukan)
        $activePromos = Promotion::with(['product.store', 'product.category', 'product.images', 'product.activePromotions'])
            ->where('status', Promotion::STATUS_APPROVED)
            ->whereDate('promo_date', $todayWib)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('product', fn ($q) => $q
                ->where('moderation_status', 'approved')
                ->where('is_active', true)
                ->whereHas('store', fn ($s) => $s->notSuspended()))
            ->latest('approved_at')
            ->get();

        $hasActivePromotions = $activePromos->isNotEmpty();

        if ($hasActivePromotions) {
            $products = $activePromos
                ->map(fn (Promotion $pr) => $pr->product)
                ->filter()
                ->unique('id')
                ->values()
                ->map(function (Product $p) {
                    $item = ViewPresenter::product($p);
                    $item['is_promoted'] = true;

                    return $item;
                })
                ->all();
        } else {
            // Kasus B (Fallback): Tampilkan 2–4 menu Pre-Order aktif terpopuler (dengan top-up menu aktif bila PO < 4)
            $poPopular = Product::with(['store', 'category', 'images', 'activePromotions'])
                ->withCount('optionGroups')
                ->withSum(['orderItems as sold_qty_sum' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where(fn ($w) => $w->where('order_status', 3)->orWhereIn('payment_status', ['paid', 'released', 'settlement'])))], 'qty')
                ->where('moderation_status', 'approved')
                ->where('is_active', true)
                ->where('is_preorder', true)
                ->where('quota', '>', 0)
                ->whereHas('store', fn ($s) => $s->notSuspended())
                ->orderByDesc('sold_count')
                ->latest()
                ->take(4)
                ->get();

            if ($poPopular->count() < 2) {
                $existingIds = $poPopular->pluck('id')->all();
                $extra = Product::with(['store', 'category', 'images'])
                    ->withCount('optionGroups')
                    ->where('moderation_status', 'approved')
                    ->where('is_active', true)
                    ->whereNotIn('id', $existingIds)
                    ->whereHas('store', fn ($s) => $s->notSuspended())
                    ->orderByDesc('sold_count')
                    ->latest()
                    ->take(4 - $poPopular->count())
                    ->get();
                $poPopular = $poPopular->concat($extra);
            }

            $products = $poPopular
                ->map(fn (Product $p) => ViewPresenter::product($p))
                ->all();
        }

        return view('landing', [
            'products' => $products,
            'hasActivePromotions' => $hasActivePromotions,
            'totalUsers' => User::count(),
            'activeSellers' => Store::notSuspended()->count(),
            'totalProducts' => Product::where('moderation_status', 'approved')
                ->where('is_active', true)
                ->whereHas('store', fn ($s) => $s->notSuspended())
                ->count(),
        ]);
    }
}
