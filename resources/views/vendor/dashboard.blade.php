@extends('layouts.tourism')

@section('title', 'Vendor Dashboard - Ceylon Compass')

@section('content')
@php
    $stats = $stats ?? ['total_packages' => 12, 'total_bookings' => 86, 'total_revenue' => 42800];
@endphp

<section class="dashboard-shell">
    <div class="container-fluid">
        <div class="row g-0">
            <aside class="col-xl-2 dashboard-sidebar">
                <a href="{{ route('home') }}" class="dashboard-brand">Vendor Studio</a>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#packages">Packages</a>
                    <a class="nav-link" href="#bookings">Bookings</a>
                    <a class="nav-link" href="#analytics">Revenue</a>
                    <a class="nav-link" href="#reviews">Reviews</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar" data-animate>
                    <div>
                        <span class="eyebrow">Vendor dashboard</span>
                        <h1>Manage tours, bookings, and guest trust.</h1>
                    </div>
                    <a href="{{ route('packages.create') }}" class="btn btn-accent">Create package</a>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-3"><div class="metric-card"><span>Total packages</span><strong>{{ $stats['total_packages'] }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Total bookings</span><strong>{{ $stats['total_bookings'] }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Revenue</span><strong>${{ number_format($stats['total_revenue']) }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Review score</span><strong>4.8</strong></div></div>
                </div>

                <div class="row g-4">
                    <div class="col-xl-7">
                        <section id="packages" class="content-panel mb-4" data-animate>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2>Package management</h2>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary active">List</button>
                                    <a class="btn btn-outline-primary" href="{{ route('packages.create') }}">Create</a>
                                    <a class="btn btn-outline-primary" href="{{ route('vendor.packages') }}">Edit</a>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead><tr><th>Package</th><th>Status</th><th>Bookings</th><th>Price</th><th></th></tr></thead>
                                    <tbody>
                                        @foreach(['Sigiriya Sunrise', 'Ella Highlands', 'Galle Food Walk'] as $index => $title)
                                            <tr>
                                                <td><strong>{{ $title }}</strong><br><span class="small text-muted">Updated {{ $index + 1 }} days ago</span></td>
                                                <td><span class="badge text-bg-success">Published</span></td>
                                                <td>{{ 18 + $index * 7 }}</td>
                                                <td>${{ 420 + $index * 80 }}</td>
                                                <td><button class="btn btn-sm btn-outline-primary">Edit</button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section id="bookings" class="content-panel" data-animate>
                            <h2>Booking calendar</h2>
                            <div class="calendar-strip">
                                @foreach(range(1, 7) as $day)
                                    <div class="{{ $day === 3 ? 'active' : '' }}"><span>Jul {{ 8 + $day }}</span><strong>{{ $day + 1 }}</strong></div>
                                @endforeach
                            </div>
                            <div class="compact-row"><span>Amara Perera · 2 travelers · Sigiriya Sunrise</span><span class="badge text-bg-warning">Pending</span></div>
                            <div class="compact-row"><span>Noah Silva · 4 travelers · Ella Highlands</span><span class="badge text-bg-success">Confirmed</span></div>
                        </section>
                    </div>

                    <div class="col-xl-5">
                        <section id="analytics" class="content-panel mb-4" data-animate>
                            <h2>Revenue analytics</h2>
                            <canvas id="vendorRevenueChart" height="220"></canvas>
                        </section>
                        <section id="reviews" class="content-panel" data-animate>
                            <h2>Review responses</h2>
                            <div class="review-item">
                                <strong>Great guide communication</strong>
                                <p>Thank the traveler and mention the guide by name for a warmer response.</p>
                                <textarea class="form-control mb-3" rows="3" placeholder="Write vendor response"></textarea>
                                <button class="btn btn-outline-primary btn-sm">Post response</button>
                            </div>
                        </section>
                    </div>
                </div>
            </main>
        </div>
    </div>
</section>
@endsection
