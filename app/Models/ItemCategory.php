<?php

namespace App\Models;

use App\Enums\ItemCategoryType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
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
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'type' => ItemCategoryType::class,
            'min_quantity' => 'integer',
            'guidelines' => 'array',
            'allowed_conditions' => 'array',
            'requires_expiry' => 'boolean',
            'min_expiry_days' => 'integer',
            'requires_medicine_type' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class);
    }
}
