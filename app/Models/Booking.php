<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_reference',
        'user_id',
        'package_id',
        'travelers_count',
        'total_amount',
        'status',
        'special_requests',
        'booking_date',
        'start_time',
        'end_time',
        'base_price',
        'discount_amount',
        'tax_amount',
        'service_fee',
        'pricing_breakdown',
        'payment_status',
        'expires_at',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'is_modified',
        'modified_by',
        'modified_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_amount' => 'decimal:2',
        'booking_date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'base_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'pricing_breakdown' => 'array',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'modified_at' => 'datetime',
        'is_modified' => 'boolean',
    ];

    /**
     * Get the user that owns the booking.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the package that belongs to the booking.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Get the payments for the booking.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the travelers for the booking.
     */
    public function travelers()
    {
        return $this->hasMany(BookingTraveler::class);
    }

    /**
     * Get the addons for the booking.
     */
    public function addons()
    {
        return $this->hasMany(BookingAddon::class);
    }

    /**
     * Get the timeline entries for the booking.
     */
    public function timeline()
    {
        return $this->hasMany(BookingTimeline::class);
    }

    /**
     * Get the modifier user.
     */
    public function modifier()
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    /**
     * Check if booking can be cancelled.
     */
    public function canBeCancelled(): bool
    {
        if ($this->status === 'cancelled' || $this->status === 'completed') {
            return false;
        }

        // Can cancel if more than 48 hours before booking date
        if ($this->booking_date) {
            $hoursUntilBooking = now()->diffInHours($this->booking_date, false);
            return $hoursUntilBooking > 48;
        }

        return true;
    }

    /**
     * Check if booking can be modified.
     */
    public function canBeModified(): bool
    {
        return $this->canBeCancelled() && $this->status !== 'pending';
    }

    /**
     * Check if booking is expired.
     */
    public function isExpired(): bool
    {
        return $this->status === 'pending' && $this->expires_at && now()->gt($this->expires_at);
    }

    /**
     * Check if booking is paid.
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    /**
     * Scope a query to only include pending bookings.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include confirmed bookings.
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope a query to only include cancelled bookings.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope a query to only include expired bookings.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'pending')
            ->where('expires_at', '<', now());
    }

    /**
     * Scope a query to filter by user.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('booking_date', [$startDate, $endDate]);
    }

    /**
     * Add timeline entry.
     */
    public function addTimelineEntry(string $action, ?string $description = null, ?array $oldValues = null, ?array $newValues = null): BookingTimeline
    {
        return $this->timeline()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Generate unique booking reference.
     */
    public static function generateReference(): string
    {
        do {
            $reference = 'BKG-' . strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 8));
        } while (self::where('booking_reference', $reference)->exists());

        return $reference;
    }
}
