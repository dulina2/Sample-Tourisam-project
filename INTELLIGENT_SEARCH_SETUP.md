# Intelligent Search System Setup Guide

This guide will help you set up and configure the intelligent search system for your tourism platform.

## Features Overview

### 1. Natural Language Processing (NLP)
- Parse natural language queries like "Beach vacation under $500 for 4 days"
- Extract filters automatically: price, duration, location, activities, accommodation type
- Support for Sri Lankan destinations and tourism-specific terminology

### 2. Semantic Search
- OpenAI embeddings for meaning-based search
- Find packages semantically similar to queries without keyword matches
- Support for misspellings and synonyms (e.g., "Sigiriya Lion Rock" matches "Sigiriya Fortress")

### 3. Multi-Faceted Filtering
- Price slider with real-time count updates
- Duration ranges (1-3 days, 4-7 days, 7+ days)
- Destination filtering by region and city
- Activity filtering (wildlife, culture, adventure, beach)
- Accommodation type (luxury, budget, eco)
- Meal plans (full board, half board, breakfast only)

### 4. Search Analytics
- Track popular search terms
- Identify zero-result searches (inventory gaps)
- Search-to-booking conversion rate tracking
- AI-driven search suggestions based on trends

## Installation Steps

### 1. Install Dependencies

The following packages have already been installed:
- `laravel/scout` - Laravel Scout for full-text search
- `meilisearch/meilisearch-php` - Meilisearch PHP SDK

### 2. Configure Search Engine

Choose one of the following search engines:

#### Option A: Meilisearch (Recommended)

1. Install Meilisearch:
```bash
# Using Docker
docker run -d -p 7700:7700 getmeili/meilisearch

# Or download from https://www.meilisearch.com
```

2. Update your `.env` file:
```env
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://localhost:7700
MEILISEARCH_KEY=your_master_key_here
```

3. Get your Meilisearch master key:
```bash
# If using Docker, check the logs for the master key
docker logs <container_id>
```

#### Option B: Algolia

1. Create an account at https://www.algolia.com
2. Get your Application ID and Admin API Key
3. Update your `.env` file:
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_admin_api_key
```

#### Option C: Database Collection (Development Only)

For development without external services:
```env
SCOUT_DRIVER=collection
```

### 3. Configure OpenAI API

The system uses OpenAI for semantic search embeddings:

1. Get your OpenAI API key from https://platform.openai.com/api-keys
2. Update your `.env` file:
```env
OPENAI_API_KEY=sk-your-openai-api-key
```

### 4. Run Database Migrations

```bash
php artisan migrate
```

This creates the following tables:
- `search_logs` - Individual search queries and results
- `search_analytics` - Aggregated search statistics
- Updated `packages` table with search-related fields

### 5. Generate Embeddings for Existing Packages

Generate OpenAI embeddings for semantic search:

```bash
# Generate embeddings for all published packages
php artisan packages:generate-embeddings

# Generate for a specific package
php artisan packages:generate-embeddings --id=1

# Force regeneration of existing embeddings
php artisan packages:generate-embeddings --force

# Adjust batch size for large datasets
php artisan packages:generate-embeddings --batch-size=20
```

### 6. Index Packages in Scout

```bash
# Index all published packages
php artisan scout:import "App\Models\Package"

# Flush and re-index
php artisan scout:flush "App\Models\Package"
php artisan scout:import "App\Models\Package"
```

## Usage

### Frontend Search Interface

Access the search page at: `/search`

**Natural Language Examples:**
- "Beach vacation under $500 for 4 days"
- "Family-friendly tour with kids activities in Kandy"
- "Romantic getaway with spa and fine dining"
- "Wildlife safari in Yala for 2 days"
- "Cultural heritage tour in Anuradhapura"

**Features:**
- Real-time search suggestions as you type
- Auto-parsed filters displayed as tags
- Multi-faceted filtering sidebar
- "Near Me" geolocation search
- Instant results with pagination

### API Endpoints

#### Main Search
```
GET /search?query=beach vacation&page=1&per_page=12&sort_by=relevance
POST /search
Body: {
  "filters": {
    "max_price": 500,
    "duration": 4,
    "accommodation": "luxury"
  }
}
```

#### Semantic Search
```
GET /search/semantic?query=ancient rock fortress&limit=10
```

#### Search Suggestions
```
GET /search/suggestions?query=kand
```

#### Near Me Search
```
GET /search/near-me?latitude=7.2906&longitude=80.6337&radius=50
```

#### Analytics Tracking
```
POST /search/track-click
Body: { "package_id": 1, "search_query": "beach vacation" }

POST /search/track-booking
Body: { "package_id": 1, "search_query": "beach vacation" }
```

### Admin Analytics Dashboard

Access at: `/admin/search-analytics`

**Features:**
- Overview statistics (total searches, unique terms, zero results)
- Popular search terms with search counts
- Inventory gaps (zero-result searches)
- High-conversion searches
- Search trends chart (last 30 days)
- Top searched destinations
- Popular price ranges, durations, and activities
- Recent search logs
- AI-driven insights modal

**Export Data:**
- CSV export of search analytics
- Filter by date range

## Configuration

### Scout Configuration (`config/scout.php`)

The configuration includes optimized settings for the packages index:

```php
'meilisearch' => [
    'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
    'key' => env('MEILISEARCH_KEY'),
    'index-settings' => [
        'packages' => [
            'filterableAttributes' => ['price', 'discount_price', 'duration_days', 'accommodation_type', 'meal_plan', 'status', 'featured', 'destination_id'],
            'sortableAttributes' => ['price', 'discount_price', 'duration_days', 'created_at', 'views_count', 'bookings_count'],
            'searchableAttributes' => ['title', 'description', 'highlights', 'searchable_text', 'destination_name', 'destination_region'],
            'rankingRules' => ['words', 'typo', 'proximity', 'attribute', 'sort', 'exactness'],
        ],
    ],
],
```

### Caching Configuration

Search results are cached for 5 minutes (300 seconds) by default. To adjust:

In `app/Http/Controllers/SearchController.php`:
```php
$cacheKey = 'search:' . md5(json_encode([...]));
return Cache::remember($cacheKey, 300, function () {
    // Search logic
});
```

### OpenAI Embedding Configuration

In `app/Services/OpenAIEmbeddingService.php`:
```php
protected string $model = 'text-embedding-3-small'; // or 'text-embedding-3-large'
protected int $dimensions = 1536;
protected int $cacheTtl = 300; // 5 minutes
```

## Package Data Requirements

For optimal search performance, ensure your packages include:

### Required Fields
- `title` - Package name
- `description` - Detailed description
- `status` - Must be 'published' to be searchable
- `price` - Package price

### Recommended Fields
- `search_tags` - Array of searchable keywords
- `activities` - Array of activity types (e.g., ['hiking', 'wildlife'])
- `accommodation_type` - 'luxury', 'budget', or 'eco'
- `meal_plan` - 'full_board', 'half_board', or 'breakfast_only'
- `latitude` / `longitude` - For geolocation search
- `highlights` - Key features and highlights

### Example Package Data
```php
$package->update([
    'search_tags' => ['beach', 'relaxation', 'tropical'],
    'activities' => ['swimming', 'snorkeling', 'sunbathing'],
    'accommodation_type' => 'luxury',
    'meal_plan' => 'full_board',
    'latitude' => 6.9271,
    'longitude' => 79.8612,
]);
```

## Maintenance

### Re-index Packages

After updating package data, re-index for search:

```bash
php artisan scout:import "App\Models\Package"
```

### Regenerate Embeddings

When package content changes significantly:

```bash
php artisan packages:generate-embeddings --force
```

### Clear Search Analytics

To clear old search logs:

```bash
# Via admin dashboard
POST /admin/search-analytics/clear
Body: { "type": "logs", "days": 30 }

# Or via artisan command (create custom command if needed)
```

### Monitor Search Performance

Check the admin dashboard regularly for:
- Zero-result searches (indicates inventory gaps)
- High-conversion searches (promote these)
- Trending searches (create packages for these)

## Troubleshooting

### Search Returns No Results

1. Check if packages are published:
```php
Package::published()->count();
```

2. Verify Scout indexing:
```bash
php artisan scout:import "App\Models\Package"
```

3. Check Meilisearch connection:
```bash
curl http://localhost:7700/health
```

### Embeddings Generation Fails

1. Verify OpenAI API key is set:
```bash
php artisan tinker
>>> env('OPENAI_API_KEY')
```

2. Check OpenAI API quota and billing

3. Test embedding generation manually:
```bash
php artisan tinker
>>> app('App\Services\OpenAIEmbeddingService')->generateEmbedding('test');
```

### Search Slow Performance

1. Enable Scout queue for background indexing:
```env
SCOUT_QUEUE=true
```

2. Increase cache TTL for search results

3. Use Meilisearch instead of database collection

### Facet Counts Incorrect

1. Clear search cache:
```bash
php artisan cache:clear
```

2. Re-index packages to update search index

## Advanced Features

### Custom NLP Rules

Edit `app/Services/NaturalLanguageParser.php` to add custom parsing rules for your specific terminology.

### Custom Embedding Text

Modify `app/Services/OpenAIEmbeddingService::generatePackageEmbedding()` to customize how embeddings are generated.

### Custom Facets

Add custom facets in `app/Http/Controllers\SearchController::getFacets()`.

## Security Considerations

1. **API Keys**: Never commit `.env` file with real API keys
2. **Rate Limiting**: Consider adding rate limiting to search endpoints
3. **User Tracking**: Search logs include IP addresses - ensure GDPR compliance
4. **OpenAI Costs**: Monitor OpenAI API usage for embeddings generation

## Performance Tips

1. Use Meilisearch for production (not database collection)
2. Enable Scout queue for background indexing
3. Cache search results with appropriate TTL
4. Use batch processing for embedding generation
5. Monitor and optimize Meilisearch index settings

## Support

For issues or questions:
1. Check Laravel Scout documentation: https://laravel.com/docs/scout
2. Check Meilisearch documentation: https://docs.meilisearch.com
3. Check OpenAI API documentation: https://platform.openai.com/docs

## Summary

The intelligent search system is now ready to use. Key points:

1. Configure your search engine (Meilisearch recommended)
2. Set up OpenAI API key for semantic search
3. Run migrations and generate embeddings
4. Index packages in Scout
5. Access search at `/search`
6. Monitor analytics at `/admin/search-analytics`

The system will continuously improve search relevance as it collects more data on user searches and conversions.
