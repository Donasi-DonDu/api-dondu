<?php

namespace App\Models;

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
        'campaign_id',
        'item_category_id',
        'requirement_id',
        'item_name',
        'total_quantity',
        'unit',
        'specifications',
        'condition',
        'rejected_condition',
        'expired_at',
        'description',
        'status',
        'donation_code',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'total_quantity' => 'integer',
            'metadata' => 'array',
            'expired_at' => 'datetime',
            'status' => ItemDonationStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function itemCategory(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(CampaignItemRequirement::class, 'requirement_id');
    }

    public function donationLocations(): HasMany
    {
        return $this->hasMany(ItemDonationLocation::class);
    }

    public function allocations(): HasMany
    {
        return $this->donationLocations();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    public function itemClaims(): HasMany
    {
        return $this->hasMany(ItemClaim::class);
    }
}
