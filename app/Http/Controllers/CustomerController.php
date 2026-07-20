<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.role:Customer');
    }

    /**
     * Display the customer dashboard.
     */
    public function dashboard()
    {
        $user = auth()->user();
        $bookings = $user->bookings()->with(['package.destination'])->latest()->take(5)->get();
        $wishlists = $user->wishlists()->with(['package.destination'])->latest()->take(5)->get();

        return view('customer.dashboard', compact('user', 'bookings', 'wishlists'));
    }

    /**
     * Display the customer profile.
     */
    public function profile()
    {
        $user = auth()->user();
        return view('customer.profile', compact('user'));
    }

    /**
     * Update the customer profile.
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'phone' => 'nullable|string|max:20',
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
     * Display customer bookings.
     */
    public function bookings()
    {
        $bookings = auth()->user()->bookings()->with(['package.destination'])->latest()->paginate(10);
        return view('customer.bookings', compact('bookings'));
    }

    /**
     * Display customer wishlist.
     */
    public function wishlist()
    {
        $wishlists = auth()->user()->wishlists()->with(['package.destination'])->latest()->paginate(10);
        return view('customer.wishlist', compact('wishlists'));
    }

    /**
     * Display customer reviews.
     */
    public function reviews()
    {
        $reviews = auth()->user()->reviews()->with(['package.destination'])->latest()->paginate(10);
        return view('customer.reviews', compact('reviews'));
    }
}
