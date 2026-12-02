<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const SERVICE_FEE = 500;
    public const SELLER_COMMISSION_RATE = 0.05;
    public const COD_MAX_AMOUNT = 50000;
    public const COD_MAX_ACTIVE_ORDERS = 2;
    public const COD_FEE_DEBT_CAP = 10000;

    public static function buyerServiceFee(): int
    {
        return (int) config('foodiecampus.buyer_service_fee', self::SERVICE_FEE);
    }

    public static function sellerCommissionRate(): float
    {
        return (float) config('foodiecampus.seller_commission_rate', self::SELLER_COMMISSION_RATE);
    }

    public static function codDebtCap(): int
    {
        return (int) config('foodiecampus.cod_debt_cap', self::COD_FEE_DEBT_CAP);
    }

    public static function sellerCommissionFor(int $subtotal): int
    {
        return (int) round(max(0, $subtotal) * self::sellerCommissionRate());
    }

    public static function sellerNetFor(int $subtotal): int
    {
        return max(0, $subtotal - self::sellerCommissionFor($subtotal));
    }

    protected $fillable = [
        'order_code',
        'buyer_id',
        'store_id',
        'pickup_label',
        'pickup_time',
        'payment_method',
        'payment_scheme',
        'subtotal',
        'service_fee',
        'cod_fee_amount',
        'cod_fee_deducted_from_balance',
        'cod_fee_settled',
        'total_amount',
        'dp_amount',
        'remaining_cash',
        'payment_status',
        'order_status',
        'is_disputed',
        'previous_status',
        'previous_payment_status',
        'confirm_deadline',
        'handover_photo_url',
        'handover_submitted_at',
        'completed_at',
        'buyer_note',
        'snap_token',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'service_fee' => 'integer',
            'cod_fee_amount' => 'integer',
            'cod_fee_deducted_from_balance' => 'integer',
            'cod_fee_settled' => 'boolean',
            'total_amount' => 'integer',
            'dp_amount' => 'integer',
            'remaining_cash' => 'integer',
            'order_status' => 'integer',
            'is_disputed' => 'boolean',
            'previous_status' => 'integer',
            'confirm_deadline' => 'datetime',
            'handover_submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('created_at');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class)->latest('created_at');
    }

    public function latestDispute(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Dispute::class)->latestOfMany();
    }

    public function openDispute(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Dispute::class)->where('status', Dispute::STATUS_OPEN);
    }

    public function conversation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Conversation::class, 'active_order_id');
    }

    public function isPureCod(): bool
    {
        return $this->payment_scheme === 'cod_pure' || $this->payment_method === 'cod';
    }

    public function isAwaitingBuyerHandoverConfirm(): bool
    {
        return (int) $this->order_status === 2 && $this->handover_submitted_at !== null;
    }

    /**
     * Pesanan masuk ke Saldo Tersedia penjual hanya jika selesai, tidak sedang disengketakan, dan bukan refunded.
     */
    public function isWithdrawableForSeller(): bool
    {
        if ((int) $this->order_status < 3) {
            return false;
        }

        if ($this->is_disputed || $this->payment_status === 'refunded') {
            return false;
        }

        if ($this->relationLoaded('disputes')) {
            return ! $this->disputes->contains('status', Dispute::STATUS_OPEN);
        }

        return ! $this->disputes()->where('status', Dispute::STATUS_OPEN)->exists();
    }

    /**
     * Nominal dana escrow yang sedang ditahan (pesanan aktif berbayar atau dibekukan karena sengketa).
     */
    public function heldEscrowAmount(): int
    {
        if ($this->payment_status === 'refunded' || (int) $this->order_status < 0) {
            return 0;
        }

        if ($this->is_disputed) {
            if ($this->payment_status === 'dp_paid') {
                return (int) $this->dp_amount;
            }
            if (in_array($this->payment_status, ['paid_held', 'released'], true)) {
                return (int) $this->total_amount;
            }

            return 0;
        }

        if ((int) $this->order_status >= 0 && (int) $this->order_status < 3 && in_array($this->payment_status, ['paid_held', 'dp_paid'], true)) {
            return $this->payment_status === 'dp_paid' ? (int) $this->dp_amount : (int) $this->total_amount;
        }

        return 0;
    }

    /**
     * Cek apakah pesanan masih memenuhi syarat untuk dilaporkan (2 arah: pembeli/penjual).
     */
    public function canOpenDispute(): bool
    {
        if ((int) $this->order_status < 0) {
            return false;
        }

        $hasOpenDispute = $this->is_disputed || ($this->relationLoaded('disputes')
            ? $this->disputes->contains('status', Dispute::STATUS_OPEN)
            : $this->disputes()->where('status', Dispute::STATUS_OPEN)->exists());

        if ($hasOpenDispute) {
            return false;
        }

        $isPaid = in_array($this->payment_status, ['dp_paid', 'paid_held', 'released'], true)
            || ($this->payment_scheme === 'cod_pure' && (int) $this->order_status >= 1);

        if (! $isPaid) {
            return false;
        }

        if ((int) $this->order_status < 3) {
            return true;
        }

        return $this->completed_at !== null
            && now()->lessThanOrEqualTo($this->completed_at->copy()->addHours(24));
    }
}
