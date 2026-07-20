<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranslationReport extends Model
{
    protected $fillable = [
        'translation_id',
        'user_id',
        'reason',
        'ip_address',
    ];

    /**
     * Get the translation that was reported.
     */
    public function translation(): BelongsTo
    {
        return $this->belongsTo(Translation::class);
    }

    /**
     * Get the user who reported the translation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
