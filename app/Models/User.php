<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'campus_email',
        'password',
        'nim',
        'angkatan',
        'fakultas',
        'prodi',
        'phone',
        'role',
        'email_verified_at',
        'is_verified',
        'seller_verification_status',
        'seller_rejection_note',
        'strike_count',
        'cod_allowed',
        'cod_locked_until',
        'cod_permanently_locked',
        'suspended_until',
        'is_permanently_suspended',
        'suspension_reason',
        'otp_code',
        'otp_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'strike_count' => 'integer',
            'cod_allowed' => 'boolean',
            'cod_locked_until' => 'datetime',
            'cod_permanently_locked' => 'boolean',
            'suspended_until' => 'datetime',
            'is_permanently_suspended' => 'boolean',
            'otp_expires_at' => 'datetime',
        ];
    }

    public function isSuspended(): bool
    {
        if ($this->is_permanently_suspended) {
            return true;
        }

        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    public function isCodLocked(): bool
    {
        if ($this->cod_permanently_locked || ! $this->cod_allowed) {
            return true;
        }

        return $this->cod_locked_until !== null && $this->cod_locked_until->isFuture();
    }

    public function codLockLabel(): ?string
    {
        if ($this->cod_permanently_locked || ! $this->cod_allowed) {
            return 'Fitur COD akun kamu terkunci permanen karena pelanggaran berulang';
        }
        if ($this->cod_locked_until && $this->cod_locked_until->isFuture()) {
            return 'Fitur COD akun kamu sedang terkunci hingga '.$this->cod_locked_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
        }

        return null;
    }

    public function suspensionLabel(): ?string
    {
        if ($this->is_permanently_suspended) {
            return 'Akun dibekukan permanen';
        }
        if ($this->suspended_until && $this->suspended_until->isFuture()) {
            return 'Akun dibekukan sementara hingga '.$this->suspended_until->timezone('Asia/Jakarta')->format('d M Y, H.i').' WIB';
        }

        return null;
    }

    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function orderMessages(): HasMany
    {
        return $this->hasMany(OrderMessage::class, 'sender_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'reporter_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function shortName(): string
    {
        return explode(' ', trim($this->name))[0] ?: $this->name;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1)) ?: 'U';
    }

    public function completedOrdersCount(): int
    {
        return $this->orders()->where('order_status', 3)->count();
    }

    public function isApprovedSeller(): bool
    {
        return $this->role === 'seller' && $this->seller_verification_status === 'approved';
    }

    /**
     * Cek apakah pengguna memiliki email kampus (.ac.id) yang terverifikasi:
     * - Email utama berakhiran .ac.id (terverifikasi), ATAU
     * - campus_email berakhiran .ac.id dan akun/status penjual sudah terverifikasi.
     */
    public function hasVerifiedCampusEmail(): bool
    {
        $pattern = '/@([a-z0-9-]+\.)*ac\.id$/i';

        if (preg_match($pattern, (string) $this->email) === 1 && $this->is_verified) {
            return true;
        }

        return $this->is_verified
            && ! empty($this->campus_email)
            && preg_match($pattern, (string) $this->campus_email) === 1;
    }
}
