<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageInclusion extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'package_id',
        'type',
        'title',
        'description',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'type' => 'string',
    ];

    /**
     * Get the package that owns the inclusion.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Scope a query to only include inclusions.
     */
    public function scopeInclusions($query)
    {
        return $query->where('type', 'inclusion');
    }

    /**
     * Scope a query to only include exclusions.
     */
    public function scopeExclusions($query)
    {
        return $query->where('type', 'exclusion');
    }
}
