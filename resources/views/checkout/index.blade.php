@extends('layouts.tourism')

@section('title', 'Checkout - Ceylon Compass')

@section('content')
<section class="page-hero checkout-hero">
    <div class="container" data-animate>
        <span class="eyebrow text-white-75">Secure checkout</span>
        <h1>Confirm your Sri Lanka escape.</h1>
        <p>Traveler details, optional comforts, payment, and final review in one calm flow.</p>
    </div>
</section>

<section class="section-pad" x-data="checkoutFlow()">
    <div class="container">
        <div class="checkout-progress mb-5" data-animate>
            <template x-for="(label, index) in steps" :key="label">
                <button type="button" :class="{ active: step === index + 1, done: step > index + 1 }" @click="step = index + 1">
                    <span x-text="index + 1"></span>
                    <strong x-text="label"></strong>
                </button>
            </template>
        </div>

        <div class="row g-5">
            <div class="col-lg-8">
                <div class="content-panel" data-animate>
                    <div x-show="step === 1">
                        <h2>Traveler details</h2>
                        <div class="row g-3 mt-2">
                            <div class="col-md-6"><label class="form-label">First name</label><input class="form-control" placeholder="Amara"></div>
                            <div class="col-md-6"><label class="form-label">Last name</label><input class="form-control" placeholder="Perera"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="amara@example.com"></div>
                            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" placeholder="+94 77 000 0000"></div>
                            <div class="col-12"><label class="form-label">Special requests</label><textarea class="form-control" rows="4" placeholder="Dietary needs, accessibility, arrival details"></textarea></div>
                        </div>
                    </div>

                    <div x-show="step === 2">
                        <h2>Add-ons</h2>
                        <div class="row g-3 mt-2">
                            <template x-for="addon in addons" :key="addon.name">
                                <div class="col-md-6">
                                    <label class="addon-card" :class="{ active: selectedAddons.includes(addon.name) }">
                                        <input class="form-check-input" type="checkbox" :value="addon.name" x-model="selectedAddons">
                                        <span>
                                            <strong x-text="addon.name"></strong>
                                            <small x-text="addon.description"></small>
                                        </span>
                                        <b x-text="'$' + addon.price"></b>
                                    </label>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="step === 3">
                        <h2>Payment</h2>
                        <div class="stripe-placeholder mt-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <strong>Stripe Elements placeholder</strong>
                                <span class="badge text-bg-success">Test mode</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-12"><input class="form-control" placeholder="4242 4242 4242 4242"></div>
                                <div class="col-md-6"><input class="form-control" placeholder="MM / YY"></div>
                                <div class="col-md-6"><input class="form-control" placeholder="CVC"></div>
                            </div>
                        </div>
                    </div>

                    <div x-show="step === 4">
                        <h2>Review order</h2>
                        <div class="alert alert-info mt-3">Your booking request will be sent to the vendor after payment authorization.</div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between"><span>Package</span><strong>Sigiriya Sunrise & Cultural Triangle</strong></li>
                            <li class="list-group-item d-flex justify-content-between"><span>Travelers</span><strong>2</strong></li>
                            <li class="list-group-item d-flex justify-content-between"><span>Add-ons</span><strong x-text="selectedAddons.length"></strong></li>
                        </ul>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button class="btn btn-outline-primary" type="button" @click="step = Math.max(1, step - 1)" :disabled="step === 1">Back</button>
                        <button class="btn btn-accent" type="button" @click="step < 4 ? step++ : complete = true" x-text="step < 4 ? 'Continue' : 'Place order'"></button>
                    </div>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="booking-card sticky-lg-top" data-animate>
                    <h2 class="h4">Order summary</h2>
                    <div class="summary-package">
                        <img src="https://images.unsplash.com/photo-1588598198321-9735fd52455b?auto=format&fit=crop&w=500&q=80" alt="Sigiriya">
                        <div>
                            <strong>Sigiriya Sunrise & Cultural Triangle</strong>
                            <span>4 days · 2 travelers</span>
                        </div>
                    </div>
                    <div class="price-lines mt-4">
                        <div><span>Package</span><strong>$840</strong></div>
                        <template x-for="addon in activeAddons" :key="addon.name">
                            <div><span x-text="addon.name"></span><strong x-text="'$' + addon.price"></strong></div>
                        </template>
                        <div><span>Taxes and fees</span><strong>$42</strong></div>
                        <div class="total"><span>Total</span><strong x-text="'$' + total"></strong></div>
                    </div>
                    <div class="alert alert-success mt-4 mb-0" x-show="complete">Order placed successfully. Confirmation email queued.</div>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
