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
        'application_number',
        'full_name', 'nik', 'birth_place', 'birth_date', 'phone', 'ktp_address', 'gender',
        'ktp_image_path', 'selfie_image_path', 'extracted_nik',
        'face_detected_in_ktp', 'face_detected_in_selfie', 'face_similarity_score',
        'face_matched', 'kyc_notes', 'reviewed_by', 'rejection_reason',
        'ktp_number',
        'ktp_image_url',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'bank_account_holder',
        'agreed_terms',
        'email_verified_at',
        'submitted_at',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'agreed_terms' => 'boolean',
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'face_detected_in_ktp' => 'boolean',
            'face_detected_in_selfie' => 'boolean',
            'face_matched' => 'boolean',
            'face_similarity_score' => 'decimal:4',
            'reviewed_at' => 'datetime',
            'status' => FundraiserStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
