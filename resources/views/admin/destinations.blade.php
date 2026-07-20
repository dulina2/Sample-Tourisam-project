@extends('layouts.tourism')

@section('title', 'Destinations Management - Admin Dashboard')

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
                    <a class="nav-link active" href="{{ route('admin.destinations') }}">Destinations</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar">
                    <div>
                        <span class="eyebrow">Destination Management</span>
                        <h1>All Destinations</h1>
                    </div>
                </div>

                <section class="content-panel">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Region</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($destinations->count() > 0)
                                    @foreach($destinations as $destination)
                                        <tr>
                                            <td><strong>{{ $destination->name }}</strong></td>
                                            <td>{{ $destination->region ?? 'N/A' }}</td>
                                            <td>{{ Str::limit($destination->description, 100) }}</td>
                                            <td>
                                                <a href="#" class="btn btn-sm btn-outline-primary">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center">No destinations found</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    {{ $destinations->links() }}
                </section>
            </main>
        </div>
    </div>
</section>
@endsection
