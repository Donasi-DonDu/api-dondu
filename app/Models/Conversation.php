<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id', 'item_donation_id', 'donor_id', 'fundraiser_id', 'donor_favorite_at',
        'fundraiser_favorite_at', 'donor_archived_at', 'fundraiser_archived_at', 'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'donor_favorite_at' => 'datetime',
            'fundraiser_favorite_at' => 'datetime',
            'donor_archived_at' => 'datetime',
            'fundraiser_archived_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function itemDonation(): BelongsTo
    {
        return $this->belongsTo(ItemDonation::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function fundraiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fundraiser_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('created_at');
    }
}
