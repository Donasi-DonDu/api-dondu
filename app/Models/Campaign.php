<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'poster_url',
        'purpose',
        'beneficiaries',
        'fund_usage_plan',
        'donation_type',
        'target_amount',
        'collected_amount',
        'donor_count',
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
            'donor_count' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
            'donation_type' => DonationType::class,
            'status' => CampaignStatus::class,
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

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'campaign_locations')
            ->withTimestamps();
    }

    public function itemRequirements(): HasMany
    {
        return $this->hasMany(CampaignItemRequirement::class);
    }

    public function requirements(): HasMany
    {
        return $this->itemRequirements();
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CampaignComment::class);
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
