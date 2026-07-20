<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageSimilarity extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'package_id_1',
        'package_id_2',
        'algorithm',
        'similarity_score',
        'factors',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'similarity_score' => 'decimal:4',
        'factors' => 'array',
    ];

    /**
     * Get the first package.
     */
    public function package1()
    {
        return $this->belongsTo(Package::class, 'package_id_1');
    }

    /**
     * Get the second package.
     */
    public function package2()
    {
        return $this->belongsTo(Package::class, 'package_id_2');
    }

    /**
     * Scope a query to filter by algorithm.
     */
    public function scopeByAlgorithm($query, $algorithm)
    {
        return $query->where('algorithm', $algorithm);
    }

    /**
     * Scope a query to filter by package.
     */
    public function scopeForPackage($query, $packageId)
    {
        return $query->where(function ($q) use ($packageId) {
            $q->where('package_id_1', $packageId)
              ->orWhere('package_id_2', $packageId);
        });
    }

    /**
     * Scope a query to only include high similarity.
     */
    public function scopeHighSimilarity($query, $threshold = 0.5)
    {
        return $query->where('similarity_score', '>=', $threshold);
    }

    /**
     * Get similar packages for a given package.
     */
    public static function getSimilarPackages($packageId, $algorithm = 'content_based', $limit = 10)
    {
        return self::forPackage($packageId)
            ->byAlgorithm($algorithm)
            ->with(['package1', 'package2'])
            ->orderBy('similarity_score', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($similarity) use ($packageId) {
                $relatedPackage = $similarity->package_id_1 == $packageId 
                    ? $similarity->package2 
                    : $similarity->package1;
                
                return [
                    'package' => $relatedPackage,
                    'score' => $similarity->similarity_score,
                    'factors' => $similarity->factors,
                ];
            });
    }
}
