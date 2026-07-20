<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Package;
use App\Models\Booking;

class VendorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.role:Vendor');
        $this->middleware('verified');
        $this->middleware(function ($request, $next) {
            if (auth()->user()->isVendor() && !auth()->user()->isApproved()) {
                return redirect()->route('vendor.pending');
            }
            return $next($request);
        })->except(['pending', 'submitAppeal']);
    }

    /**
     * Display the vendor dashboard.
     */
    public function dashboard()
    {
        $user = auth()->user();
        $packages = Package::where('vendor_id', $user->id)->latest()->take(5)->get();
        $bookings = Booking::whereHas('package', function($query) {
            $query->where('vendor_id', auth()->id());
        })->with(['package', 'user'])->latest()->take(5)->get();

        $stats = [
            'total_packages' => Package::where('vendor_id', $user->id)->count(),
            'total_bookings' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->count(),
            'total_revenue' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->where('status', 'confirmed')->sum('total_price'),
        ];

        return view('vendor.dashboard', compact('user', 'packages', 'bookings', 'stats'));
    }

    /**
     * Display the vendor profile.
     */
    public function profile()
    {
        $user = auth()->user();
        return view('vendor.profile', compact('user'));
    }

    /**
     * Update the vendor profile.
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'phone' => 'required|string|max:20',
            'preferences' => 'nullable|array',
        ]);

        auth()->user()->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'preferences' => $request->preferences,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Display vendor packages.
     */
    public function packages()
    {
        return redirect()->route('packages.index');
    }

    /**
     * Display vendor bookings.
     */
    public function bookings()
    {
        $bookings = Booking::whereHas('package', function($query) {
            $query->where('vendor_id', auth()->id());
        })->with(['package', 'user'])->latest()->paginate(10);
        return view('vendor.bookings', compact('bookings'));
    }

    /**
     * Display vendor analytics.
     */
    public function analytics()
    {
        $stats = [
            'total_packages' => Package::where('vendor_id', auth()->id())->count(),
            'total_bookings' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->count(),
            'confirmed_bookings' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->where('status', 'confirmed')->count(),
            'pending_bookings' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->where('status', 'pending')->count(),
            'total_revenue' => Booking::whereHas('package', function($query) {
                $query->where('vendor_id', auth()->id());
            })->where('status', 'confirmed')->sum('total_price'),
        ];

        return view('vendor.analytics', compact('stats'));
    }

    /**
     * Display pending approval page.
     */
    public function pending()
    {
        $user = auth()->user();
        return view('vendor.pending', compact('user'));
    }

    /**
     * Submit an appeal for rejected vendor.
     */
    public function submitAppeal(Request $request)
    {
        $request->validate([
            'appeal_message' => 'required|string|max:1000',
        ]);

        auth()->user()->update([
            'appeal_message' => $request->appeal_message,
            'appealed_at' => now(),
        ]);

        return back()->with('success', 'Your appeal has been submitted. We will review it and get back to you soon.');
    }
}
