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
        'promo_price',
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

    public function hasValidPromoPrice(?int $normalPrice = null): bool
    {
        $minPrice = (int) config('foodiecampus.min_product_price', 5000);
        $promoPrice = $this->promo_price !== null ? (int) $this->promo_price : null;
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);

        return $promoPrice !== null
            && $promoPrice >= $minPrice
            && $basePrice > 0
            && $promoPrice < $basePrice;
    }

    public function discountPercentage(?int $normalPrice = null): int
    {
        $basePrice = $normalPrice ?? (int) ($this->product?->price ?? 0);
        if (! $this->hasValidPromoPrice($basePrice)) {
            return 0;
        }

        return max(1, min(99, (int) round((($basePrice - (int) $this->promo_price) / $basePrice) * 100)));
    }
}
