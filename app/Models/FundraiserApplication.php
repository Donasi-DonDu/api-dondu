<?php

namespace App\Models;

use App\Enums\FundraiserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FundraiserApplication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'ktp_number',
        'ktp_image_url',
        'ocr_data',
        'ocr_confidence',
        'ocr_status',
        'verification_stage',
        'selfie_image_path',
        'face_status',
        'face_match_score',
        'liveness_score',
        'identity_confirmed_at',
        'face_verified_at',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'agreed_terms',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'agreed_terms' => 'boolean',
            'reviewed_at' => 'datetime',
            'ocr_data' => 'array',
            'ocr_confidence' => 'float',
            'face_match_score' => 'float',
            'liveness_score' => 'float',
            'identity_confirmed_at' => 'datetime',
            'face_verified_at' => 'datetime',
            'status' => FundraiserStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
