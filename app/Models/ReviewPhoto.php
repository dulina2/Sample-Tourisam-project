<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewPhoto extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'review_id',
        'photo_path',
        'photo_url',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Get the review that owns the photo.
     */
    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * Get the full URL for the photo.
     */
    public function getFullUrlAttribute(): string
    {
        return asset($this->photo_url);
    }
}
