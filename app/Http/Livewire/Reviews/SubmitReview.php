<?php

namespace App\Http\Livewire\Reviews;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Review;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SubmitReview extends Component
{
    use WithFileUploads;

    public $packageId;
    public $bookingId;
    public $rating = 5;
    public $valueRating;
    public $serviceRating;
    public $cleanlinessRating;
    public $locationRating;
    public $comment = '';
    public $photos = [];
    public $isVerified = false;
    public $showSuccessMessage = false;
    public $errorMessage = '';

    protected $rules = [
        'rating' => 'required|integer|min:1|max:5',
        'valueRating' => 'nullable|integer|min:1|max:5',
        'serviceRating' => 'nullable|integer|min:1|max:5',
        'cleanlinessRating' => 'nullable|integer|min:1|max:5',
        'locationRating' => 'nullable|integer|min:1|max:5',
        'comment' => 'required|string|min:10|max:2000',
        'photos' => 'nullable|array|max:5',
        'photos.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
    ];

    public function mount($packageId, $bookingId = null)
    {
        $this->packageId = $packageId;
        $this->bookingId = $bookingId;

        // Check if user has a verified booking
        if ($bookingId) {
            $booking = Booking::where('id', $bookingId)
                ->where('user_id', Auth::id())
                ->where('package_id', $packageId)
                ->where('status', 'confirmed')
                ->first();

            if ($booking) {
                $this->isVerified = true;
            }
        }

        // Check if user already reviewed
        $existingReview = Review::where('user_id', Auth::id())
            ->where('package_id', $packageId)
            ->first();

        if ($existingReview) {
            $this->rating = $existingReview->rating;
            $this->valueRating = $existingReview->value_rating;
            $this->serviceRating = $existingReview->service_rating;
            $this->cleanlinessRating = $existingReview->cleanliness_rating;
            $this->locationRating = $existingReview->location_rating;
            $this->comment = $existingReview->comment;
        }
    }

    public function submitReview()
    {
        $this->validate();

        try {
            $response = \Http::withToken(session('token'))->post(route('api.reviews.store'), [
                'package_id' => $this->packageId,
                'booking_id' => $this->bookingId,
                'rating' => $this->rating,
                'value_rating' => $this->valueRating,
                'service_rating' => $this->serviceRating,
                'cleanliness_rating' => $this->cleanlinessRating,
                'location_rating' => $this->locationRating,
                'comment' => $this->comment,
                'photos' => $this->photos,
            ]);

            if ($response->successful()) {
                $this->showSuccessMessage = true;
                $this->errorMessage = '';
                
                // Reset form
                $this->comment = '';
                $this->photos = [];
                $this->valueRating = null;
                $this->serviceRating = null;
                $this->cleanlinessRating = null;
                $this->locationRating = null;
                
                $this->dispatch('review-submitted');
            } else {
                $this->errorMessage = $response->json('message', 'Failed to submit review');
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred while submitting your review.';
        }
    }

    public function removePhoto($index)
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function setRating($rating)
    {
        $this->rating = $rating;
    }

    public function render()
    {
        return view('livewire.reviews.submit-review');
    }
}
