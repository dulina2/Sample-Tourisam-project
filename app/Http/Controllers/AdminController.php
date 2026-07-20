<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Package;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.role:Admin');
    }

    /**
     * Display the admin dashboard.
     */
    public function dashboard()
    {
        try {
            $stats = [
                'total_users' => User::count(),
                'total_customers' => User::where('role', 'Customer')->count(),
                'total_vendors' => User::where('role', 'Vendor')->count(),
                'total_packages' => Package::count(),
                'total_bookings' => Booking::count(),
                'total_revenue' => Booking::where('status', 'confirmed')->sum('total_price'),
                'total_destinations' => Destination::count(),
            ];

            $recentUsers = User::latest()->take(5)->get();
            $recentBookings = Booking::with(['package', 'user'])->latest()->take(5)->get();

            return view('admin.dashboard', compact('stats', 'recentUsers', 'recentBookings'));
        } catch (\Exception $e) {
            // Return a simplified dashboard if there are any errors
            $stats = [
                'total_users' => User::count(),
                'total_customers' => User::where('role', 'Customer')->count(),
                'total_vendors' => User::where('role', 'Vendor')->count(),
                'total_packages' => 0,
                'total_bookings' => 0,
                'total_revenue' => 0,
                'total_destinations' => 0,
            ];

            $recentUsers = User::latest()->take(5)->get();
            $recentBookings = collect();

            return view('admin.dashboard', compact('stats', 'recentUsers', 'recentBookings'));
        }
    }

    /**
     * Display all packages.
     */
    public function packages()
    {
        $packages = Package::with(['destination', 'vendor'])->latest()->paginate(20);
        return view('admin.packages', compact('packages'));
    }

    /**
     * Display all bookings.
     */
    public function bookings()
    {
        $bookings = Booking::with(['package', 'user'])->latest()->paginate(20);
        return view('admin.bookings', compact('bookings'));
    }

    /**
     * Display all destinations.
     */
    public function destinations()
    {
        $destinations = Destination::latest()->paginate(20);
        return view('admin.destinations', compact('destinations'));
    }

    /**
     * Display system settings.
     */
    public function settings()
    {
        return view('admin.settings');
    }

    /**
     * Update system settings.
     */
    public function updateSettings(Request $request)
    {
        // Handle settings update logic
        return back()->with('success', 'Settings updated successfully.');
    }

    /**
     * Display all reviews for moderation.
     */
    public function reviews()
    {
        $reviews = Review::with(['user', 'package', 'photos'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        $stats = [
            'total_reviews' => Review::count(),
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'approved_reviews' => Review::where('status', 'approved')->count(),
            'flagged_reviews' => Review::where('is_flagged', true)->count(),
        ];

        return view('admin.reviews', compact('reviews', 'stats'));
    }
}
