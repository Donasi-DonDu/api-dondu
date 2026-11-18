<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'money_donation_id',
        'external_reference',
        'payment_channel',
        'raw_payload',
        'webhook_status',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
            'received_at' => 'datetime',
        ];
    }

    public function moneyDonation(): BelongsTo
    {
        return $this->belongsTo(MoneyDonation::class);
    }
}
