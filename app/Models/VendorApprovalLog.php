<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorApprovalLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendor_id',
        'admin_id',
        'action',
        'reason',
        'notes',
        'previous_status',
        'new_status',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'previous_status' => 'array',
        'new_status' => 'array',
    ];

    /**
     * Get the vendor that owns the approval log.
     */
    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Get the admin that created the approval log.
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Scope a query to only include approved actions.
     */
    public function scopeApproved($query)
    {
        return $query->where('action', 'approved');
    }

    /**
     * Scope a query to only include rejected actions.
     */
    public function scopeRejected($query)
    {
        return $query->where('action', 'rejected');
    }

    /**
     * Scope a query to only include appealed actions.
     */
    public function scopeAppealed($query)
    {
        return $query->where('action', 'appealed');
    }

    /**
     * Scope a query to only include reconsidered actions.
     */
    public function scopeReconsidered($query)
    {
        return $query->where('action', 'reconsidered');
    }
}
