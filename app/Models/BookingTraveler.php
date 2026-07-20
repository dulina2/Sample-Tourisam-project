<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingTraveler extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'age',
        'gender',
        'nationality',
        'passport_number',
        'passport_expiry',
        'id_number',
        'type',
        'special_requirements',
    ];

    protected $casts = [
        'age' => 'integer',
        'passport_expiry' => 'date',
        'special_requirements' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function scopeAdults($query)
    {
        return $query->where('type', 'adult');
    }

    public function scopeChildren($query)
    {
        return $query->where('type', 'child');
    }

    public function scopeInfants($query)
    {
        return $query->where('type', 'infant');
    }
}
