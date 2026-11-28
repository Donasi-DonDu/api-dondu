<?php

namespace App\Models;

use App\Enums\ItemDonationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemDonationLocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'item_donation_id',
        'location_id',
        'allocated_quantity',
        'dropoff_schedule',
        'status',
        'received_at',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'allocated_quantity' => 'integer',
            'dropoff_schedule' => 'datetime',
            'received_at' => 'datetime',
            'status' => ItemDonationStatus::class,
        ];
    }

    public function itemDonation(): BelongsTo
    {
        return $this->belongsTo(ItemDonation::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
