<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    public const DAYS = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    public const BANKS = [
        'BCA',
        'BRI',
        'BNI',
        'Mandiri',
        'BSI',
        'SeaBank',
        'Bank Jago',
    ];

    public const EWALLETS = [
        'DANA',
        'GoPay',
        'OVO',
        'ShopeePay',
    ];

    public static function allPayoutProviders(): array
    {
        return array_merge(self::BANKS, self::EWALLETS);
    }

    public static function isEwallet(?string $provider): bool
    {
        return in_array((string) $provider, self::EWALLETS, true);
    }

    /**
     * Aturan nomor rekening / HP e-wallet tunggal (dipakai bersama backend & frontend).
     */
    public static function payoutRules(): array
    {
        return [
            'BCA' => ['type' => 'bank', 'exact' => 10, 'min' => 10, 'max' => 10, 'prefix' => null, 'placeholder' => 'Contoh: 1234567890'],
            'BRI' => ['type' => 'bank', 'exact' => 15, 'min' => 15, 'max' => 15, 'prefix' => null, 'placeholder' => 'Contoh: 012345678901234'],
            'BNI' => ['type' => 'bank', 'exact' => 10, 'min' => 10, 'max' => 10, 'prefix' => null, 'placeholder' => 'Contoh: 0123456789'],
            'Mandiri' => ['type' => 'bank', 'exact' => 13, 'min' => 13, 'max' => 13, 'prefix' => null, 'placeholder' => 'Contoh: 1234567890123'],
            'BSI' => ['type' => 'bank', 'exact' => 10, 'min' => 10, 'max' => 10, 'prefix' => null, 'placeholder' => 'Contoh: 7012345678'],
            'SeaBank' => ['type' => 'bank', 'exact' => 12, 'min' => 12, 'max' => 12, 'prefix' => null, 'placeholder' => 'Contoh: 901234567890'],
            'Bank Jago' => ['type' => 'bank', 'exact' => 12, 'min' => 12, 'max' => 12, 'prefix' => null, 'placeholder' => 'Contoh: 101234567890'],
            'DANA' => ['type' => 'ewallet', 'exact' => null, 'min' => 10, 'max' => 14, 'prefix' => '08', 'placeholder' => 'Contoh: 081234567890'],
            'GoPay' => ['type' => 'ewallet', 'exact' => null, 'min' => 10, 'max' => 14, 'prefix' => '08', 'placeholder' => 'Contoh: 081234567890'],
            'OVO' => ['type' => 'ewallet', 'exact' => null, 'min' => 10, 'max' => 14, 'prefix' => '08', 'placeholder' => 'Contoh: 081234567890'],
            'ShopeePay' => ['type' => 'ewallet', 'exact' => null, 'min' => 10, 'max' => 14, 'prefix' => '08', 'placeholder' => 'Contoh: 081234567890'],
        ];
    }

    public static function sanitizePayoutNumber(?string $provider, ?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if (self::isEwallet($provider) && str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    protected $fillable = [
        'user_id',
        'name',
        'logo',
        'phone',
        'description',
        'operating_hours',
        'active_hours',
        'schedule_note',
        'campus_area',
        'bank_name',
        'bank_account',
        'bank_account_number',
        'bank_account_holder',
        'bank_verification_status',
        'bank_rejection_reason',
        'bank_verified_at',
        'rating',
        'total_sold',
        'is_open',
        'cod_enabled',
        'cod_fee_debt',
        'strike_count',
        'suspended_until',
        'is_permanently_suspended',
        'suspension_reason',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'float',
            'total_sold' => 'integer',
            'is_open' => 'boolean',
            'cod_enabled' => 'boolean',
            'cod_fee_debt' => 'integer',
            'strike_count' => 'integer',
            'suspended_until' => 'datetime',
            'is_permanently_suspended' => 'boolean',
            'active_hours' => 'array',
            'bank_verified_at' => 'datetime',
        ];
    }

    public function isSuspended(): bool
    {
        if ($this->is_permanently_suspended) {
            return true;
        }

        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    public function isCodAvailable(): bool
    {
        return (bool) ($this->cod_enabled ?? true)
            && (int) ($this->cod_fee_debt ?? 0) < Order::COD_FEE_DEBT_CAP
            && ! $this->isSuspended();
    }

    public function suspensionLabel(): ?string
    {
        if ($this->is_permanently_suspended) {
            return 'Dinonaktifkan Permanen';
        }
        if ($this->suspended_until && $this->suspended_until->isFuture()) {
            return 'Dijeda s/d '.$this->suspended_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
        }

        return null;
    }

    public function scopeNotSuspended($query)
    {
        return $query->where('is_permanently_suspended', false)
            ->where(function ($q) {
                $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now());
            });
    }

    public function getActiveStatusAttribute(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $todayIdx = $now->dayOfWeekIso - 1; // 0 = Senin .. 6 = Minggu
        $todayName = self::DAYS[$todayIdx] ?? 'Senin';
        $nowTime = $now->format('H:i');

        $raw = is_array($this->active_hours) ? $this->active_hours : [];
        $schedule = [];
        $hasSchedule = false;

        foreach (self::DAYS as $day) {
            $daySlots = [];
            if (! empty($raw[$day]) && is_array($raw[$day])) {
                foreach ($raw[$day] as $slot) {
                    $start = is_array($slot) ? trim((string) ($slot['start'] ?? '')) : '';
                    $end = is_array($slot) ? trim((string) ($slot['end'] ?? '')) : '';
                    if ($start !== '' && $end !== '' && strcmp($end, $start) > 0) {
                        $daySlots[] = [
                            'start' => $start,
                            'end' => $end,
                            'label' => str_replace(':', '.', $start).' – '.str_replace(':', '.', $end),
                        ];
                    }
                }
                usort($daySlots, fn ($a, $b) => strcmp($a['start'], $b['start']));
            }

            if ($daySlots) {
                $hasSchedule = true;
            }
            $schedule[$day] = $daySlots;
        }

        $todaySlots = $schedule[$todayName] ?? [];
        $isActiveNow = false;
        $currentSlot = null;
        $activeUntil = null;
        $nextSlotLabel = null;

        foreach ($todaySlots as $slot) {
            if (strcmp($nowTime, $slot['start']) >= 0 && strcmp($nowTime, $slot['end']) <= 0) {
                $isActiveNow = true;
                $currentSlot = $slot['label'];
                $activeUntil = str_replace(':', '.', $slot['end']);
                break;
            }
        }

        if (! $isActiveNow && $hasSchedule) {
            // Cari slot berikutnya pada hari ini
            foreach ($todaySlots as $slot) {
                if (strcmp($slot['start'], $nowTime) > 0) {
                    $nextSlotLabel = 'Hari ini, '.$slot['label'];
                    break;
                }
            }

            // Jika sudah tidak ada slot tersisa hari ini, cari hari berikutnya
            if (! $nextSlotLabel) {
                for ($offset = 1; $offset <= 7; $offset++) {
                    $nextDay = self::DAYS[($todayIdx + $offset) % 7];
                    if (! empty($schedule[$nextDay])) {
                        $firstSlot = $schedule[$nextDay][0];
                        $dayPrefix = $offset === 1 ? "Besok ({$nextDay})" : $nextDay;
                        $nextSlotLabel = "{$dayPrefix}, {$firstSlot['label']}";
                        break;
                    }
                }
            }
        }

        return [
            'has_schedule' => $hasSchedule,
            'is_active_now' => $isActiveNow,
            'current_slot' => $currentSlot,
            'active_until' => $activeUntil,
            'next_slot_label' => $nextSlotLabel,
            'today_name' => $todayName,
            'today_slots' => $todaySlots,
            'schedule' => $schedule,
            'schedule_note' => $this->schedule_note ? trim((string) $this->schedule_note) : null,
        ];
    }

    /**
     * Cek apakah toko saat ini berada di luar jam aktif yang dijadwalkan (WIB).
     * Jika penjual belum mengatur jadwal (has_schedule = false), toko dianggap fleksibel.
     */
    public function isOutsideActiveHours(): bool
    {
        $status = $this->active_status;

        return (bool) ($status['has_schedule'] ?? false) && ! (bool) ($status['is_active_now'] ?? false);
    }

    /**
     * Label jadwal buka berikutnya untuk ditampilkan pada pesan penolakan & status toko.
     */
    public function nextOpenScheduleLabel(): string
    {
        $status = $this->active_status;
        $next = trim((string) ($status['next_slot_label'] ?? ''));

        return $next !== '' ? $next : 'jam aktif berikutnya';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function pickupPoints(): HasMany
    {
        return $this->hasMany(PickupPoint::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }
}
