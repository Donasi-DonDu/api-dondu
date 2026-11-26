<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'poster_url',
        'purpose',
        'beneficiaries',
        'fund_usage_plan',
        'donation_type',
        'target_amount',
        'collected_amount',
        'start_date',
        'end_date',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'collected_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CampaignCategory::class, 'category_id');
    }

    public function campaignCategory(): BelongsTo
    {
        return $this->belongsTo(CampaignCategory::class, 'category_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CampaignQuestion::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function usageReports(): HasMany
    {
        return $this->hasMany(UsageReport::class);
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class);
    }

    public function moneyDonations(): HasMany
    {
        return $this->hasMany(MoneyDonation::class);
    }
}
