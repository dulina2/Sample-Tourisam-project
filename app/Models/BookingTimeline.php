<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingTimeline extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'user_id',
        'action',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function getActionLabelAttribute(): string
    {
        return match($this->action) {
            'created' => 'Booking Created',
            'confirmed' => 'Booking Confirmed',
            'cancelled' => 'Booking Cancelled',
            'modified' => 'Booking Modified',
            'payment_received' => 'Payment Received',
            'payment_failed' => 'Payment Failed',
            'reminder_sent' => 'Reminder Sent',
            'auto_cancelled' => 'Auto Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
