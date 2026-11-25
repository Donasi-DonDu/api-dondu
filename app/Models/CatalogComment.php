<?php

namespace App\Models;

use Database\Factories\CatalogCommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatalogComment extends Model
{
    /** @use HasFactory<CatalogCommentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'comment_text',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
