<?php

namespace App\Models;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemDonation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'item_category_id',
        'title',
        'description',
        'condition',
        'quantity',
        'unit',
        'status',
        'pickup_province',
        'pickup_city',
        'pickup_district',
        'pickup_latitude',
        'pickup_longitude',
        'pickup_radius_km',
        'expired_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'pickup_radius_km' => 'integer',
            'expired_at' => 'date',
            'metadata' => 'array',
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
}
