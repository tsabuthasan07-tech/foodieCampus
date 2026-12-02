<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StrikeAuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const ACTION_STRIKE_ISSUED = 'strike_issued';
    public const ACTION_COD_UNLOCKED = 'cod_unlocked';
    public const ACTION_UNSUSPENDED = 'unsuspended';
    public const ACTION_STRIKE_RESET = 'strike_reset';

    protected $fillable = [
        'target_type',
        'target_user_id',
        'store_id',
        'dispute_id',
        'action',
        'strike_level',
        'duration_days',
        'reason',
        'admin_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'strike_level' => 'integer',
            'duration_days' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id')->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id')->withTrashed();
    }
}
