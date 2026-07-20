<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SearchAnalytics extends Model
{
    use HasFactory;

    protected $fillable = [
        'search_term',
        'search_count',
        'zero_result_count',
        'click_count',
        'booking_count',
        'popular_filters',
        'conversion_rate',
        'last_searched_at',
    ];

    protected $casts = [
        'popular_filters' => 'array',
        'conversion_rate' => 'decimal:2',
        'last_searched_at' => 'datetime',
    ];
}
