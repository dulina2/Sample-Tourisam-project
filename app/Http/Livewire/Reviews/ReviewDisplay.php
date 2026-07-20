<?php

namespace App\Http\Livewire\Reviews;

use Livewire\Component;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;

class ReviewDisplay extends Component
{
    public $reviewId;
    public $showVendorResponseForm = false;
    public $vendorResponse = '';
    public $responseSuggestions = [];
    public $showSuggestions = false;

    protected $rules = [
        'vendorResponse' => 'required|string|min:10|max:1000',
    ];

    public function mount($reviewId)
    {
        $this->reviewId = $reviewId;
    }

    public function getReviewProperty()
    {
        return Review::with(['user', 'photos', 'package'])->findOrFail($this->reviewId);
    }

    public function toggleVendorResponseForm()
    {
        $this->showVendorResponseForm = !$this->showVendorResponseForm;
    }

    public function submitVendorResponse()
    {
        $this->validate();

        try {
            $response = \Http::withToken(session('token'))->post(
                route('api.reviews.vendor-response', $this->reviewId),
                ['response' => $this->vendorResponse]
            );

            if ($response->successful()) {
                $this->showVendorResponseForm = false;
                $this->vendorResponse = '';
                $this->dispatch('response-added');
                $this->dispatch('notification', ['message' => 'Response added successfully', 'type' => 'success']);
            } else {
                $this->dispatch('notification', ['message' => 'Failed to add response', 'type' => 'error']);
            }
        } catch (\Exception $e) {
            $this->dispatch('notification', ['message' => 'An error occurred', 'type' => 'error']);
        }
    }

    public function loadResponseSuggestions()
    {
        try {
            $response = \Http::withToken(session('token'))->get(
                route('api.reviews.response-suggestions', $this->reviewId)
            );

            if ($response->successful()) {
                $this->responseSuggestions = $response->json('suggestions', []);
                $this->showSuggestions = true;
            }
        } catch (\Exception $e) {
            $this->dispatch('notification', ['message' => 'Failed to load suggestions', 'type' => 'error']);
        }
    }

    public function useSuggestion($suggestion)
    {
        $this->vendorResponse = $suggestion;
        $this->showSuggestions = false;
    }

    public function vote($voteType)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        try {
            $response = \Http::withToken(session('token'))->post(
                route('api.reviews.vote', $this->reviewId),
                ['vote_type' => $voteType]
            );

            if ($response->successful()) {
                $this->dispatch('vote-cast');
            }
        } catch (\Exception $e) {
            $this->dispatch('notification', ['message' => 'Failed to record vote', 'type' => 'error']);
        }
    }

    public function render()
    {
        return view('livewire.reviews.review-display', [
            'review' => $this->review,
            'isVendor' => Auth::check() && $this->review->package->vendor_id === Auth::id(),
        ]);
    }
}
