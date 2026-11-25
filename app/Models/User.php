<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'user',
        'account_status' => 'aktif',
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
        ];
    }

    public function isActive(): bool
    {
        return $this->account_status === 'aktif';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isFundraiser(): bool
    {
        return $this->fundraiser_status === 'approved';
    }

    public function fundraiserApplications(): HasMany
    {
        return $this->hasMany(FundraiserApplication::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function campaignQuestions(): HasMany
    {
        return $this->hasMany(CampaignQuestion::class);
    }

    public function catalogComments(): HasMany
    {
        return $this->hasMany(CatalogComment::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function itemDonations(): HasMany
    {
        return $this->hasMany(ItemDonation::class);
    }

    public function itemClaims(): HasMany
    {
        return $this->hasMany(ItemClaim::class);
    }

    public function moneyDonations(): HasMany
    {
        return $this->hasMany(MoneyDonation::class);
    }
}
