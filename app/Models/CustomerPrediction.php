<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'booking_likelihood',
        'churn_probability',
        'predicted_lifetime_value',
        'predicted_next_purchase_days',
        'recommended_packages',
        'risk_factors',
        'engagement_score',
        'model_version',
        'predicted_at',
    ];

    protected $casts = [
        'booking_likelihood' => 'decimal:2',
        'churn_probability' => 'decimal:2',
        'predicted_lifetime_value' => 'decimal:2',
        'recommended_packages' => 'array',
        'risk_factors' => 'array',
        'engagement_score' => 'array',
        'predicted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeHighLikelihood($query)
    {
        return $query->where('booking_likelihood', '>=', 70);
    }

    public function scopeHighChurnRisk($query)
    {
        return $query->where('churn_probability', '>=', 50);
    }

    public function scopeHighValue($query)
    {
        return $query->where('predicted_lifetime_value', '>=', 5000);
    }
}
