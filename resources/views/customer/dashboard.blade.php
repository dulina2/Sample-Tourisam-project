@extends('layouts.tourism')

@section('title', 'Customer Dashboard - Ceylon Compass')

@section('content')
@php
    $userName = $user->name ?? auth()->user()->name ?? 'Traveler';
    $bookingCount = isset($bookings) ? $bookings->count() : 3;
    $wishlistCount = isset($wishlists) ? $wishlists->count() : 5;
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<section class="dashboard-shell">
    <div class="container-fluid">
        <div class="row g-0">
            <aside class="col-xl-2 dashboard-sidebar">
                <a href="{{ route('home') }}" class="dashboard-brand">Ceylon Compass</a>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#bookings">My bookings</a>
                    <a class="nav-link" href="#profile">Profile</a>
                    <a class="nav-link" href="#wishlist">Wishlist</a>
                    <a class="nav-link" href="#reviews">Reviews</a>
                    <a class="nav-link" href="#settings">Settings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main" x-data="{ bookingTab: 'upcoming' }">
                <div class="dashboard-topbar" data-animate>
                    <div>
                        <span class="eyebrow">Traveler dashboard</span>
                        <h1>Welcome back, {{ $userName }}</h1>
                    </div>
                    <a href="{{ route('packages.public.index') }}" class="btn btn-accent">Plan another trip</a>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-4"><div class="metric-card"><span>Total bookings</span><strong>{{ $bookingCount }}</strong></div></div>
                    <div class="col-md-4"><div class="metric-card"><span>Wishlist</span><strong>{{ $wishlistCount }}</strong></div></div>
                    <div class="col-md-4"><div class="metric-card"><span>Reviews written</span><strong>{{ isset($user) ? $user->reviews()->count() : 2 }}</strong></div></div>
                </div>

                <section id="bookings" class="content-panel mb-4" data-animate>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>My bookings</h2>
                        <div class="btn-group btn-group-sm">
                            @foreach(['upcoming', 'past', 'cancelled'] as $tab)
                                <button class="btn btn-outline-primary" :class="{ active: bookingTab === '{{ $tab }}' }" @click="bookingTab = '{{ $tab }}'" type="button">{{ ucfirst($tab) }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Package</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead>
                            <tbody>
                                @foreach(['Sigiriya Sunrise', 'Ella Highlands', 'Galle Food Walk'] as $index => $title)
                                    <tr>
                                        <td><strong>{{ $title }}</strong><br><span class="text-muted small">Sri Lanka</span></td>
                                        <td>{{ now()->addDays(18 + $index * 12)->format('M d, Y') }}</td>
                                        <td><span class="badge text-bg-success">Confirmed</span></td>
                                        <td>${{ 840 + ($index * 120) }}</td>
                                        <td><button class="btn btn-sm btn-outline-primary">Details</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <section id="profile" class="content-panel h-100" data-animate>
                            <h2>Profile management</h2>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6"><input class="form-control" value="{{ $userName }}"></div>
                                <div class="col-md-6"><input class="form-control" value="{{ auth()->user()->email ?? 'traveler@example.com' }}"></div>
                                <div class="col-12"><textarea class="form-control" rows="3" placeholder="Travel preferences">Nature, boutique stays, cultural food experiences</textarea></div>
                                <div class="col-12"><button class="btn btn-accent">Save profile</button></div>
                            </div>
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section id="wishlist" class="content-panel h-100" data-animate>
                            <h2>Wishlist</h2>
                            @foreach(['Kandy Wellness & Tea Trails', 'Yala Wildlife Weekend', 'South Coast Surf & Safari'] as $item)
                                <div class="compact-row"><span>{{ $item }}</span><a href="{{ route('packages.public.show') }}">View</a></div>
                            @endforeach
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section id="reviews" class="content-panel h-100" data-animate>
                            <h2>Reviews written</h2>
                            <div class="review-item"><strong>Ella Highlands Rail Escape</strong><p>Beautiful pacing and excellent guide communication.</p></div>
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section id="settings" class="content-panel h-100" data-animate>
                            <h2>Account settings</h2>
                            <label class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" checked><span class="form-check-label">Email booking updates</span></label>
                            <label class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" checked><span class="form-check-label">AI recommendation learning</span></label>
                            <button class="btn btn-outline-primary">Update settings</button>
                        </section>
                    </div>
                </div>
            </main>
        </div>
    </div>
</section>
@endsection
