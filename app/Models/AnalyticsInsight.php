<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalyticsInsight extends Model
{
    use HasFactory;

    protected $fillable = [
        'insight_type',
        'insight_text',
        'metrics',
        'impact_score',
        'severity',
        'recommendations',
        'is_read',
        'insight_date',
        'user_id',
    ];

    protected $casts = [
        'metrics' => 'array',
        'impact_score' => 'decimal:2',
        'recommendations' => 'array',
        'is_read' => 'boolean',
        'insight_date' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('insight_type', $type);
    }

    public function scopeRecent($query, $days = 7)
    {
        return $query->where('insight_date', '>=', now()->subDays($days));
    }
}
