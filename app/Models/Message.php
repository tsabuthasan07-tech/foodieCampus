<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    public const TYPE_TEXT = 'text';
    public const TYPE_MEETUP_PROPOSAL = 'meetup_proposal';
    public const TYPE_ORDER_CONTEXT = 'order_context';
    public const TYPE_PRODUCT_INQUIRY = 'product_inquiry';

    protected $fillable = [
        'conversation_id',
        'order_id',
        'sender_id',
        'type',
        'body',
        'metadata',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_read' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }
}
