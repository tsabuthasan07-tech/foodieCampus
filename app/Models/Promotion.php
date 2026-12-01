<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    use HasFactory;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    public const SLOT_HOLDING_STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
    ];

    public const MAX_PER_SELLER_PER_DAY = 2;
    public const UNPAID_HOLD_MINUTES = 15;

    protected $fillable = [
        'store_id',
        'product_id',
        'promotion_package_id',
        'promo_date',
        'price_paid',
        'discount_type',
        'promo_price',
        'markup_percentage',
        'display_original_price',
        'tagline',
        'payment_status',
        'midtrans_order_id',
        'snap_token',
        'status',
        'rejection_reason',
        'approved_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'promo_date' => 'date',
            'price_paid' => 'integer',
            'promo_price' => 'integer',
            'markup_percentage' => 'integer',
            'display_original_price' => 'integer',
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Lepas otomatis semua slot pending_payment yang lebih dari 15 menit
     * serta tandai promosi approved yang melewati expires_at menjadi expired.
     */
    public static function releaseExpiredHolds(): void
    {
        try {
            self::where('status', self::STATUS_PENDING_PAYMENT)
                ->where('created_at', '<', now()->subMinutes(self::UNPAID_HOLD_MINUTES))
                ->update(['status' => self::STATUS_EXPIRED]);

            self::where('status', self::STATUS_APPROVED)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', now())
                ->update(['status' => self::STATUS_EXPIRED]);
        } catch (\Throwable) {
            // Abaikan bila tabel belum dimigrasi
        }
    }

    public static function todayWib(): string
    {
        return Carbon::now('Asia/Jakarta')->toDateString();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PromotionPackage::class, 'promotion_package_id');
    }

    public function resolvedDiscountType(): string
    {
        if (in_array($this->discount_type, ['none', 'real_discount', 'markup_discount'], true)) {
            return (string) $this->discount_type;
        }

        return $this->promo_price !== null ? 'real_discount' : 'none';
    }

    public function hasValidPromoPrice(?int $normalPrice = null): bool
    {
        $minPrice = (int) config('foodiecampus.min_product_price', 5000);
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);
        $type = $this->resolvedDiscountType();

        if ($type === 'real_discount') {
            $promoPrice = $this->promo_price !== null ? (int) $this->promo_price : null;

            return $promoPrice !== null
                && $promoPrice >= $minPrice
                && $basePrice > 0
                && $promoPrice < $basePrice;
        }

        if ($type === 'markup_discount') {
            $pct = (int) ($this->markup_percentage ?? 0);
            $strikePrice = $this->display_original_price !== null
                ? (int) $this->display_original_price
                : ($basePrice > 0 && $pct >= 1 ? (int) round($basePrice * (1 + ($pct / 100))) : 0);

            return $pct >= 1 && $basePrice > 0 && $strikePrice > $basePrice;
        }

        return false;
    }

    public function effectiveSellingPrice(?int $normalPrice = null): int
    {
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);
        if ($this->resolvedDiscountType() === 'real_discount' && $this->hasValidPromoPrice($basePrice)) {
            return (int) $this->promo_price;
        }

        return $basePrice;
    }

    public function displayOriginalPrice(?int $normalPrice = null): int
    {
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);
        if ($this->resolvedDiscountType() === 'markup_discount' && $this->hasValidPromoPrice($basePrice)) {
            $pct = (int) ($this->markup_percentage ?? 0);

            return $this->display_original_price !== null
                ? (int) $this->display_original_price
                : (int) round($basePrice * (1 + ($pct / 100)));
        }

        return $basePrice;
    }

    public function discountPercentage(?int $normalPrice = null): int
    {
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);
        if (! $this->hasValidPromoPrice($basePrice)) {
            return 0;
        }

        $strike = $this->displayOriginalPrice($basePrice);
        $sell = $this->effectiveSellingPrice($basePrice);
        if ($strike <= 0 || $sell >= $strike) {
            return 0;
        }

        return max(1, min(99, (int) round((($strike - $sell) / $strike) * 100)));
    }
}
