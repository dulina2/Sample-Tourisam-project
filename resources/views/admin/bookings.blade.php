@extends('layouts.tourism')

@section('title', 'Bookings Management - Admin Dashboard')

@section('content')
<section class="dashboard-shell">
    <div class="container-fluid">
        <div class="row g-0">
            <aside class="col-xl-2 dashboard-sidebar">
                <a href="{{ route('home') }}" class="dashboard-brand">Admin Control</a>
                <nav class="nav flex-column">
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link" href="{{ route('admin.packages') }}">Packages</a>
                    <a class="nav-link active" href="{{ route('admin.bookings') }}">Bookings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar">
                    <div>
                        <span class="eyebrow">Booking Management</span>
                        <h1>All Bookings</h1>
                    </div>
                </div>

                <section class="content-panel">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Package</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($bookings->count() > 0)
                                    @foreach($bookings as $booking)
                                        <tr>
                                            <td>#{{ $booking->id }}</td>
                                            <td>{{ $booking->user->name ?? 'N/A' }}</td>
                                            <td>{{ $booking->package->title ?? 'N/A' }}</td>
                                            <td>${{ $booking->total_price }}</td>
                                            <td><span class="badge text-bg-success">{{ ucfirst($booking->status) }}</span></td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="text-center">No bookings found</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    {{ $bookings->links() }}
                </section>
            </main>
        </div>
    </div>
</section>
@endsection
