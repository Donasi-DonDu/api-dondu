<?php

namespace App\Models;

use App\Enums\ItemCategoryType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'unit',
        'icon',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemCategoryType::class,
        ];
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class);
    }

    public function campaignItemRequirements(): HasMany
    {
        return $this->hasMany(CampaignItemRequirement::class);
    }
}
