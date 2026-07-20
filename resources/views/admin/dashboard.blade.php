@extends('layouts.tourism')

@section('title', 'Admin Dashboard - Ceylon Compass')

@section('content')
@php
    $stats = $stats ?? ['total_users' => 1248, 'total_packages' => 186, 'total_bookings' => 3420, 'total_revenue' => 284500];
@endphp

<section class="dashboard-shell">
    <div class="container-fluid">
        <div class="row g-0">
            <aside class="col-xl-2 dashboard-sidebar">
                <a href="{{ route('home') }}" class="dashboard-brand">Admin Control</a>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#metrics">Metrics</a>
                    <a class="nav-link" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link" href="#content">Content</a>
                    <a class="nav-link" href="#logs">Logs</a>
                    <a class="nav-link" href="#ai">AI settings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main" x-data="{ recommendation: 55, sentiment: 25, popularity: 20 }">
                <div class="dashboard-topbar" data-animate>
                    <div>
                        <span class="eyebrow">Admin dashboard</span>
                        <h1>Platform health, safety, and AI operations.</h1>
                    </div>
                    <a href="{{ route('admin.analytics') }}" class="btn btn-accent">Open analytics</a>
                </div>

                <section id="metrics" class="row g-4 mb-4">
                    <div class="col-md-3"><div class="metric-card"><span>Users</span><strong>{{ number_format($stats['total_users']) }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Packages</span><strong>{{ number_format($stats['total_packages']) }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Bookings</span><strong>{{ number_format($stats['total_bookings']) }}</strong></div></div>
                    <div class="col-md-3"><div class="metric-card"><span>Revenue</span><strong>${{ number_format($stats['total_revenue']) }}</strong></div></div>
                </section>

                <div class="row g-4">
                    <div class="col-xl-7">
                        <section class="content-panel mb-4" data-animate>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2>All metrics and analytics</h2>
                                <span class="badge text-bg-success">Live</span>
                            </div>
                            <canvas id="adminMetricsChart" height="180"></canvas>
                        </section>

                        <section id="users" class="content-panel mb-4" data-animate>
                            <h2>User management</h2>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                                    <tbody>
                                        @foreach([['Nimali Tours', 'Vendor', 'Pending'], ['Ravi Jay', 'Customer', 'Active'], ['Island Trails', 'Vendor', 'Flagged']] as $row)
                                            <tr>
                                                <td><strong>{{ $row[0] }}</strong><br><span class="small text-muted">joined this week</span></td>
                                                <td>{{ $row[1] }}</td>
                                                <td><span class="badge {{ $row[2] === 'Active' ? 'text-bg-success' : ($row[2] === 'Flagged' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $row[2] }}</span></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-success">Approve</button>
                                                        <button class="btn btn-outline-danger">Ban</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section id="content" class="content-panel" data-animate>
                            <h2>Content management</h2>
                            <div class="compact-row"><span>Homepage hero package rotation</span><button class="btn btn-sm btn-outline-primary">Edit</button></div>
                            <div class="compact-row"><span>Destination guide: Ella</span><span class="badge text-bg-warning">Needs review</span></div>
                            <div class="compact-row"><span>Vendor package: Lagoon Kayak Day</span><span class="badge text-bg-success">Approved</span></div>
                        </section>
                    </div>

                    <div class="col-xl-5">
                        <section id="logs" class="content-panel mb-4" data-animate>
                            <h2>System logs</h2>
                            <div class="log-list">
                                <div><span>12:03</span> Recommendation batch completed</div>
                                <div><span>12:11</span> Payment webhook verified</div>
                                <div><span>12:18</span> Vendor approval notification sent</div>
                                <div><span>12:24</span> Search index refreshed</div>
                            </div>
                        </section>

                        <section id="ai" class="content-panel" data-animate>
                            <h2>AI settings</h2>
                            <label class="form-label">Recommendation weight <strong x-text="recommendation + '%'"></strong></label>
                            <input class="form-range" type="range" min="0" max="100" x-model.number="recommendation">
                            <label class="form-label">Review sentiment weight <strong x-text="sentiment + '%'"></strong></label>
                            <input class="form-range" type="range" min="0" max="100" x-model.number="sentiment">
                            <label class="form-label">Popularity weight <strong x-text="popularity + '%'"></strong></label>
                            <input class="form-range" type="range" min="0" max="100" x-model.number="popularity">
                            <div class="api-usage mt-4">
                                <span>API usage this month</span>
                                <div class="progress"><div class="progress-bar" style="width: 64%">64%</div></div>
                            </div>
                            <button class="btn btn-accent mt-4">Save AI settings</button>
                        </section>
                    </div>
                </div>
            </main>
        </div>
    </div>
</section>
@endsection
