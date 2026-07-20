<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackageImage;
use App\Models\PackageInclusion;
use App\Models\PackageItinerary;
use App\Http\Requests\Package\StorePackageRequest;
use App\Http\Requests\Package\UpdatePackageRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.role:Vendor');
        $this->middleware('verified');
    }

    /**
     * Display a listing of the packages.
     */
    public function index(Request $request)
    {
        $query = Package::byVendor(auth()->id())
            ->with(['destination', 'primaryImage'])
            ->withCount('bookings');

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by destination
        if ($request->has('destination_id')) {
            $query->where('destination_id', $request->destination_id);
        }

        // Search by title
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $packages = $query->paginate(15);

        return view('packages.index', compact('packages'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create()
    {
        return view('packages.create');
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(StorePackageRequest $request)
    {
        $package = Package::create([
            'vendor_id' => auth()->id(),
            'title' => $request->title,
            'slug' => $request->slug,
            'description' => $request->description,
            'highlights' => $request->highlights,
            'price' => $request->price,
            'discount_price' => $request->discount_price,
            'currency' => $request->currency,
            'duration_days' => $request->duration_days,
            'duration_nights' => $request->duration_nights,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'max_capacity' => $request->max_capacity,
            'min_participants' => $request->min_participants,
            'destination_id' => $request->destination_id,
            'status' => $request->status,
            'featured' => $request->featured ?? false,
            'meta_data' => $request->meta_data,
            'published_at' => $request->status === 'published' ? now() : null,
        ]);

        // Handle images
        if ($request->has('images')) {
            $this->handleImages($request, $package);
        }

        // Handle inclusions
        if ($request->has('inclusions')) {
            $this->handleInclusions($request, $package, 'inclusions', 'inclusion');
        }

        // Handle exclusions
        if ($request->has('exclusions')) {
            $this->handleInclusions($request, $package, 'exclusions', 'exclusion');
        }

        // Handle itinerary
        if ($request->has('itinerary')) {
            $this->handleItinerary($request, $package);
        }

        return redirect()->route('packages.show', $package)
            ->with('success', 'Package created successfully.');
    }

    /**
     * Display the specified package.
     */
    public function show(Package $package)
    {
        $this->authorizePackageAccess($package);

        $package->load([
            'vendor',
            'destination',
            'images',
            'inclusions',
            'exclusions',
            'itinerary',
            'bookings' => function($query) {
                $query->latest()->take(5);
            }
        ]);

        return view('packages.show', compact('package'));
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Package $package)
    {
        $this->authorizePackageAccess($package);

        $package->load(['images', 'inclusions', 'exclusions', 'itinerary']);

        $destinations = \App\Models\Destination::all();

        return view('packages.edit', compact('package', 'destinations'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(UpdatePackageRequest $request, Package $package)
    {
        $this->authorizePackageAccess($package);

        $package->update([
            'title' => $request->title,
            'slug' => $request->slug,
            'description' => $request->description,
            'highlights' => $request->highlights,
            'price' => $request->price,
            'discount_price' => $request->discount_price,
            'currency' => $request->currency,
            'duration_days' => $request->duration_days,
            'duration_nights' => $request->duration_nights,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'max_capacity' => $request->max_capacity,
            'min_participants' => $request->min_participants,
            'destination_id' => $request->destination_id,
            'status' => $request->status,
            'featured' => $request->featured ?? false,
            'meta_data' => $request->meta_data,
            'published_at' => $request->status === 'published' && !$package->published_at ? now() : $package->published_at,
        ]);

        // Handle images
        if ($request->has('images')) {
            $this->handleImages($request, $package);
        }

        // Handle primary image
        if ($request->has('primary_image')) {
            $this->setPrimaryImage($request->primary_image, $package);
        }

        // Handle inclusions
        if ($request->has('inclusions')) {
            $this->handleInclusions($request, $package, 'inclusions', 'inclusion');
        }

        // Handle exclusions
        if ($request->has('exclusions')) {
            $this->handleInclusions($request, $package, 'exclusions', 'exclusion');
        }

        // Handle itinerary
        if ($request->has('itinerary')) {
            $this->handleItinerary($request, $package);
        }

        return redirect()->route('packages.show', $package)
            ->with('success', 'Package updated successfully.');
    }

    /**
     * Remove the specified package from storage.
     */
    public function destroy(Package $package)
    {
        $this->authorizePackageAccess($package);

        // Check if package has confirmed bookings
        if ($package->confirmedBookings()->count() > 0) {
            return back()->with('error', 'Cannot delete package with confirmed bookings.');
        }

        // Delete images from storage
        foreach ($package->images as $image) {
            Storage::disk('public')->delete($image->image_path);
            if ($image->thumbnail_path) {
                Storage::disk('public')->delete($image->thumbnail_path);
            }
        }

        $package->delete();

        return redirect()->route('packages.index')
            ->with('success', 'Package deleted successfully.');
    }

    /**
     * Duplicate the specified package.
     */
    public function duplicate(Package $package)
    {
        $this->authorizePackageAccess($package);

        $newPackage = $package->replicate([
            'slug',
            'views_count',
            'bookings_count',
            'published_at',
        ]);

        $newPackage->title = $package->title . ' (Copy)';
        $newPackage->slug = Str::slug($newPackage->title) . '-' . time();
        $newPackage->status = 'draft';
        $newPackage->featured = false;
        $newPackage->views_count = 0;
        $newPackage->bookings_count = 0;
        $newPackage->published_at = null;
        $newPackage->save();

        // Duplicate images
        foreach ($package->images as $image) {
            $newImage = $image->replicate();
            $newImage->package_id = $newPackage->id;
            $newImage->is_primary = false;
            $newImage->save();
        }

        // Duplicate inclusions
        foreach ($package->inclusions as $inclusion) {
            $newInclusion = $inclusion->replicate();
            $newInclusion->package_id = $newPackage->id;
            $newInclusion->save();
        }

        // Duplicate exclusions
        foreach ($package->exclusions as $exclusion) {
            $newExclusion = $exclusion->replicate();
            $newExclusion->package_id = $newPackage->id;
            $newExclusion->save();
        }

        // Duplicate itinerary
        foreach ($package->itinerary as $day) {
            $newDay = $day->replicate();
            $newDay->package_id = $newPackage->id;
            $newDay->save();
        }

        return redirect()->route('packages.edit', $newPackage)
            ->with('success', 'Package duplicated successfully.');
    }

    /**
     * Export packages to CSV.
     */
    public function export(Request $request)
    {
        // Excel functionality requires PHP GD extension
        // TODO: Install GD extension and uncomment this
        // return Excel::download(new PackagesExport(auth()->id(), $request->all()), 'packages.csv');
        return back()->with('error', 'Export functionality requires PHP GD extension. Please install GD extension to enable this feature.');
    }

    /**
     * Import packages from CSV.
     */
    public function import(Request $request)
    {
        // Excel functionality requires PHP GD extension
        // TODO: Install GD extension and uncomment this
        /*
        $request->validate([
            'file' => 'required|mimes:csv,xlsx,xls|max:10240',
        ]);

        try {
            Excel::import(new PackagesImport(auth()->id()), $request->file('file'));
            
            return back()->with('success', 'Packages imported successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error importing packages: ' . $e->getMessage());
        }
        */
        return back()->with('error', 'Import functionality requires PHP GD extension. Please install GD extension to enable this feature.');
    }

    /**
     * Update package status.
     */
    public function updateStatus(Request $request, Package $package)
    {
        $this->authorizePackageAccess($package);

        $request->validate([
            'status' => 'required|in:draft,published,archived,sold_out',
        ]);

        $package->update([
            'status' => $request->status,
            'published_at' => $request->status === 'published' && !$package->published_at ? now() : $package->published_at,
        ]);

        return back()->with('success', 'Package status updated successfully.');
    }

    /**
     * Toggle featured status.
     */
    public function toggleFeatured(Package $package)
    {
        $this->authorizePackageAccess($package);

        $package->update(['featured' => !$package->featured]);

        return back()->with('success', 'Package featured status updated.');
    }

    /**
     * Delete package image.
     */
    public function deleteImage(Package $package, PackageImage $image)
    {
        $this->authorizePackageAccess($package);

        if ($image->package_id !== $package->id) {
            abort(403);
        }

        Storage::disk('public')->delete($image->image_path);
        if ($image->thumbnail_path) {
            Storage::disk('public')->delete($image->thumbnail_path);
        }

        $image->delete();

        return back()->with('success', 'Image deleted successfully.');
    }

    /**
     * Handle image uploads.
     */
    protected function handleImages($request, $package)
    {
        foreach ($request->file('images') as $index => $image) {
            $path = $image->store('packages/' . $package->id, 'public');
            
            // Create thumbnail
            $thumbnailPath = $this->createThumbnail($image, $package->id);

            PackageImage::create([
                'package_id' => $package->id,
                'image_path' => $path,
                'thumbnail_path' => $thumbnailPath,
                'alt_text' => $request->input('alt_text.' . $index, $package->title),
                'sort_order' => $index,
                'is_primary' => $index === 0 && !$package->images()->exists(),
            ]);
        }
    }

    /**
     * Create thumbnail for image.
     */
    protected function createThumbnail($image, $packageId)
    {
        // Thumbnail creation requires Intervention Image package
        // TODO: Install Intervention Image and uncomment this
        /*
        try {
            $thumbnail = \Intervention\Image\Facades\Image::make($image)
                ->resize(300, 200, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })
                ->encode('jpg', 80);
            
            $thumbnailPath = 'packages/' . $packageId . '/thumbnails/' . time() . '.jpg';
            Storage::disk('public')->put($thumbnailPath, $thumbnail);
            
            return $thumbnailPath;
        } catch (\Exception $e) {
            return null;
        }
        */
        return null;
    }

    /**
     * Set primary image.
     */
    protected function setPrimaryImage($imageId, $package)
    {
        PackageImage::where('package_id', $package->id)
            ->update(['is_primary' => false]);
        
        PackageImage::where('id', $imageId)
            ->where('package_id', $package->id)
            ->update(['is_primary' => true]);
    }

    /**
     * Handle inclusions/exclusions.
     */
    protected function handleInclusions($request, $package, $field, $type)
    {
        // Delete existing
        PackageInclusion::where('package_id', $package->id)
            ->where('type', $type)
            ->delete();

        // Create new
        foreach ($request->input($field) as $index => $item) {
            PackageInclusion::create([
                'package_id' => $package->id,
                'type' => $type,
                'title' => $item['title'],
                'description' => $item['description'] ?? null,
                'sort_order' => $item['sort_order'] ?? $index,
            ]);
        }
    }

    /**
     * Handle itinerary.
     */
    protected function handleItinerary($request, $package)
    {
        // Delete existing
        PackageItinerary::where('package_id', $package->id)->delete();

        // Create new
        foreach ($request->input('itinerary') as $index => $day) {
            PackageItinerary::create([
                'package_id' => $package->id,
                'day_number' => $day['day_number'],
                'title' => $day['title'],
                'description' => $day['description'],
                'activities' => $day['activities'] ?? null,
                'start_time' => $day['start_time'] ?? null,
                'end_time' => $day['end_time'] ?? null,
                'location' => $day['location'] ?? null,
                'latitude' => $day['latitude'] ?? null,
                'longitude' => $day['longitude'] ?? null,
                'meal_info' => $day['meal_info'] ?? null,
                'transport_info' => $day['transport_info'] ?? null,
                'sort_order' => $day['sort_order'] ?? $index,
            ]);
        }
    }

    /**
     * Authorize package access.
     */
    protected function authorizePackageAccess(Package $package)
    {
        if ($package->vendor_id !== auth()->id()) {
            abort(403, 'You do not have permission to access this package.');
        }
    }
}
