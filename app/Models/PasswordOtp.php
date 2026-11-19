<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PasswordOtp extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'email',
        'otp',
        'attempts',
        'sent_at',
        'expires_at',
        'verified_at',
        'reset_token',
        'reset_token_expires_at',
    ];

    protected $hidden = [
        'otp',
        'reset_token',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'reset_token_expires_at' => 'datetime',
        ];
    }
}
