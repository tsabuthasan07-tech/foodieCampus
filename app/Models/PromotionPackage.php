<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionPackage extends Model
{
    use HasFactory;

    public const SLUG_ALL_IN_ONE = 'all_in_one';
    public const SLUG_HOMEPAGE_BANNER = 'homepage_banner';
    public const SLUG_TOP_SEARCH = 'top_search';
    public const SLUG_STORY_HIGHLIGHT = 'story_highlight';

    public static function allInOne(): ?self
    {
        return self::where('slug', self::SLUG_ALL_IN_ONE)->first();
    }

    protected $fillable = [
        'slug',
        'name',
        'description',
        'price',
        'daily_quota',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'daily_quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function usedSlotsForDate(?string $wibDate = null): int
    {
        $date = $wibDate ?: Carbon::now('Asia/Jakarta')->toDateString();

        return $this->promotions()
            ->whereDate('promo_date', $date)
            ->whereIn('status', Promotion::SLOT_HOLDING_STATUSES)
            ->count();
    }

    public function remainingSlotsForDate(?string $wibDate = null): int
    {
        return max(0, (int) $this->daily_quota - $this->usedSlotsForDate($wibDate));
    }
}
