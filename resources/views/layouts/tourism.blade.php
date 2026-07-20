<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ceylon Compass - Smart Tourism Platform')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="tourism-shell">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top tourism-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                <span class="brand-mark">CC</span>
                <span>Ceylon Compass</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#tourismNav" aria-controls="tourismNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="tourismNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('packages.public.index') }}">Packages</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('checkout.index') }}">Checkout</a></li>
                    @auth
                        @php $role = auth()->user()->role ?? null; @endphp
                        <li class="nav-item">
                            <a class="nav-link" href="{{ $role === 'Admin' ? route('admin.dashboard') : ($role === 'Vendor' ? route('vendor.dashboard') : route('customer.dashboard')) }}">Dashboard</a>
                        </li>
                    @else
                        <li class="nav-item"><a class="btn btn-outline-primary btn-sm px-3" href="{{ route('login') }}">Sign in</a></li>
                        <li class="nav-item"><a class="btn btn-accent btn-sm px-3" href="{{ route('register') }}">Sign up</a></li>
                    @endauth
                    <li class="nav-item"><a class="btn btn-accent btn-sm px-3" href="{{ route('packages.public.index') }}">Plan Trip</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="footer-band">
        <div class="container py-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <h2 class="h4 mb-2">Ceylon Compass</h2>
                    <p class="mb-0 text-white-50">AI-assisted travel planning, verified Sri Lankan vendors, secure checkout, and memorable journeys from coast to highlands.</p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <a href="{{ route('packages.public.index') }}" class="btn btn-light me-2">Explore packages</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-light">Join platform</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
