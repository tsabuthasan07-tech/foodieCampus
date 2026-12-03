<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Promotion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CacheHelper
{
    public const KEY_CATEGORY_FILTERS = 'fc_category_filters_v1';
    public const KEY_ADMIN_NAV_BADGES = 'fc_admin_nav_badges_v1';
    public const KEY_PROMO_HOLDS_LOCK = 'fc_promo_release_holds_lock_v1';

    /**
     * Daftar nama kategori aktif (di-cache 5 menit).
     *
     * @return array<int, string>
     */
    public static function categoryFilters(): array
    {
        return Cache::remember(self::KEY_CATEGORY_FILTERS, 300, function () {
            $names = Category::where('is_active', true)
                ->orderBy('id')
                ->pluck('name')
                ->all();

            return array_merge(['Semua'], $names);
        });
    }

    /**
     * Promosi aktif hari ini dalam bentuk array polos (aman untuk Laravel 13 cache serializer).
     */
    public static function activePromosToday(): Collection
    {
        $todayWib = Promotion::todayWib();
        $cacheKey = 'fc_active_promos_arr_v2_'.$todayWib;

        $rows = Cache::remember($cacheKey, 180, function () use ($todayWib): array {
            return Promotion::with(['product.store', 'product.images', 'package'])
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
                ->get()
                ->filter(fn (Promotion $pr) => $pr->product !== null)
                ->map(function (Promotion $pr): array {
                    $prod = $pr->product;
                    $basePrice = (int) ($prod->price ?? 0);
                    $gallery = $prod->gallery_images ?? [];
                    $tagline = trim((string) ($pr->tagline ?? ''));
                    if ($tagline === '' && ! empty($prod->description)) {
                        $tagline = \Illuminate\Support\Str::limit(trim(strip_tags((string) $prod->description)), 90);
                    }

                    $hasPromoPrice = $pr->hasValidPromoPrice($basePrice);
                    $strikePrice = $pr->displayOriginalPrice($basePrice);
                    $sellPrice = $pr->effectiveSellingPrice($basePrice);
                    $discountPct = $hasPromoPrice ? $pr->discountPercentage($basePrice) : 0;

                    return [
                        'id' => (int) $pr->id,
                        'product_id' => (int) $pr->product_id,
                        'package_slug' => (string) ($pr->package?->slug ?? ''),
                        'product_name' => (string) ($prod->name ?? ''),
                        'store_name' => (string) ($prod->store?->name ?? 'Toko Kampus'),
                        'image_url' => $gallery[0] ?? null,
                        'tagline' => $tagline,
                        'base_price' => $basePrice,
                        'has_promo_price' => $hasPromoPrice,
                        'strike_price' => $strikePrice,
                        'sell_price' => $sellPrice,
                        'discount_pct' => $discountPct,
                        'starburst_label' => ($hasPromoPrice && $discountPct > 0) ? "DISKON {$discountPct}%" : 'MENU PILIHAN',
                    ];
                })
                ->values()
                ->all();
        });

        return collect(is_array($rows) ? $rows : []);
    }

    /**
     * Jalankan releaseExpiredHolds() maksimal 1x per 60 detik agar tidak menulis ke DB di setiap page load.
     */
    public static function releaseExpiredPromoHoldsThrottled(): void
    {
        if (Cache::add(self::KEY_PROMO_HOLDS_LOCK, 1, 60)) {
            Promotion::releaseExpiredHolds();
        }
    }

    /**
     * Seluruh angka badge sidebar Admin dalam 1 query tunggal (di-cache 30 detik).
     *
     * @return array<string, int>
     */
    public static function adminNavBadges(): array
    {
        return Cache::remember(self::KEY_ADMIN_NAV_BADGES, 30, function () {
            try {
                $row = DB::selectOne("
                    SELECT
                        (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND seller_verification_status = 'pending') AS pending_sellers,
                        (SELECT COUNT(*) FROM stores WHERE bank_verification_status = 'pending') AS pending_banks,
                        (SELECT COUNT(*) FROM products WHERE moderation_status = 'pending') AS pending_products,
                        (SELECT COUNT(*) FROM promotions WHERE status = 'pending_approval') AS pending_promotions,
                        (SELECT COUNT(*) FROM disputes WHERE status = 'open') AS open_disputes,
                        (SELECT COUNT(*) FROM withdrawals WHERE status = 'pending') AS pending_withdrawals
                ");

                return [
                    'pending_sellers' => (int) ($row->pending_sellers ?? 0),
                    'pending_banks' => (int) ($row->pending_banks ?? 0),
                    'pending_products' => (int) ($row->pending_products ?? 0),
                    'pending_promotions' => (int) ($row->pending_promotions ?? 0),
                    'open_disputes' => (int) ($row->open_disputes ?? 0),
                    'pending_withdrawals' => (int) ($row->pending_withdrawals ?? 0),
                ];
            } catch (\Throwable) {
                return [
                    'pending_sellers' => 0,
                    'pending_banks' => 0,
                    'pending_products' => 0,
                    'pending_promotions' => 0,
                    'open_disputes' => 0,
                    'pending_withdrawals' => 0,
                ];
            }
        });
    }

    /**
     * Gabungkan 3 counter navbar Pembeli (keranjang, chat belum dibaca, notifikasi belum dibaca) jadi 1 query tunggal.
     *
     * @return array{cart_count: int, unread_chat: int, unread_notif: int}
     */
    public static function buyerNavCounters(int $userId): array
    {
        try {
            $row = DB::selectOne("
                SELECT
                    COALESCE((SELECT SUM(qty) FROM cart_items WHERE user_id = ?), 0) AS cart_count,
                    (SELECT COUNT(*) FROM messages m INNER JOIN conversations c ON c.id = m.conversation_id WHERE c.buyer_id = ? AND m.is_read = false AND m.sender_id <> ?) AS unread_chat,
                    (SELECT COUNT(*) FROM notifications WHERE notifiable_type = ? AND notifiable_id = ? AND read_at IS NULL) AS unread_notif
            ", [$userId, $userId, $userId, \App\Models\User::class, $userId]);

            return [
                'cart_count' => (int) ($row->cart_count ?? 0),
                'unread_chat' => (int) ($row->unread_chat ?? 0),
                'unread_notif' => (int) ($row->unread_notif ?? 0),
            ];
        } catch (\Throwable) {
            return ['cart_count' => 0, 'unread_chat' => 0, 'unread_notif' => 0];
        }
    }

    /**
     * Gabungkan counter sidebar Penjual (pesanan aktif & chat belum dibaca) jadi 1 query tunggal.
     *
     * @return array{active_orders: int, unread_chat: int}
     */
    public static function sellerNavCounters(int $userId): array
    {
        try {
            $row = DB::selectOne("
                SELECT
                    (SELECT COUNT(*) FROM orders o INNER JOIN stores s ON s.id = o.store_id WHERE s.user_id = ? AND o.order_status BETWEEN 0 AND 2) AS active_orders,
                    (SELECT COUNT(*) FROM messages m INNER JOIN conversations c ON c.id = m.conversation_id WHERE c.seller_id = ? AND m.is_read = false AND m.sender_id <> ?) AS unread_chat
            ", [$userId, $userId, $userId]);

            return [
                'active_orders' => (int) ($row->active_orders ?? 0),
                'unread_chat' => (int) ($row->unread_chat ?? 0),
            ];
        } catch (\Throwable) {
            return ['active_orders' => 0, 'unread_chat' => 0];
        }
    }

    public static function clearCategories(): void
    {
        Cache::forget(self::KEY_CATEGORY_FILTERS);
    }

    public static function clearPromotions(): void
    {
        $todayWib = Promotion::todayWib();
        Cache::forget('fc_active_promos_'.$todayWib);
        Cache::forget('fc_active_promos_arr_v2_'.$todayWib);
        Cache::forget(self::KEY_ADMIN_NAV_BADGES);
    }

    public static function clearAdminBadges(): void
    {
        Cache::forget(self::KEY_ADMIN_NAV_BADGES);
    }
}
