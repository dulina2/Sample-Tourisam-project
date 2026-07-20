@extends('layouts.tourism')

@section('title', 'Sigiriya Sunrise & Cultural Triangle - Ceylon Compass')

@section('content')
@php
    $gallery = [
        'https://images.unsplash.com/photo-1588598198321-9735fd52455b?auto=format&fit=crop&w=1200&q=80',
        'https://images.unsplash.com/photo-1546708973-b339540b5162?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1564501049412-61c2a3083791?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&q=80',
    ];
@endphp

<section class="detail-hero">
    <div class="container">
        <div class="row align-items-end g-4">
            <div class="col-lg-8" data-animate>
                <span class="eyebrow text-white-75">4 days · Culture · 4.9 rating</span>
                <h1>Sigiriya Sunrise & Cultural Triangle</h1>
                <p>Ancient kingdoms, temple caves, boutique stays, and a local guide who knows the quiet corners.</p>
            </div>
            <div class="col-lg-4 text-lg-end" data-animate>
                <a href="{{ route('checkout.index') }}" class="btn btn-accent btn-lg">Reserve from $420</a>
            </div>
        </div>
    </div>
</section>

<section class="section-pad" x-data="bookingWidget(420)">
    <div class="container">
        <div class="gallery-grid mb-5" data-animate>
            @foreach($gallery as $index => $image)
                <button type="button" class="gallery-tile {{ $index === 0 ? 'featured' : '' }}" data-bs-toggle="modal" data-bs-target="#lightboxModal" data-image="{{ $image }}">
                    <img src="{{ $image }}" alt="Sri Lanka package image {{ $index + 1 }}">
                </button>
            @endforeach
        </div>

        <div class="row g-5">
            <div class="col-lg-8">
                <div class="content-panel mb-4" data-animate>
                    <h2>Trip highlights</h2>
                    <div class="row g-3">
                        @foreach(['Private sunrise climb at Sigiriya', 'Dambulla cave temple storytelling', 'Polonnaruwa cycling loop', 'Local lunch and village canoe ride'] as $highlight)
                            <div class="col-md-6"><div class="check-item">{{ $highlight }}</div></div>
                        @endforeach
                    </div>
                </div>

                <div class="content-panel mb-4" data-animate>
                    <ul class="nav nav-pills tab-pills mb-4" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#overview" type="button">Overview</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#itinerary" type="button">Itinerary</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#included" type="button">Included</button></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="overview">
                            <p>This route is designed for travelers who want Sri Lanka's cultural icons without feeling rushed. Expect early starts, shaded afternoon pacing, and handpicked food stops.</p>
                        </div>
                        <div class="tab-pane fade" id="itinerary">
                            <div class="accordion" id="itineraryAccordion">
                                @foreach(['Arrival in Habarana', 'Sigiriya and village trail', 'Dambulla and spice garden', 'Polonnaruwa cycling'] as $day => $title)
                                    <div class="accordion-item">
                                        <h3 class="accordion-header"><button class="accordion-button {{ $day ? 'collapsed' : '' }}" data-bs-toggle="collapse" data-bs-target="#day{{ $day }}" type="button">Day {{ $day + 1 }} · {{ $title }}</button></h3>
                                        <div id="day{{ $day }}" class="accordion-collapse collapse {{ $day ? '' : 'show' }}" data-bs-parent="#itineraryAccordion">
                                            <div class="accordion-body">Guided experiences, flexible breaks, local meals, and transport are coordinated by your vendor host.</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="tab-pane fade" id="included">
                            <div class="row g-3">
                                @foreach(['Boutique accommodation', 'Daily breakfast', 'Private transport', 'Licensed guide', 'Entry coordination', 'Travel support'] as $item)
                                    <div class="col-md-6"><div class="check-item">{{ $item }}</div></div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="content-panel mb-4" data-animate>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Location</h2>
                        <span class="text-muted">Sigiriya, Sri Lanka</span>
                    </div>
                    <div class="map-placeholder">
                        <div>
                            <strong>Interactive map placeholder</strong>
                            <p>Connect Google Maps or Leaflet here using package latitude and longitude.</p>
                        </div>
                    </div>
                </div>

                <div class="content-panel" data-animate>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <div>
                            <h2 class="mb-1">Reviews</h2>
                            <p class="text-muted mb-0">Sentiment summary from recent verified travelers.</p>
                        </div>
                        <span class="sentiment-badge">92% positive</span>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><div class="sentiment-card positive">Kind guides<br><strong>48 mentions</strong></div></div>
                        <div class="col-md-4"><div class="sentiment-card neutral">Early starts<br><strong>12 mentions</strong></div></div>
                        <div class="col-md-4"><div class="sentiment-card positive">Great pacing<br><strong>31 mentions</strong></div></div>
                    </div>
                    <div class="review-item">
                        <strong>Amara P.</strong>
                        <p>The sunrise climb was organized beautifully. The afternoon rest made the whole trip feel thoughtful.</p>
                    </div>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="booking-card sticky-lg-top" data-animate>
                    <h2 class="h4">Book this package</h2>
                    <label class="form-label mt-3">Travel date</label>
                    <input class="form-control" type="date" x-model="date">
                    <label class="form-label mt-3">Travelers</label>
                    <div class="input-group">
                        <button class="btn btn-outline-primary" type="button" @click="travelers = Math.max(1, travelers - 1)">-</button>
                        <input class="form-control text-center" x-model.number="travelers" type="number" min="1">
                        <button class="btn btn-outline-primary" type="button" @click="travelers++">+</button>
                    </div>
                    <div class="price-lines mt-4">
                        <div><span>Base price</span><strong>$420</strong></div>
                        <div><span>Travelers</span><strong x-text="travelers"></strong></div>
                        <div><span>Service fee</span><strong>$24</strong></div>
                        <div class="total"><span>Total</span><strong x-text="'$' + total"></strong></div>
                    </div>
                    <a class="btn btn-accent w-100 mt-4" href="{{ route('checkout.index') }}">Continue to checkout</a>
                </div>
            </aside>
        </div>

        <div class="mt-5" data-animate>
            <div class="section-heading">
                <span class="eyebrow">You might also like</span>
                <h2>Recommended next</h2>
            </div>
            <div class="row g-4">
                @foreach(['Ella Highlands Rail Escape', 'Kandy Wellness & Tea Trails', 'Yala Wildlife Weekend'] as $title)
                    <div class="col-md-4">
                        <div class="mini-rec">
                            <span class="rating-pill">4.8</span>
                            <h3>{{ $title }}</h3>
                            <a href="{{ route('packages.public.show') }}">View package</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content bg-transparent border-0">
                    <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" aria-label="Close"></button>
                    <img class="lightbox-img" src="{{ $gallery[0] }}" alt="Expanded package image">
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
