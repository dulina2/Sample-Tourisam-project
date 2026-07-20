# Hybrid Recommendation System Setup Guide

A comprehensive recommendation system combining content-based filtering, collaborative filtering, and OpenAI GPT for personalized travel package recommendations.

## Architecture Overview

The system consists of three main components:

1. **Python FastAPI Microservice** - ML recommendation engine
2. **Laravel Backend** - API integration, caching, and business logic
3. **Frontend Components** - Blade components for displaying recommendations

## Features Implemented

### Algorithms
- **Content-Based Filtering**: Analyzes package attributes (destination, price, duration, activities)
- **Collaborative Filtering**: User-based and item-based recommendations
- **OpenAI Enhancement**: Natural language preference understanding and personalized explanations
- **Hybrid Approach**: Combines all algorithms with weighted scoring

### System Features
- Real-time recommendations on homepage and package pages
- "Similar packages" on package detail pages
- "Trending now" based on recent bookings
- "Hidden gems" for adventurous travelers
- Personalized email digests (weekly)
- A/B testing framework for algorithm comparison
- Comprehensive caching layer
- Batch processing with scheduled jobs

## Database Schema

### New Tables Created
- `user_recommendations` - Stores personalized recommendations for users
- `package_similarity` - Pre-calculated similarity scores between packages
- `user_preferences` - User preference profiles
- `recommendation_logs` - Performance tracking and analytics
- `ab_test_experiments` - A/B test experiment definitions
- `ab_test_variants` - A/B test variant configurations
- `ab_test_assignments` - User assignments to A/B test groups

## Installation Steps

### 1. Run Database Migrations

```bash
php artisan migrate
```

This will create all the necessary tables for the recommendation system.

### 2. Set Up Python Microservice

Navigate to the recommendation engine directory:

```bash
cd recommendation_engine
```

Install Python dependencies:

```bash
pip install -r requirements.txt
```

Configure environment variables:

```bash
cp .env.example .env
```

Edit `.env` with your settings:

```env
DATABASE_URL=mysql+pymysql://root:password@localhost:3306/tourism_system
REDIS_URL=redis://localhost:6379/0
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_MODEL=gpt-4-turbo-preview
API_HOST=0.0.0.0
API_PORT=8000
```

Start the FastAPI server:

```bash
python main.py
```

Or use uvicorn directly:

```bash
uvicorn main:app --host 0.0.0.0 --port 8000 --reload
```

### 3. Configure Laravel

Add these environment variables to your Laravel `.env` file:

```env
RECOMMENDATION_API_URL=http://localhost:8000
RECOMMENDATION_CACHE_TTL=3600
RECOMMENDATION_USE_CACHE=true
RECOMMENDATION_TIMEOUT=10
```

### 4. Update Laravel Routes

The API routes have been automatically added to `routes/api.php`. No additional configuration needed.

## Usage

### API Endpoints

#### Get User Recommendations
```http
GET /api/recommendations
Authorization: Bearer {token}
```

Query parameters:
- `algorithm`: content_based, collaborative, hybrid (default: hybrid)
- `limit`: Number of recommendations (default: 10, max: 50)
- `request_type`: homepage, package_page, email (default: homepage)
- `force_refresh`: Force cache refresh (default: false)

#### Get Similar Packages
```http
GET /api/recommendations/similar/{packageId}
Authorization: Bearer {token}
```

#### Get Trending Packages
```http
GET /api/recommendations/trending
Authorization: Bearer {token}
```

#### Track Recommendation Click
```http
POST /api/recommendations/click
Authorization: Bearer {token}
Content-Type: application/json

{
  "package_id": 123
}
```

#### Track Recommendation Booking
```http
POST /api/recommendations/booking
Authorization: Bearer {token}
Content-Type: application/json

{
  "package_id": 123
}
```

#### User Preferences
```http
GET /api/recommendations/preferences
PUT /api/recommendations/preferences
POST /api/recommendations/preferences/extract
Authorization: Bearer {token}
```

### Frontend Components

#### Recommendation Section
```blade
<x-recommendations-section 
    title="Recommended for You" 
    type="personal" 
    :limit="4" 
/>
```

Types available:
- `personal` - Personalized recommendations for user
- `similar` - Similar packages (requires packageId)
- `trending` - Trending packages

#### Hidden Gems
```blade
<x-hidden-gems :limit="6" />
```

#### Preference Form
```blade
<x-preference-form :userId="$user->id" />
```

### Scheduled Jobs

The system includes several scheduled commands:

```bash
# Generate recommendations for all users (daily at 2 AM)
php artisan recommendations:generate

# Clean up expired recommendations (daily at 3 AM)
php artisan recommendations:cleanup

# Update user preferences from booking history (weekly on Sundays at 1 AM)
php artisan recommendations:update-preferences

# Calculate package similarities (weekly on Sundays at 4 AM)
php artisan recommendations:calculate-similarities

# Send recommendation digests (weekly on Mondays at 9 AM)
php artisan recommendations:send-digests --type=weekly --limit=5
```

### Manual Commands

You can also run these commands manually:

```bash
# Generate recommendations with custom settings
php artisan recommendations:generate --algorithm=hybrid --limit=10 --batch-size=100

# Send digest emails (dry run)
php artisan recommendations:send-digests --type=weekly --limit=5 --dry-run
```

## A/B Testing

### Creating an Experiment

Use the admin interface at `/admin/ab-tests` or use the API:

```http
POST /api/admin/ab-tests
Authorization: Bearer {admin_token}
Content-Type: application/json

{
  "name": "Algorithm Comparison Test",
  "description": "Test hybrid vs content-based algorithms",
  "sample_size": 1000,
  "variants": [
    {
      "name": "Control",
      "traffic_percentage": 50,
      "algorithm_config": {
        "algorithm": "hybrid"
      }
    },
    {
      "name": "Variant A",
      "traffic_percentage": 50,
      "algorithm_config": {
        "algorithm": "content_based"
      }
    }
  ]
}
```

### Managing Experiments

```http
# Start experiment
POST /api/admin/ab-tests/{id}/start

# Pause experiment
POST /api/admin/ab-tests/{id}/pause

# Complete experiment
POST /api/admin/ab-tests/{id}/complete

# View results
GET /api/admin/ab-tests/{id}/results
```

## Performance Optimization

### Caching Strategy

- Recommendations are cached for 1 hour (configurable)
- Trending packages have shorter cache time (30 minutes)
- Similar packages are cached per package
- User preferences are cached locally

### Batch Processing

- Recommendations are generated nightly for all users
- Similarity calculations run weekly
- Preference updates run weekly
- Email digests are sent weekly

### Database Indexes

All tables include appropriate indexes for:
- User-based queries
- Package-based queries
- Algorithm filtering
- Expiration tracking
- A/B test assignments

## Monitoring and Analytics

### Recommendation Logs

The system automatically logs:
- Algorithm performance
- Click-through rates
- Conversion rates
- Generation time
- A/B test group assignments

### Viewing Statistics

```bash
# Get batch processing status
php artisan recommendations:status
```

Or via API:
```http
GET /api/recommendations/batch/status
Authorization: Bearer {admin_token}
```

## Troubleshooting

### Python Service Not Responding

Check if the FastAPI service is running:
```bash
curl http://localhost:8000/api/health
```

### Recommendations Not Showing

1. Check the Laravel logs: `php artisan log:tail`
2. Verify the Python service is accessible
3. Check cache settings in `.env`
4. Ensure user has booking history for collaborative filtering

### Email Digests Not Sending

1. Verify mail configuration in `.env`
2. Check user email verification status
3. Ensure users have preferences set
4. Test with dry-run mode first

## OpenAI Integration

The system uses OpenAI GPT for:
- Natural language preference extraction
- Personalized recommendation explanations
- Email digest content generation

To use OpenAI features:
1. Set `OPENAI_API_KEY` in Python service `.env`
2. Ensure you have sufficient API credits
3. The system will gracefully fallback if OpenAI is unavailable

## Security Considerations

- All API endpoints require authentication
- Admin endpoints require additional authorization
- User preferences are stored securely
- A/B test assignments are tracked per user
- Rate limiting is applied to API calls

## Future Enhancements

Potential improvements:
- Real-time streaming recommendations
- Advanced ML models (deep learning)
- Multi-arm bandit for A/B testing
- Image-based similarity search
- Seasonal preference adjustments
- Social proof integration

## Support

For issues or questions:
1. Check Laravel logs in `storage/logs`
2. Check Python service logs
3. Verify database connections
4. Review API responses in browser DevTools

## License

This recommendation system is part of the Tourism System project.
