<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Override;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'fundraiser_status',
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

    #[Override]
    public function getJWTCustomClaims()
    {
        return $this->getkey();
    }

    #[Override]
    public function getJWTIdentifier()
    {
        return [];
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
