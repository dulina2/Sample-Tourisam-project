# Intelligent Review System with AI Sentiment Analysis

## Overview
This document describes the complete intelligent review system with AI sentiment analysis that has been implemented for the tourism platform.

## Features Implemented

### 1. Post-Booking Review System
- Only verified purchasers can review (linked to booking_id)
- Users can only review a package once
- Verified purchase badge displayed on reviews

### 2. Comprehensive Rating System
- **Overall Rating**: 1-5 star scale
- **Individual Aspect Ratings**:
  - Value for Money (1-5)
  - Service Quality (1-5)
  - Cleanliness (1-5)
  - Location (1-5)

### 3. Photo Upload for Reviews
- Upload up to 5 photos per review (max 5MB each)
- Drag-and-drop support
- Photo gallery display
- Additional photo upload after submission (max 10 total)

### 4. Vendor Response System
- Vendors can respond to reviews publicly
- Response timestamp tracking
- AI-generated response suggestions
- Response rate and time metrics

### 5. Helpful Votes
- Users can vote reviews as "helpful" or "not helpful"
- Vote counts displayed
- One vote per user per review
- Vote change support

### 6. AI Sentiment Analysis (OpenAI Integration)
- **Automatic Classification**: Positive/Neutral/Negative
- **Sentiment Score**: 0.0 to 1.0 confidence score
- **Key Phrase Extraction**: Extracts 3-5 key phrases from reviews
- **Content Moderation**: Automatically flags inappropriate content
- **Sentiment Labels**: Displayed as colored badges on reviews

### 7. AI Review Summary Generation
- **Overall Summary**: AI-generated summary of all reviews (e.g., "85% of guests loved the sunset view")
- **Common Praises**: Extracts most mentioned positive aspects
- **Common Complaints**: Extracts most mentioned negative aspects
- **Response Suggestions**: AI-generated suggestions for vendor responses

### 8. Review Analytics Dashboard
- **Average Rating Trend**: Visual chart showing rating changes over time
- **Sentiment Distribution**: Pie chart showing positive/neutral/negative breakdown
- **Word Cloud**: Most mentioned keywords with frequency
- **Rating Breakdown**: Distribution of 1-5 star reviews
- **Aspect Ratings**: Average scores for value, service, cleanliness, location
- **Response Metrics**: Response rate and average response time
- **Period Selection**: Filter by 7, 30, 90, or 365 days
- **Package Filtering**: View analytics for specific packages (admin/vendor)

## Database Schema

### Reviews Table
- `id`, `user_id`, `package_id`, `booking_id`
- `rating` (overall 1-5)
- `value_rating`, `service_rating`, `cleanliness_rating`, `location_rating` (individual aspects)
- `comment` (review text)
- `sentiment_score` (0.000-1.000)
- `sentiment_label` (positive/neutral/negative)
- `key_phrases` (JSON array)
- `is_flagged`, `flag_reason` (content moderation)
- `vendor_response`, `vendor_response_at`
- `helpful_count`, `not_helpful_count`
- `is_verified_purchase`, `verified_at`
- `status` (pending/approved/rejected/flagged)
- Timestamps and soft deletes

### Review Photos Table
- `id`, `review_id`, `photo_path`, `photo_url`, `sort_order`

### Review Votes Table
- `id`, `review_id`, `user_id`, `vote_type` (helpful/not_helpful)
- Unique constraint on (review_id, user_id)

## Components Created

### Models
- `Review.php` - Main review model with relationships and scopes
- `ReviewPhoto.php` - Photo model
- `ReviewVote.php` - Vote model

### Services
- `ReviewSentimentService.php` - OpenAI integration for:
  - Sentiment analysis
  - Review summary generation
  - Response suggestions
  - Keyword extraction
  - Content moderation

### Controllers
- `ReviewController.php` - Full CRUD operations:
  - Store, update, delete reviews
  - Vendor responses
  - Voting system
  - Photo management
  - Review filtering and pagination
  - Analytics endpoints
  - Admin moderation (approve/reject/flag)

### Livewire Components
- `SubmitReview.php` - Review submission form with photo upload
- `ReviewList.php` - Paginated review list with filters
- `ReviewDisplay.php` - Single review display with vendor response
- `ReviewAnalytics.php` - Analytics dashboard with charts

### Blade Templates
- `livewire/reviews/submit-review.blade.php` - Star rating form
- `livewire/reviews/review-list.blade.php` - Review list with filters
- `livewire/reviews/review-display.blade.php` - Detailed review view
- `livewire/reviews/review-analytics.blade.php` - Analytics dashboard

### JavaScript
- `public/js/review-photo-upload.js` - Drag-and-drop photo upload handler

## API Routes

### Public Routes (web.php)
- `GET /reviews/{review}` - View single review
- `GET /reviews/package/{packageId}` - Get package reviews
- `GET /reviews/package/{packageId}/summary` - Get review summary

### Authenticated API Routes (api.php)
- `POST /api/reviews` - Submit review
- `GET /api/reviews/{review}` - Get review details
- `PUT /api/reviews/{review}` - Update review
- `DELETE /api/reviews/{review}` - Delete review
- `POST /api/reviews/{review}/vendor-response` - Add vendor response
- `POST /api/reviews/{review}/vote` - Vote on review
- `GET /api/reviews/{review}/response-suggestions` - Get AI suggestions
- `POST /api/reviews/{review}/flag` - Flag review (admin)
- `POST /api/reviews/{review}/approve` - Approve review (admin)
- `POST /api/reviews/{review}/reject` - Reject review (admin)
- `POST /api/reviews/{review}/photos` - Upload photos
- `DELETE /api/reviews/{review}/photos/{photo}` - Delete photo
- `GET /api/reviews/package/{packageId}` - Get package reviews
- `GET /api/reviews/package/{packageId}/summary` - Get package summary

## Installation Steps

### 1. Run Migrations
```bash
php artisan migrate
```

This will create:
- `reviews` table (updated with new columns)
- `review_photos` table
- `review_votes` table

### 2. Configure OpenAI API
Add your OpenAI API key to `.env`:
```env
OPENAI_API_KEY=sk-your-actual-api-key
```

### 3. Include JavaScript
Add to your layout file (e.g., `resources/views/layouts/app.blade.php`):
```html
<script src="{{ asset('js/review-photo-upload.js') }}"></script>
```

### 4. Usage Examples

#### Display Review Submission Form
```blade
<livewire:reviews.submit-review :packageId="$package->id" :bookingId="$booking->id ?? null" />
```

#### Display Review List
```blade
<livewire:reviews.review-list :packageId="$package->id" />
```

#### Display Single Review
```blade
<livewire:reviews.review-display :reviewId="$review->id" />
```

#### Display Analytics Dashboard
```blade
<livewire:reviews.review-analytics :packageId="$package->id ?? null" />
```

## Features by Role

### Customers
- Submit reviews with ratings and photos
- Edit their own reviews
- Vote on reviews (helpful/not helpful)
- View reviews with filters
- Upload additional photos to their reviews

### Vendors
- Respond to customer reviews
- Get AI-generated response suggestions
- View analytics for their packages
- Track response rates and times
- See sentiment distribution

### Admins
- Moderate reviews (approve/reject/flag)
- View analytics across all packages
- Access content moderation tools
- Monitor flagged reviews

## AI Features

### Sentiment Analysis
Automatically analyzes each review submission:
- Classifies as positive/neutral/negative
- Assigns confidence score (0.0-1.0)
- Extracts key phrases (e.g., "amazing guide", "bad food")
- Flags inappropriate content

### Review Summaries
Generates comprehensive summaries:
- Overall sentiment percentage
- Common praises and complaints
- Suggested vendor responses
- Keyword extraction for word clouds

### Response Suggestions
Provides AI-generated response suggestions:
- Context-aware based on review sentiment
- Professional and empathetic tone
- Addresses specific points mentioned
- Customizable by vendor

## Analytics Dashboard Metrics

1. **Summary Cards**
   - Total reviews
   - Average rating
   - Verified reviews count
   - Response rate percentage

2. **Charts**
   - Rating trend over time (bar chart)
   - Sentiment distribution (progress bars)
   - Rating breakdown (5-star distribution)
   - Aspect ratings (radial display)

3. **AI Insights**
   - Generated review summary
   - Common praises list
   - Common complaints list
   - Response suggestions

4. **Word Cloud**
   - Most mentioned keywords
   - Frequency-based sizing
   - Color-coded display

5. **Additional Metrics**
   - Reviews with photos
   - Total helpful votes
   - Average response time

## Security Features

- **Verified Purchase Only**: Only customers with confirmed bookings can mark reviews as verified
- **Content Moderation**: Automatic flagging of inappropriate content
- **Rate Limiting**: Configurable AI endpoint rate limits
- **Authentication**: All API routes require authentication
- **Authorization**: Role-based access control for admin functions
- **Validation**: Comprehensive input validation on all endpoints

## Performance Considerations

- **Pagination**: Review lists are paginated (default 10 per page)
- **Caching**: Consider caching analytics data for better performance
- **Indexing**: Database indexes on frequently queried columns
- **Lazy Loading**: Photos loaded on demand
- **AI Rate Limits**: Configurable to prevent API abuse

## Future Enhancements

Potential features to add:
- Review comments/replies
- Review editing history
- Multi-language support for AI analysis
- Advanced filtering options
- Review export functionality
- Email notifications for vendor responses
- Review verification badges
- Featured reviews section
- Review comparison tool

## Troubleshooting

### OpenAI API Errors
- Ensure `OPENAI_API_KEY` is set in `.env`
- Check API key has sufficient credits
- Verify model name is correct (gpt-4o-mini used)

### Photo Upload Issues
- Check storage permissions in `storage/app/public/review-photos`
- Ensure `php artisan storage:link` has been run
- Verify file size limits in PHP configuration

### Migration Issues
- If `reviews` table already exists, you may need to rollback first:
  ```bash
  php artisan migrate:rollback --step=1
  php artisan migrate
  ```

## Support

For issues or questions:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Review OpenAI API documentation
3. Verify database connections
4. Check file system permissions
