<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'price',
        'discount_price',
        'description',
        'image_url',
        'emoji',
        'grad',
        'quota',
        'total_quota',
        'po_deadline',
        'default_pickup',
        'rating',
        'sold_count',
        'moderation_status',
        'moderated_at',
        'moderation_note',
        'is_active',
        'is_preorder',
        'is_ready_available',
        'ready_stock_mode',
        'ready_stock_qty',
        'ready_low_stock_message',
        'po_low_stock_threshold',
        'po_low_stock_message',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_price' => 'integer',
            'quota' => 'integer',
            'total_quota' => 'integer',
            'rating' => 'float',
            'sold_count' => 'integer',
            'is_active' => 'boolean',
            'is_preorder' => 'boolean',
            'is_ready_available' => 'boolean',
            'ready_stock_qty' => 'integer',
            'po_low_stock_threshold' => 'integer',
            'moderated_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('options');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function activePromotions(): HasMany
    {
        $todayWib = Promotion::todayWib();

        return $this->hasMany(Promotion::class)
            ->where('status', Promotion::STATUS_APPROVED)
            ->where('payment_status', 'paid')
            ->whereDate('promo_date', $todayWib)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest('approved_at');
    }

    /** @var Promotion|false|null */
    protected Promotion|false|null $resolvedActivePromotion = false;

    public function getActivePromotionAttribute(): ?Promotion
    {
        if ($this->resolvedActivePromotion !== false) {
            return $this->resolvedActivePromotion;
        }

        if ($this->relationLoaded('activePromotions')) {
            $this->resolvedActivePromotion = $this->activePromotions->first();

            return $this->resolvedActivePromotion;
        }

        $todayWib = Promotion::todayWib();
        if ($this->relationLoaded('promotions')) {
            $now = now();
            $this->resolvedActivePromotion = $this->promotions
                ->filter(function (Promotion $pr) use ($todayWib, $now) {
                    return $pr->status === Promotion::STATUS_APPROVED
                        && $pr->payment_status === 'paid'
                        && $pr->promo_date?->toDateString() === $todayWib
                        && ($pr->expires_at === null || $pr->expires_at->gt($now));
                })
                ->sortByDesc('approved_at')
                ->first();

            return $this->resolvedActivePromotion;
        }

        $this->resolvedActivePromotion = $this->activePromotions()->first();

        return $this->resolvedActivePromotion;
    }

    public function getHasActivePromoPriceAttribute(): bool
    {
        $promo = $this->active_promotion;
        if ($promo && $promo->hasValidPromoPrice((int) $this->price)) {
            return true;
        }

        return $this->has_discount_price;
    }

    public function getHasDiscountPriceAttribute(): bool
    {
        return $this->discount_price !== null
            && (int) $this->discount_price > 0
            && (int) $this->discount_price < (int) $this->price;
    }

    public function getEffectivePriceAttribute(): int
    {
        $promo = $this->active_promotion;
        if ($promo && $promo->hasValidPromoPrice((int) $this->price)) {
            return $promo->effectiveSellingPrice((int) $this->price);
        }

        if ($this->has_discount_price) {
            return (int) $this->discount_price;
        }

        return (int) $this->price;
    }

    public function getDisplayOriginalPriceAttribute(): int
    {
        $promo = $this->active_promotion;
        if ($promo && $promo->hasValidPromoPrice((int) $this->price)) {
            return $promo->displayOriginalPrice((int) $this->price);
        }

        return (int) $this->price;
    }

    public function getDiscountPercentageAttribute(): int
    {
        if (! $this->has_active_promo_price) {
            return 0;
        }

        $strike = $this->display_original_price;
        $sell = $this->effective_price;
        if ($strike <= 0 || $sell >= $strike) {
            return 0;
        }

        return max(1, min(99, (int) round((($strike - $sell) / $strike) * 100)));
    }

    public function getGalleryImagesAttribute(): array
    {
        $imgs = $this->relationLoaded('images') ? $this->images : $this->images()->get();

        if ($imgs->isNotEmpty()) {
            return $imgs->map(fn (ProductImage $img) => $img->url)->values()->all();
        }

        if (! empty($this->image_url)) {
            $url = \App\Services\CloudinaryService::resolveUrl($this->image_url);

            return $url ? [$url] : [];
        }

        return [];
    }
}
