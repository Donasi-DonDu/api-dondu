<?php

namespace App\Models;

use Database\Factories\CampaignItemRequirementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignItemRequirement extends Model
{
    /** @use HasFactory<CampaignItemRequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'item_category_id',
        'item_name',
        'specification',
        'accepted_conditions',
        'unit',
        'target_quantity',
        'collected_quantity',
    ];

    protected function casts(): array
    {
        return [
            'accepted_conditions' => 'array',
            'target_quantity' => 'integer',
            'collected_quantity' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function itemCategory(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class);
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class, 'requirement_id');
    }
}
