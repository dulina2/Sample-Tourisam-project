<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class Package extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendor_id',
        'destination_id',
        'title',
        'slug',
        'description',
        'highlights',
        'price',
        'discount_price',
        'currency',
        'duration_days',
        'duration_nights',
        'start_date',
        'end_date',
        'max_capacity',
        'min_participants',
        'status',
        'featured',
        'views_count',
        'bookings_count',
        'meta_data',
        'published_at',
        'search_tags',
        'activities',
        'accommodation_type',
        'meal_plan',
        'latitude',
        'longitude',
        'embedding',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'featured' => 'boolean',
        'meta_data' => 'array',
        'published_at' => 'datetime',
        'search_tags' => 'array',
        'activities' => 'array',
        'embedding' => 'array',
    ];

    /**
     * Get the vendor that owns the package.
     */
    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Get the destination that owns the package.
     */
    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * Get the images for the package.
     */
    public function images()
    {
        return $this->hasMany(PackageImage::class)->orderBy('sort_order');
    }

    /**
     * Get the primary image for the package.
     */
    public function primaryImage()
    {
        return $this->hasOne(PackageImage::class)->where('is_primary', true);
    }

    /**
     * Get the inclusions for the package.
     */
    public function inclusions()
    {
        return $this->hasMany(PackageInclusion::class)->where('type', 'inclusion')->orderBy('sort_order');
    }

    /**
     * Get the exclusions for the package.
     */
    public function exclusions()
    {
        return $this->hasMany(PackageInclusion::class)->where('type', 'exclusion')->orderBy('sort_order');
    }

    /**
     * Get the itinerary for the package.
     */
    public function itinerary()
    {
        return $this->hasMany(PackageItinerary::class)->orderBy('day_number');
    }

    /**
     * Get the bookings for the package.
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the confirmed bookings for the package.
     */
    public function confirmedBookings()
    {
        return $this->bookings()->where('status', 'confirmed');
    }

    /**
     * Get the reviews for the package.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Get the wishlists for the package.
     */
    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    /**
     * Get the media for the package.
     */
    public function media()
    {
        return $this->morphMany(Media::class, 'model');
    }

    /**
     * Get the availability blocks for the package.
     */
    public function availabilityBlocks()
    {
        return $this->hasMany(AvailabilityBlock::class);
    }

    /**
     * Get the pricing rules for the package.
     */
    public function pricingRules()
    {
        return $this->hasMany(PricingRule::class);
    }

    /**
     * Get the remaining slots for the package.
     */
    public function getRemainingSlotsAttribute(): int
    {
        return $this->max_capacity - $this->confirmedBookings()->sum('number_of_people');
    }

    /**
     * Check if the package is sold out.
     */
    public function isSoldOut(): bool
    {
        return $this->remaining_slots <= 0;
    }

    /**
     * Check if the package is published.
     */
    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /**
     * Check if the package is draft.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if the package is archived.
     */
    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    /**
     * Scope a query to only include published packages.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope a query to only include draft packages.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope a query to only include archived packages.
     */
    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    /**
     * Scope a query to only include sold out packages.
     */
    public function scopeSoldOut($query)
    {
        return $query->where('status', 'sold_out');
    }

    /**
     * Scope a query to only include featured packages.
     */
    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    /**
     * Scope a query to only include available packages (not sold out).
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', '!=', 'sold_out')
            ->where('status', '!=', 'archived');
    }

    /**
     * Scope a query to filter by vendor.
     */
    public function scopeByVendor($query, $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * Scope a query to filter by destination.
     */
    public function scopeByDestination($query, $destinationId)
    {
        return $query->where('destination_id', $destinationId);
    }

    /**
     * Scope a query to filter by price range.
     */
    public function scopePriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_date', [$startDate, $endDate])
            ->orWhereBetween('end_date', [$startDate, $endDate]);
    }

    /**
     * Update the sold out status based on remaining slots.
     */
    public function updateSoldOutStatus(): void
    {
        if ($this->isSoldOut() && $this->status !== 'sold_out') {
            $this->update(['status' => 'sold_out']);
        } elseif (!$this->isSoldOut() && $this->status === 'sold_out') {
            $this->update(['status' => 'published']);
        }
    }

    /**
     * Increment the views count.
     */
    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    /**
     * Increment the bookings count.
     */
    public function incrementBookings(): void
    {
        $this->increment('bookings_count');
    }

    /**
     * Get the display price (discount or regular).
     */
    public function getDisplayPriceAttribute(): float
    {
        return $this->discount_price ?? $this->price;
    }

    /**
     * Get the discount percentage.
     */
    public function getDiscountPercentageAttribute(): ?float
    {
        if (!$this->discount_price) {
            return null;
        }
        return round((($this->price - $this->discount_price) / $this->price) * 100, 1);
    }

    /**
     * Get the indexable data array for the model.
     */
    public function toSearchableArray(): array
    {
        $array = $this->toArray();

        // Add relationships for search
        $array['destination_name'] = $this->destination?->name ?? '';
        $array['destination_region'] = $this->destination?->region ?? '';
        $array['vendor_name'] = $this->vendor?->name ?? '';

        // Combine searchable text fields
        $array['searchable_text'] = implode(' ', [
            $this->title,
            $this->description,
            $this->highlights ?? '',
            $this->destination?->name ?? '',
            $this->destination?->region ?? '',
            implode(' ', $this->search_tags ?? []),
            implode(' ', $this->activities ?? []),
        ]);

        // Add embedding for semantic search
        $array['embedding'] = $this->embedding ?? [];

        return $array;
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        return $this->isPublished();
    }

    /**
     * Modify the query used to retrieve models when making all of the models searchable.
     */
    protected function makeAllSearchableUsing($query)
    {
        return $query->with(['destination', 'vendor']);
    }
}
