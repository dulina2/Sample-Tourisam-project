@extends('layouts.tourism')

@section('title', 'Ceylon Compass - AI Powered Sri Lanka Tours')

@section('content')
@php
    $featuredPackages = [
        ['title' => 'Sigiriya Sunrise & Cultural Triangle', 'place' => 'Sigiriya, Dambulla, Polonnaruwa', 'price' => 420, 'rating' => 4.9, 'days' => 4, 'image' => 'https://images.unsplash.com/photo-1588598198321-9735fd52455b?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'Ella Highlands Rail Escape', 'place' => 'Kandy, Nuwara Eliya, Ella', 'price' => 360, 'rating' => 4.8, 'days' => 5, 'image' => 'https://images.unsplash.com/photo-1546708973-b339540b5162?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'South Coast Surf & Safari', 'place' => 'Mirissa, Galle, Yala', 'price' => 510, 'rating' => 4.9, 'days' => 6, 'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=80'],
    ];
@endphp

<section class="hero-section text-white">
    <div class="hero-overlay"></div>
    <div class="container position-relative">
        <div class="row min-vh-75 align-items-center">
            <div class="col-xl-8" data-animate>
                <span class="eyebrow text-white-75">AI powered travel in Sri Lanka</span>
                <h1 class="display-3 fw-bold mt-3 mb-4">Sri Lanka journeys shaped around your pace, taste, and budget.</h1>
                <p class="lead mb-4 col-lg-9">Discover verified tours, hidden gems, local guides, smart recommendations, and secure booking in one ocean-green platform.</p>
                <form class="hero-search p-2" action="{{ route('packages.public.index') }}" method="GET">
                    <div class="row g-2 align-items-center">
                        <div class="col-md">
                            <input class="form-control form-control-lg border-0" name="q" placeholder="Where do you want to go?">
                        </div>
                        <div class="col-md-3">
                            <input class="form-control form-control-lg border-0" type="date" name="date">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-lg border-0" name="travelers">
                                <option>2 travelers</option>
                                <option>Solo</option>
                                <option>Family</option>
                                <option>Group</option>
                            </select>
                        </div>
                        <div class="col-md-auto">
                            <button class="btn btn-accent btn-lg w-100" type="submit">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="row g-4 text-center stats-strip" x-data="counterGroup()" x-init="start()">
            <div class="col-6 col-lg-3" data-animate>
                <div class="stat-card"><strong x-text="counters.customers">0</strong><span>Happy customers</span></div>
            </div>
            <div class="col-6 col-lg-3" data-animate>
                <div class="stat-card"><strong x-text="counters.tours">0</strong><span>Curated tours</span></div>
            </div>
            <div class="col-6 col-lg-3" data-animate>
                <div class="stat-card"><strong x-text="counters.destinations">0</strong><span>Destinations</span></div>
            </div>
            <div class="col-6 col-lg-3" data-animate>
                <div class="stat-card"><strong x-text="counters.vendors">0</strong><span>Verified vendors</span></div>
            </div>
        </div>
    </div>
</section>

<section class="section-pad pt-0">
    <div class="container">
        <div class="section-heading" data-animate>
            <span class="eyebrow">Featured packages</span>
            <h2>Trips travelers keep saving</h2>
        </div>
        <div class="row g-4">
            @foreach($featuredPackages as $package)
                <div class="col-md-6 col-xl-4" data-animate>
                    <article class="tour-card h-100">
                        <img src="{{ $package['image'] }}" alt="{{ $package['title'] }}">
                        <div class="tour-card-body">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <h3>{{ $package['title'] }}</h3>
                                    <p>{{ $package['place'] }}</p>
                                </div>
                                <span class="rating-pill">{{ $package['rating'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <span><strong>${{ $package['price'] }}</strong> / person</span>
                                <a href="{{ route('packages.public.show') }}" class="btn btn-outline-primary btn-sm">View</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section-pad ai-band">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5" data-animate>
                <span class="eyebrow">Personalized by AI</span>
                <h2>Recommendations that feel like a local friend planned them.</h2>
                <p>Logged-in travelers get packages ranked by interests, budget, travel dates, review sentiment, crowd level, and seasonal fit.</p>
                <a href="{{ route('register') }}" class="btn btn-light">Unlock recommendations</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach(['Tea country slow travel', 'Wildlife and wellness', 'Family beach comfort'] as $index => $item)
                        <div class="col-md-4" data-animate>
                            <div class="recommendation-card">
                                <span class="match">{{ 96 - ($index * 4) }}% match</span>
                                <h3>{{ $item }}</h3>
                                <p>Balanced for comfort, price, and authentic local moments.</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-pad" x-data="{ active: 0, items: ['Our guide adjusted the route around rain and still gave us the best Sigiriya morning.', 'The AI picks were shockingly close to what we wanted: quiet stays, food, and culture.', 'Checkout was simple, and vendor responses were fast. We felt looked after.'] }">
    <div class="container">
        <div class="section-heading text-center mx-auto" data-animate>
            <span class="eyebrow">Traveler stories</span>
            <h2>Real trips, calmer planning</h2>
        </div>
        <div class="testimonial-slider" data-animate>
            <p x-text="items[active]"></p>
            <div class="d-flex justify-content-center gap-2 mt-4">
                <template x-for="(_, index) in items" :key="index">
                    <button class="slider-dot" :class="{ active: active === index }" @click="active = index" type="button"></button>
                </template>
            </div>
        </div>
    </div>
</section>

<section class="newsletter-band section-pad">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6" data-animate>
                <span class="eyebrow">Newsletter</span>
                <h2>Fresh routes, seasonal offers, and hidden gems.</h2>
            </div>
            <div class="col-lg-6" data-animate>
                <form class="newsletter-form">
                    <input class="form-control form-control-lg" type="email" placeholder="you@example.com">
                    <button class="btn btn-accent btn-lg" type="button">Subscribe</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
