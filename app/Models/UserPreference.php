<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'preferred_destinations',
        'preferred_activities',
        'min_price',
        'max_price',
        'min_duration',
        'max_duration',
        'travel_style',
        'group_type',
        'natural_language_preferences',
        'preference_vector',
        'last_calculated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'preferred_destinations' => 'array',
        'preferred_activities' => 'array',
        'min_price' => 'decimal:2',
        'max_price' => 'decimal:2',
        'natural_language_preferences' => 'array',
        'preference_vector' => 'array',
        'last_calculated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the preference.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if preferences need recalculation.
     */
    public function needsRecalculation(): bool
    {
        if (!$this->last_calculated_at) {
            return true;
        }
        
        // Recalculate if older than 7 days
        return now()->diffInDays($this->last_calculated_at) > 7;
    }

    /**
     * Update preferences from natural language input.
     */
    public function updateFromNaturalLanguage(string $input): void
    {
        $this->natural_language_preferences = array_merge(
            $this->natural_language_preferences ?? [],
            ['latest_input' => $input]
        );
        $this->last_calculated_at = now();
        $this->save();
    }

    /**
     * Get travel style options.
     */
    public static function getTravelStyles(): array
    {
        return [
            'adventure' => 'Adventure',
            'relaxation' => 'Relaxation',
            'cultural' => 'Cultural',
            'luxury' => 'Luxury',
            'budget' => 'Budget',
            'family' => 'Family-friendly',
            'romantic' => 'Romantic',
            'solo' => 'Solo Travel',
        ];
    }

    /**
     * Get group type options.
     */
    public static function getGroupTypes(): array
    {
        return [
            'solo' => 'Solo',
            'couple' => 'Couple',
            'family' => 'Family',
            'group' => 'Group',
            'friends' => 'Friends',
        ];
    }
}
