@extends('layouts.tourism')

@section('title', 'Explore Sri Lanka Packages - Ceylon Compass')

@section('content')
@php
    $packages = collect([
        ['title' => 'Sigiriya Sunrise & Cultural Triangle', 'place' => 'Sigiriya', 'price' => 420, 'rating' => 4.9, 'days' => 4, 'category' => 'Culture', 'image' => 'https://images.unsplash.com/photo-1588598198321-9735fd52455b?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'Ella Highlands Rail Escape', 'place' => 'Ella', 'price' => 360, 'rating' => 4.8, 'days' => 5, 'category' => 'Nature', 'image' => 'https://images.unsplash.com/photo-1546708973-b339540b5162?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'South Coast Surf & Safari', 'place' => 'Mirissa', 'price' => 510, 'rating' => 4.9, 'days' => 6, 'category' => 'Adventure', 'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'Kandy Wellness & Tea Trails', 'place' => 'Kandy', 'price' => 470, 'rating' => 4.7, 'days' => 5, 'category' => 'Wellness', 'image' => 'https://images.unsplash.com/photo-1564501049412-61c2a3083791?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'Yala Wildlife Weekend', 'place' => 'Yala', 'price' => 290, 'rating' => 4.6, 'days' => 3, 'category' => 'Wildlife', 'image' => 'https://images.unsplash.com/photo-1549366021-9f761d450615?auto=format&fit=crop&w=900&q=80'],
        ['title' => 'Galle Fort Food Walk', 'place' => 'Galle', 'price' => 180, 'rating' => 4.8, 'days' => 2, 'category' => 'Food', 'image' => 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?auto=format&fit=crop&w=900&q=80'],
    ]);
@endphp

<section class="page-hero compact-hero">
    <div class="container">
        <div class="row align-items-end g-4">
            <div class="col-lg-8" data-animate>
                <span class="eyebrow text-white-75">Explore packages</span>
                <h1>Find the right Sri Lanka tour faster.</h1>
                <p>Filter by style, budget, duration, and sentiment-backed rating.</p>
            </div>
            <div class="col-lg-4" data-animate>
                <div class="search-panel">
                    <input class="form-control" placeholder="Search destinations or packages">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-pad" x-data="packageBrowser({ packages: @js($packages->values()) })">
    <div class="container">
        <div class="row g-4">
            <aside class="col-lg-3">
                <div class="filter-sidebar sticky-lg-top" data-animate>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Filters</h2>
                        <span class="badge rounded-pill text-bg-info" x-text="filtered.length + ' found'"></span>
                    </div>
                    <label class="form-label">Budget</label>
                    <input type="range" class="form-range" min="180" max="600" x-model.number="maxPrice">
                    <div class="small text-muted mb-4">Up to $<span x-text="maxPrice"></span></div>

                    <div class="accordion" id="filters">
                        <div class="accordion-item">
                            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#filterStyle">Travel style</button></h3>
                            <div id="filterStyle" class="accordion-collapse collapse show">
                                <div class="accordion-body">
                                    <template x-for="style in styles" :key="style">
                                        <label class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" :value="style" x-model="selectedStyles">
                                            <span class="form-check-label" x-text="style"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#filterDuration">Duration</button></h3>
                            <div id="filterDuration" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <button class="btn btn-sm btn-outline-primary me-2 mb-2" @click="maxDays = 3">Short</button>
                                    <button class="btn btn-sm btn-outline-primary me-2 mb-2" @click="maxDays = 5">Classic</button>
                                    <button class="btn btn-sm btn-outline-primary mb-2" @click="maxDays = 10">Extended</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-light w-100 mt-4" @click="reset()">Reset filters</button>
                </div>
            </aside>

            <div class="col-lg-9">
                <div class="listing-toolbar" data-animate>
                    <div>
                        <div class="spinner-border spinner-border-sm text-primary me-2" x-show="loading"></div>
                        <span class="text-muted">Showing personalized results</span>
                    </div>
                    <div class="d-flex gap-2">
                        <select class="form-select form-select-sm" x-model="sort">
                            <option value="newest">Newest</option>
                            <option value="price">Price low-high</option>
                            <option value="rating">Rating</option>
                        </select>
                        <div class="btn-group" role="group" aria-label="View">
                            <button class="btn btn-outline-primary btn-sm" :class="{ active: view === 'grid' }" @click="view = 'grid'" data-bs-toggle="tooltip" data-bs-title="Grid view" type="button">▦</button>
                            <button class="btn btn-outline-primary btn-sm" :class="{ active: view === 'list' }" @click="view = 'list'" data-bs-toggle="tooltip" data-bs-title="List view" type="button">☰</button>
                        </div>
                    </div>
                </div>

                <div class="row g-4" :class="{ 'list-layout': view === 'list' }">
                    <template x-if="loading">
                        <template x-for="n in 3" :key="n">
                            <div class="col-md-6 col-xl-4"><div class="skeleton-card"></div></div>
                        </template>
                    </template>
                    <template x-for="item in sortedPackages" :key="item.title">
                        <div class="col-md-6 col-xl-4" :class="{ 'col-xl-12': view === 'list' }" data-animate>
                            <article class="tour-card h-100" :class="{ 'tour-card-list': view === 'list' }">
                                <img :src="item.image" :alt="item.title">
                                <div class="tour-card-body">
                                    <div class="d-flex justify-content-between gap-3">
                                        <div>
                                            <span class="tag" x-text="item.category"></span>
                                            <h3 x-text="item.title"></h3>
                                            <p x-text="item.place + ' · ' + item.days + ' days'"></p>
                                        </div>
                                        <span class="rating-pill" x-text="item.rating"></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-4">
                                        <span><strong x-text="'$' + item.price"></strong> / person</span>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-outline-primary btn-sm" @click="quickView(item)" type="button">Quick view</button>
                                            <a class="btn btn-accent btn-sm" href="{{ route('packages.public.show') }}">Open</a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </template>
                </div>

                <nav class="mt-5" aria-label="Package pagination">
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled"><span class="page-link">Previous</span></li>
                        <li class="page-item active"><span class="page-link">1</span></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">Next</a></li>
                    </ul>
                </nav>
            </div>
        </div>

        <div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0">
                    <div class="modal-body p-0" x-show="selected">
                        <div class="row g-0">
                            <div class="col-md-5"><img class="modal-img" :src="selected?.image" :alt="selected?.title"></div>
                            <div class="col-md-7 p-4">
                                <button type="button" class="btn-close float-end" data-bs-dismiss="modal" aria-label="Close"></button>
                                <span class="tag" x-text="selected?.category"></span>
                                <h2 class="h3 mt-2" x-text="selected?.title"></h2>
                                <p class="text-muted" x-text="selected?.place + ' · ' + selected?.days + ' days'"></p>
                                <p>Includes boutique stays, guided experiences, transport, and flexible activity swaps.</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="fs-4" x-text="'$' + selected?.price"></strong>
                                    <a class="btn btn-accent" href="{{ route('packages.public.show') }}">View details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
