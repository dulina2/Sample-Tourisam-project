@extends('layouts.tourism')

@section('title', 'System Settings - Admin Dashboard')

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
                    <a class="nav-link" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link" href="{{ route('admin.packages') }}">Packages</a>
                    <a class="nav-link active" href="{{ route('admin.settings') }}">Settings</a>
                </nav>
            </aside>
            <main class="col-xl-10 dashboard-main">
                <div class="dashboard-topbar">
                    <div>
                        <span class="eyebrow">System Settings</span>
                        <h1>Platform Configuration</h1>
                    </div>
                </div>

                <section class="content-panel">
                    <h2>General Settings</h2>
                    <form method="POST" action="{{ route('admin.settings.update') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" class="form-control" value="Ceylon Compass">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Support Email</label>
                            <input type="email" class="form-control" value="support@ceyloncompass.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Default Currency</label>
                            <select class="form-select">
                                <option value="USD">USD ($)</option>
                                <option value="LKR">LKR (Rs)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-accent">Save Settings</button>
                    </form>
                </section>
            </main>
        </div>
    </div>
</section>
@endsection
