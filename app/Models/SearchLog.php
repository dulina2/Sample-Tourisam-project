<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SearchLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'query',
        'parsed_filters',
        'applied_filters',
        'results_count',
        'page',
        'sort_by',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'parsed_filters' => 'array',
        'applied_filters' => 'array',
        'searched_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
