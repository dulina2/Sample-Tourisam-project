<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Destination extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'coordinates',
        'popular_season',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'coordinates' => 'array',
    ];

    /**
     * Get the packages for the destination.
     */
    public function packages()
    {
        return $this->hasMany(Package::class);
    }

    /**
     * Get the attractions for the destination.
     */
    public function attractions()
    {
        return $this->hasMany(Attraction::class);
    }

    /**
     * Get the media for the destination.
     */
    public function media()
    {
        return $this->morphMany(Media::class, 'model');
    }
}
