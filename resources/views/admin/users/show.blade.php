@extends('layouts.tourism')

@section('title', 'User Details - Admin Dashboard')

@section('content')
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
                <a href="{{ route('home') }}" class="dashboard-brand">Admin Control</a>
                <nav class="nav flex-column">
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="nav-link active" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link" href="{{ route('admin.packages') }}">Packages</a>
                    <a class="nav-link" href="{{ route('admin.bookings') }}">Bookings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar">
                    <div>
                        <span class="eyebrow">User Details</span>
                        <h1>{{ $user->name }}</h1>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary">Back to Users</a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">Edit User</a>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <section class="content-panel">
                            <h2>Profile Information</h2>
                            <p><strong>Name:</strong> {{ $user->name }}</p>
                            <p><strong>Email:</strong> {{ $user->email }}</p>
                            <p><strong>Role:</strong> {{ $user->role }}</p>
                            <p><strong>Phone:</strong> {{ $user->phone ?? 'N/A' }}</p>
                            <p><strong>Joined:</strong> {{ $user->created_at?->format('M d, Y') }}</p>
                            @if($user->role === 'Vendor')
                                <p><strong>Business Name:</strong> {{ $user->business_name ?? 'N/A' }}</p>
                                <p><strong>Business Description:</strong> {{ $user->business_description ?? 'N/A' }}</p>
                                <p><strong>Approval Status:</strong> {{ ucfirst($user->approval_status) }}</p>
                            @endif
                        </section>
                    </div>
                    <div class="col-md-6">
                        <section class="content-panel">
                            <h2>Statistics</h2>
                            <p><strong>Bookings:</strong> {{ $user->bookings->count() }}</p>
                            <p><strong>Reviews:</strong> {{ $user->reviews->count() }}</p>
                            <p><strong>Wishlist:</strong> {{ $user->wishlists->count() }}</p>
                        </section>

                        @if($user->id !== auth()->id())
                            <section class="content-panel mt-4">
                                <h2 class="text-danger">Danger Zone</h2>
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Permanently delete this user?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger">Delete User</button>
                                </form>
                            </section>
                        @endif
                    </div>
                </div>
            </main>
        </div>
    </div>
</section>
@endsection
