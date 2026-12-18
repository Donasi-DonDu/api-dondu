<?php

namespace App\Models;

use Akuechler\Geoly;
use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemDonation extends Model
{
    use Geoly, HasFactory, SoftDeletes;

    public const LATITUDE = 'pickup_latitude';

    public const LONGITUDE = 'pickup_longitude';

    protected $fillable = [
        'user_id',
        'item_category_id',
        'title',
        'description',
        'tags',
        'sku',
        'condition',
        'quantity',
        'unit',
        'availability_type',
        'status',
        'pickup_province',
        'pickup_city',
        'pickup_district',
        'pickup_latitude',
        'pickup_longitude',
        'pickup_radius_km',
        'meetup_preferences',
        'expired_at',
        'metadata',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'tags' => 'array',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'pickup_radius_km' => 'integer',
            'meetup_preferences' => 'array',
            'expired_at' => 'date',
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
            'availability_type' => ItemAvailabilityType::class,
            'condition' => ItemCondition::class,
            'status' => ItemDonationStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function itemCategory(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
