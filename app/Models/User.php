<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $attributes = [
        'role' => 'user',
        'account_status' => AccountStatus::ACTIVE,
        'fundraiser_status' => FundraiserStatus::NONE,
    ];

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'google_id',
        'password',
        'phone',
        'role',
        'fundraiser_status',
        'account_status',
        'address',
        'avatar',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'account_status' => AccountStatus::class,
            'fundraiser_status' => FundraiserStatus::class,
            'notification_preferences' => 'array',
        ];
    }

    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::ACTIVE;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isFundraiser(): bool
    {
        return $this->fundraiser_status === FundraiserStatus::APPROVED;
    }

    public function fundraiserApplications(): HasMany
    {
        return $this->hasMany(FundraiserApplication::class);
    }

    public function approvedFundraiserApplication(): HasOne
    {
        return $this->hasOne(FundraiserApplication::class)
            ->where('status', FundraiserStatus::APPROVED->value)
            ->latestOfMany();
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class);
    }

    public function moneyDonations(): HasMany
    {
        return $this->hasMany(MoneyDonation::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
