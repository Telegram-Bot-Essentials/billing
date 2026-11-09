<?php

namespace TelegramBotEssentials\Billing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use TelegramBotEssentials\Billing\Database\Factories\OfferFactory;
use TelegramBotEssentials\Essence\Models\Bot;

/**
 * @property int $id
 * @property int $bot_id
 * @property string $code
 * @property string $type
 * @property string $amount
 * @property string|null $max_discount
 * @property string|null $min_price
 * @property string|null $max_price
 * @property int|null $usage_limit
 * @property int|null $usage_limit_per_user
 * @property Carbon|null $expires_at
 * @property bool $is_enabled
 * @property int|null $redemptions_count
 */
class Offer extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'amount' => 'string',
        'max_discount' => 'string',
        'min_price' => 'string',
        'max_price' => 'string',
        'is_enabled' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = mb_strtoupper(trim($value));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public static function newFactory(): OfferFactory
    {
        return OfferFactory::new();
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    /** @return HasMany<OfferRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(OfferRedemption::class);
    }
}
