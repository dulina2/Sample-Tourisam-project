@extends('layouts.tourism')

@section('title', 'Packages Management - Admin Dashboard')

@section('content')
<section class="dashboard-shell">
    <div class="container-fluid">
        <div class="row g-0">
            <aside class="col-xl-2 dashboard-sidebar">
                <a href="{{ route('home') }}" class="dashboard-brand">Admin Control</a>
                <nav class="nav flex-column">
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link active" href="{{ route('admin.packages') }}">Packages</a>
                    <a class="nav-link" href="{{ route('admin.bookings') }}">Bookings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar">
                    <div>
                        <span class="eyebrow">Package Management</span>
                        <h1>All Packages</h1>
                    </div>
                </div>

                <section class="content-panel">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Destination</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($packages->count() > 0)
                                    @foreach($packages as $package)
                                        <tr>
                                            <td><strong>{{ $package->title }}</strong></td>
                                            <td>{{ $package->destination->name ?? 'N/A' }}</td>
                                            <td>${{ $package->price }}</td>
                                            <td><span class="badge text-bg-success">Active</span></td>
                                            <td>
                                                <a href="#" class="btn btn-sm btn-outline-primary">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="5" class="text-center">No packages found</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    {{ $packages->links() }}
                </section>
            </main>
        </div>
    </div>
</section>
@endsection
