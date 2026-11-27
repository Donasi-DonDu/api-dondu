<?php

namespace App\Models;

use App\Enums\UsageReportType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UsageReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campaign_id',
        'withdrawal_id',
        'title',
        'description',
        'amount_used',
        'receipt_image_url',
        'reported_at',
        'report_type',
        'items_distributed',
    ];

    protected function casts(): array
    {
        return [
            'amount_used' => 'decimal:2',
            'reported_at' => 'datetime',
            'report_type' => UsageReportType::class,
            'items_distributed' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }
}
