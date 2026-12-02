<?php

namespace App\Models;

use App\Services\CloudinaryService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Dispute extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED_SELLER = 'resolved_seller';
    public const STATUS_RESOLVED_BUYER = 'resolved_buyer';
    public const STATUS_DISMISSED = 'dismissed';

    public const ACTION_RELEASE_SELLER = 'release_to_seller';
    public const ACTION_REFUND_BUYER = 'refund_to_buyer';
    public const ACTION_DISMISSED = 'dismissed';

    public const BUYER_CATEGORIES = [
        'Penjual tidak hadir di titik temu',
        'Makanan tidak sesuai pesanan',
        'Makanan rusak / kualitas bermasalah',
        'Penjual tidak merespons',
        'Lainnya',
    ];

    public const SELLER_CATEGORIES = [
        'Pembeli tidak hadir di titik temu',
        'Pembeli tidak merespons',
        'Kendala serah terima / pembatalan sepihak',
        'Lainnya',
    ];

    protected $fillable = [
        'ticket_code',
        'order_id',
        'reporter_id',
        'reporter_role',
        'reported_user_id',
        'category',
        'description',
        'reason',
        'evidence_photo_url',
        'status',
        'resolution_action',
        'strike_applied',
        'strike_target_user_id',
        'admin_notes',
        'admin_note',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'strike_applied' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id')->withTrashed();
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id')->withTrashed();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by')->withTrashed();
    }

    public function strikeTarget(): BelongsTo
    {
        return $this->belongsTo(User::class, 'strike_target_user_id')->withTrashed();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DisputeLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function getEvidenceUrlAttribute(): ?string
    {
        return CloudinaryService::resolveUrl($this->evidence_photo_url);
    }

    public function statusMeta(): array
    {
        return match ($this->status) {
            self::STATUS_RESOLVED_SELLER, 'released_seller' => [
                'label' => 'Dana Dicairkan ke Penjual',
                'tone' => 'green',
            ],
            self::STATUS_RESOLVED_BUYER, 'refunded_buyer' => [
                'label' => 'Dana Dikembalikan ke Pembeli',
                'tone' => 'blue',
            ],
            self::STATUS_DISMISSED => [
                'label' => 'Laporan Ditolak',
                'tone' => 'gray',
            ],
            default => [
                'label' => 'Dalam Tinjauan Admin',
                'tone' => 'amber',
            ],
        };
    }

    public static function categoriesForRole(string $role): array
    {
        return $role === 'seller' ? self::SELLER_CATEGORIES : self::BUYER_CATEGORIES;
    }

    public static function generateTicketCode(): string
    {
        $date = now('Asia/Jakarta')->format('Ymd');

        do {
            $suffix = strtoupper(Str::random(4));
            $code = "DSP-{$date}-{$suffix}";
        } while (self::where('ticket_code', $code)->exists());

        return $code;
    }
}
