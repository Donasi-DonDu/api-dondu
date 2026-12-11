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
        'slug',
        'description',
        'examples',
        'type',
        'unit',
        'default_unit',
        'min_quantity',
        'guidelines',
        'allowed_conditions',
        'requires_expiry',
        'min_expiry_days',
        'requires_medicine_type',
        'icon',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemCategoryType::class,
            'min_quantity' => 'integer',
            'guidelines' => 'array',
            'allowed_conditions' => 'array',
            'requires_expiry' => 'boolean',
            'min_expiry_days' => 'integer',
            'requires_medicine_type' => 'boolean',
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
