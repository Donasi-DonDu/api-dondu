<?php

namespace App\Models;

use App\Enums\ItemClaimStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemClaim extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'item_donation_id',
        'user_id',
        'location_id',
        'quantity_claimed',
        'claim_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_claimed' => 'integer',
            'claim_date' => 'datetime',
            'status' => ItemClaimStatus::class,
        ];
    }

    public function itemDonation(): BelongsTo
    {
        return $this->belongsTo(ItemDonation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
