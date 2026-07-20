<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Media;

class Attraction extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'destination_id',
        'name',
        'description',
        'type',
        'coordinates',
        'address',
        'phone',
        'website',
        'rating',
        'review_count',
        'opening_hours',
        'entry_fee',
        'currency',
        'is_featured',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'coordinates' => 'array',
        'rating' => 'decimal:2',
        'review_count' => 'integer',
        'opening_hours' => 'array',
        'entry_fee' => 'decimal:2',
        'is_featured' => 'boolean',
    ];

    /**
     * Get the destination that owns the attraction.
     */
    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * Get the media for the attraction.
     */
    public function media()
    {
        return $this->morphMany(Media::class, 'model');
    }
}
