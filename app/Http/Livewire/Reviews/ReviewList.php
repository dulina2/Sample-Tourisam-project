<?php

namespace App\Http\Livewire\Reviews;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;

class ReviewList extends Component
{
    use WithPagination;

    public $packageId;
    public $verifiedOnly = false;
    public $selectedSentiment = 'all';
    public $minRating = null;
    public $sortBy = 'newest';
    public $perPage = 10;

    protected $queryString = [
        'verifiedOnly' => ['except' => false],
        'selectedSentiment' => ['except' => 'all'],
        'minRating' => ['except' => null],
        'sortBy' => ['except' => 'newest'],
    ];

    public function mount($packageId)
    {
        $this->packageId = $packageId;
    }

    public function updatedVerifiedOnly()
    {
        $this->resetPage();
    }

    public function updatedSelectedSentiment()
    {
        $this->resetPage();
    }

    public function updatedMinRating()
    {
        $this->resetPage();
    }

    public function updatedSortBy()
    {
        $this->resetPage();
    }

    public function vote($reviewId, $voteType)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        try {
            $response = \Http::withToken(session('token'))->post(route('api.reviews.vote', $reviewId), [
                'vote_type' => $voteType,
            ]);

            if ($response->successful()) {
                $this->dispatch('vote-cast');
            }
        } catch (\Exception $e) {
            $this->dispatch('notification', ['message' => 'Failed to record vote', 'type' => 'error']);
        }
    }

    public function getReviewsProperty()
    {
        $query = Review::with(['user', 'photos', 'votes'])
            ->where('package_id', $this->packageId)
            ->where('status', 'approved');

        if ($this->verifiedOnly) {
            $query->where('is_verified_purchase', true);
        }

        if ($this->selectedSentiment !== 'all') {
            $query->where('sentiment_label', $this->selectedSentiment);
        }

        if ($this->minRating) {
            $query->where('rating', '>=', $this->minRating);
        }

        switch ($this->sortBy) {
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'highest':
                $query->orderBy('rating', 'desc');
                break;
            case 'lowest':
                $query->orderBy('rating', 'asc');
                break;
            case 'helpful':
                $query->orderBy('helpful_count', 'desc');
                break;
        }

        return $query->paginate($this->perPage);
    }

    public function render()
    {
        return view('livewire.reviews.review-list', [
            'reviews' => $this->reviews,
        ]);
    }
}
