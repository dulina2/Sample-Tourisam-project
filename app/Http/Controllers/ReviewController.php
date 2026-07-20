<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\ReviewVote;
use App\Models\Booking;
use App\Services\ReviewSentimentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    protected ReviewSentimentService $sentimentService;

    public function __construct(ReviewSentimentService $sentimentService)
    {
        $this->sentimentService = $sentimentService;
    }

    /**
     * Store a newly created review.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'package_id' => 'required|exists:packages,id',
            'booking_id' => 'nullable|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'value_rating' => 'nullable|integer|min:1|max:5',
            'service_rating' => 'nullable|integer|min:1|max:5',
            'cleanliness_rating' => 'nullable|integer|min:1|max:5',
            'location_rating' => 'nullable|integer|min:1|max:5',
            'comment' => 'required|string|min:10|max:2000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if user has already reviewed this package
        $existingReview = Review::where('user_id', Auth::id())
            ->where('package_id', $request->package_id)
            ->first();

        if ($existingReview) {
            return response()->json(['message' => 'You have already reviewed this package'], 400);
        }

        // Verify booking if provided
        $isVerified = false;
        if ($request->booking_id) {
            $booking = Booking::where('id', $request->booking_id)
                ->where('user_id', Auth::id())
                ->where('package_id', $request->package_id)
                ->where('status', 'confirmed')
                ->first();

            if ($booking) {
                $isVerified = true;
            }
        }

        // Analyze sentiment
        $sentimentAnalysis = $this->sentimentService->analyzeSentiment($request->comment);

        // Create review
        $review = Review::create([
            'user_id' => Auth::id(),
            'package_id' => $request->package_id,
            'booking_id' => $request->booking_id,
            'rating' => $request->rating,
            'value_rating' => $request->value_rating,
            'service_rating' => $request->service_rating,
            'cleanliness_rating' => $request->cleanliness_rating,
            'location_rating' => $request->location_rating,
            'comment' => $request->comment,
            'sentiment_score' => $sentimentAnalysis['sentiment_score'],
            'sentiment_label' => $sentimentAnalysis['sentiment_label'],
            'key_phrases' => $sentimentAnalysis['key_phrases'],
            'is_flagged' => $sentimentAnalysis['is_flagged'],
            'flag_reason' => $sentimentAnalysis['flag_reason'],
            'is_verified_purchase' => $isVerified,
            'verified_at' => $isVerified ? now() : null,
            'status' => $sentimentAnalysis['is_flagged'] ? 'flagged' : 'approved',
        ]);

        // Upload photos if provided
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $index => $photo) {
                $path = $photo->store('review-photos', 'public');
                $review->photos()->create([
                    'photo_path' => $path,
                    'photo_url' => Storage::url($path),
                    'sort_order' => $index,
                ]);
            }
        }

        return response()->json([
            'message' => 'Review submitted successfully',
            'review' => $review->load('photos'),
        ], 201);
    }

    /**
     * Display the specified review.
     */
    public function show($id)
    {
        $review = Review::with(['user', 'photos', 'votes'])
            ->where('status', 'approved')
            ->findOrFail($id);

        $userVote = null;
        if (Auth::check()) {
            $userVote = $review->getUserVote(Auth::id());
        }

        return response()->json([
            'review' => $review,
            'user_vote' => $userVote,
        ]);
    }

    /**
     * Update the specified review.
     */
    public function update(Request $request, $id)
    {
        $review = Review::where('user_id', Auth::id())->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'rating' => 'sometimes|required|integer|min:1|max:5',
            'value_rating' => 'nullable|integer|min:1|max:5',
            'service_rating' => 'nullable|integer|min:1|max:5',
            'cleanliness_rating' => 'nullable|integer|min:1|max:5',
            'location_rating' => 'nullable|integer|min:1|max:5',
            'comment' => 'sometimes|required|string|min:10|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Re-analyze sentiment if comment changed
        if ($request->has('comment')) {
            $sentimentAnalysis = $this->sentimentService->analyzeSentiment($request->comment);
            $review->sentiment_score = $sentimentAnalysis['sentiment_score'];
            $review->sentiment_label = $sentimentAnalysis['sentiment_label'];
            $review->key_phrases = $sentimentAnalysis['key_phrases'];
            $review->is_flagged = $sentimentAnalysis['is_flagged'];
            $review->flag_reason = $sentimentAnalysis['flag_reason'];
            
            if ($sentimentAnalysis['is_flagged']) {
                $review->status = 'flagged';
            }
        }

        $review->update($request->only([
            'rating',
            'value_rating',
            'service_rating',
            'cleanliness_rating',
            'location_rating',
            'comment',
        ]));

        return response()->json([
            'message' => 'Review updated successfully',
            'review' => $review,
        ]);
    }

    /**
     * Remove the specified review.
     */
    public function destroy($id)
    {
        $review = Review::where('user_id', Auth::id())->findOrFail($id);
        
        // Delete photos
        foreach ($review->photos as $photo) {
            Storage::disk('public')->delete($photo->photo_path);
        }
        
        $review->delete();

        return response()->json(['message' => 'Review deleted successfully']);
    }

    /**
     * Add vendor response to review.
     */
    public function addVendorResponse(Request $request, $id)
    {
        $review = Review::findOrFail($id);
        
        // Check if user is the vendor of the package
        if ($review->package->vendor_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'response' => 'required|string|min:10|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $review->addVendorResponse($request->response);

        return response()->json([
            'message' => 'Response added successfully',
            'review' => $review,
        ]);
    }

    /**
     * Vote on review (helpful/not helpful).
     */
    public function vote(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $review = Review::where('status', 'approved')->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'vote_type' => 'required|in:helpful,not_helpful',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if user already voted
        $existingVote = ReviewVote::where('review_id', $review->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existingVote) {
            // Update existing vote
            if ($existingVote->vote_type !== $request->vote_type) {
                // Decrement old vote count
                if ($existingVote->vote_type === 'helpful') {
                    $review->decrement('helpful_count');
                } else {
                    $review->decrement('not_helpful_count');
                }

                // Update vote
                $existingVote->vote_type = $request->vote_type;
                $existingVote->save();

                // Increment new vote count
                if ($request->vote_type === 'helpful') {
                    $review->increment('helpful_count');
                } else {
                    $review->increment('not_helpful_count');
                }
            }

            return response()->json(['message' => 'Vote updated successfully']);
        }

        // Create new vote
        ReviewVote::create([
            'review_id' => $review->id,
            'user_id' => Auth::id(),
            'vote_type' => $request->vote_type,
        ]);

        // Increment vote count
        if ($request->vote_type === 'helpful') {
            $review->incrementHelpful();
        } else {
            $review->incrementNotHelpful();
        }

        return response()->json(['message' => 'Vote recorded successfully']);
    }

    /**
     * Get reviews for a package.
     */
    public function getPackageReviews(Request $request, $packageId)
    {
        $query = Review::with(['user', 'photos'])
            ->where('package_id', $packageId)
            ->where('status', 'approved')
            ->orderBy('created_at', 'desc');

        // Filter by verified purchases
        if ($request->has('verified_only') && $request->verified_only) {
            $query->where('is_verified_purchase', true);
        }

        // Filter by sentiment
        if ($request->has('sentiment') && in_array($request->sentiment, ['positive', 'neutral', 'negative'])) {
            $query->where('sentiment_label', $request->sentiment);
        }

        // Filter by rating
        if ($request->has('min_rating')) {
            $query->where('rating', '>=', $request->min_rating);
        }

        $reviews = $query->paginate($request->per_page ?? 10);

        return response()->json($reviews);
    }

    /**
     * Get review summary for a package.
     */
    public function getPackageSummary($packageId)
    {
        $reviews = Review::where('package_id', $packageId)
            ->where('status', 'approved')
            ->get()
            ->toArray();

        $summary = $this->sentimentService->generateReviewSummary($reviews);

        // Calculate rating breakdown
        $ratingBreakdown = [
            5 => Review::where('package_id', $packageId)->where('rating', 5)->where ('status', 'approved')->count(),
            4 => Review::where('package_id', $packageId)->where('rating', 4)->where ('status', 'approved')->count(),
            3 => Review::where('package_id', $packageId)->where('rating', 3)->where ('status', 'approved')->count(),
            2 => Review::where('package_id', $packageId)->where('rating', 2)->where ('status', 'approved')->count(),
            1 => Review::where('package_id', $packageId)->where('rating', 1)->where ('status', 'approved')->count(),
        ];

        // Calculate average ratings for aspects
        $aspectRatings = [
            'value' => Review::where('package_id', $packageId)->where('status', 'approved')->whereNotNull('value_rating')->avg('value_rating'),
            'service' => Review::where('package_id', $packageId)->where('status', 'approved')->whereNotNull('service_rating')->avg('service_rating'),
            'cleanliness' => Review::where('package_id', $packageId)->where('status', 'approved')->whereNotNull('cleanliness_rating')->avg('cleanliness_rating'),
            'location' => Review::where('package_id', $packageId)->where('status', 'approved')->whereNotNull('location_rating')->avg('location_rating'),
        ];

        return response()->json([
            'summary' => $summary,
            'rating_breakdown' => $ratingBreakdown,
            'aspect_ratings' => $aspectRatings,
            'total_reviews' => count($reviews),
            'average_rating' => Review::where('package_id', $packageId)->where('status', 'approved')->avg('rating'),
        ]);
    }

    /**
     * Get response suggestions for a review.
     */
    public function getResponseSuggestions($id)
    {
        $review = Review::findOrFail($id);

        // Check if user is the vendor
        if ($review->package->vendor_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $suggestions = $this->sentimentService->generateResponseSuggestions(
            $review->comment,
            $review->sentiment_label
        );

        return response()->json(['suggestions' => $suggestions]);
    }

    /**
     * Flag a review as inappropriate.
     */
    public function flagReview(Request $request, $id)
    {
        $review = Review::findOrFail($id);

        // Only admins can flag reviews
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $review->flagReview($request->reason);

        return response()->json(['message' => 'Review flagged successfully']);
    }

    /**
     * Approve a review.
     */
    public function approveReview($id)
    {
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review = Review::findOrFail($id);
        $review->update(['status' => 'approved']);

        return response()->json(['message' => 'Review approved successfully']);
    }

    /**
     * Reject a review.
     */
    public function rejectReview($id)
    {
        if (!Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review = Review::findOrFail($id);
        $review->update(['status' => 'rejected']);

        return response()->json(['message' => 'Review rejected successfully']);
    }

    /**
     * Upload additional photos to a review.
     */
    public function uploadPhotos(Request $request, $id)
    {
        $review = Review::where('user_id', Auth::id())->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'photos' => 'required|array|max:5',
            'photos.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check total photo limit
        $currentPhotoCount = $review->photos()->count();
        if ($currentPhotoCount + count($request->photos) > 10) {
            return response()->json(['message' => 'Maximum 10 photos allowed per review'], 400);
        }

        $uploadedPhotos = [];
        foreach ($request->file('photos') as $index => $photo) {
            $path = $photo->store('review-photos', 'public');
            $reviewPhoto = $review->photos()->create([
                'photo_path' => $path,
                'photo_url' => Storage::url($path),
                'sort_order' => $currentPhotoCount + $index,
            ]);
            $uploadedPhotos[] = $reviewPhoto;
        }

        return response()->json([
            'message' => 'Photos uploaded successfully',
            'photos' => $uploadedPhotos,
        ]);
    }

    /**
     * Delete a photo from a review.
     */
    public function deletePhoto($reviewId, $photoId)
    {
        $review = Review::where('user_id', Auth::id())->findOrFail($reviewId);
        $photo = $review->photos()->findOrFail($photoId);

        Storage::disk('public')->delete($photo->photo_path);
        $photo->delete();

        return response()->json(['message' => 'Photo deleted successfully']);
    }
}
