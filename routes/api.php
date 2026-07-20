<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\Admin\AbTestController;
use App\Http\Controllers\Analytics\AnalyticsController;
use App\Http\Controllers\Analytics\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Review API Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('reviews')->group(function () {
    Route::post('/', [ReviewController::class, 'store'])->name('api.reviews.store');
    Route::get('/{review}', [ReviewController::class, 'show'])->name('api.reviews.show');
    Route::put('/{review}', [ReviewController::class, 'update'])->name('api.reviews.update');
    Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('api.reviews.destroy');
    Route::post('/{review}/vendor-response', [ReviewController::class, 'addVendorResponse'])->name('api.reviews.vendor-response');
    Route::post('/{review}/vote', [ReviewController::class, 'vote'])->name('api.reviews.vote');
    Route::get('/{review}/response-suggestions', [ReviewController::class, 'getResponseSuggestions'])->name('api.reviews.response-suggestions');
    Route::post('/{review}/flag', [ReviewController::class, 'flagReview'])->name('api.reviews.flag');
    Route::post('/{review}/approve', [ReviewController::class, 'approveReview'])->name('api.reviews.approve');
    Route::post('/{review}/reject', [ReviewController::class, 'rejectReview'])->name('api.reviews.reject');
    Route::post('/{review}/photos', [ReviewController::class, 'uploadPhotos'])->name('api.reviews.upload-photos');
    Route::delete('/{review}/photos/{photo}', [ReviewController::class, 'deletePhoto'])->name('api.reviews.delete-photo');
    Route::get('/package/{packageId}', [ReviewController::class, 'getPackageReviews'])->name('api.reviews.package');
    Route::get('/package/{packageId}/summary', [ReviewController::class, 'getPackageSummary'])->name('api.reviews.package-summary');
});

/*
|--------------------------------------------------------------------------
| Chat API Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:30,1'])->prefix('chat')->group(function () {
    Route::get('/conversation', [ChatController::class, 'getConversation'])->name('api.chat.conversation');
    Route::post('/message', [ChatController::class, 'sendMessage'])->name('api.chat.message');
    Route::get('/history/{conversationId}', [ChatController::class, 'getHistory'])->name('api.chat.history');
    Route::post('/handoff/{conversationId}', [ChatController::class, 'requestHandoff'])->name('api.chat.handoff');
    Route::get('/recommendations', [ChatController::class, 'getRecommendations'])->name('api.chat.recommendations');
    Route::post('/availability', [ChatController::class, 'checkAvailability'])->name('api.chat.availability');
    Route::post('/calculate-price', [ChatController::class, 'calculatePrice'])->name('api.chat.calculate-price');
    Route::post('/generate-itinerary', [ChatController::class, 'generateItinerary'])->name('api.chat.generate-itinerary');
    Route::get('/weather', [ChatController::class, 'getWeather'])->name('api.chat.weather');
    Route::get('/cultural-tips', [ChatController::class, 'getCulturalTips'])->name('api.chat.cultural-tips');
    Route::post('/checklist', [ChatController::class, 'getChecklist'])->name('api.chat.checklist');
    Route::post('/post-booking-tips', [ChatController::class, 'getPostBookingTips'])->name('api.chat.post-booking-tips');
});

/*
|--------------------------------------------------------------------------
| Recommendation API Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('recommendations')->group(function () {
    Route::get('/', [RecommendationController::class, 'index'])->name('api.recommendations.index');
    Route::get('/user/{userId}', [RecommendationController::class, 'forUser'])->name('api.recommendations.for-user');
    Route::get('/similar/{packageId}', [RecommendationController::class, 'similar'])->name('api.recommendations.similar');
    Route::get('/trending', [RecommendationController::class, 'trending'])->name('api.recommendations.trending');
    Route::post('/click', [RecommendationController::class, 'trackClick'])->name('api.recommendations.click');
    Route::post('/booking', [RecommendationController::class, 'trackBooking'])->name('api.recommendations.booking');
    Route::get('/preferences', [RecommendationController::class, 'getPreferences'])->name('api.recommendations.preferences');
    Route::put('/preferences', [RecommendationController::class, 'updatePreferences'])->name('api.recommendations.update-preferences');
    Route::post('/preferences/extract', [RecommendationController::class, 'extractPreferences'])->name('api.recommendations.extract-preferences');
    
    // Admin routes
    Route::middleware('can:viewAny,App\Models\User')->group(function () {
        Route::post('/batch', [RecommendationController::class, 'triggerBatch'])->name('api.recommendations.batch');
        Route::get('/batch/status', [RecommendationController::class, 'batchStatus'])->name('api.recommendations.batch-status');
        Route::post('/cache/clear', [RecommendationController::class, 'clearCache'])->name('api.recommendations.clear-cache');
    });
});

/*
|--------------------------------------------------------------------------
| A/B Testing API Routes (Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'can:viewAny,App\Models\User'])->prefix('admin/ab-tests')->group(function () {
    Route::get('/', [AbTestController::class, 'index'])->name('api.ab-tests.index');
    Route::post('/', [AbTestController::class, 'store'])->name('api.ab-tests.store');
    Route::get('/{id}', [AbTestController::class, 'show'])->name('api.ab-tests.show');
    Route::put('/{id}', [AbTestController::class, 'update'])->name('api.ab-tests.update');
    Route::post('/{id}/start', [AbTestController::class, 'start'])->name('api.ab-tests.start');
    Route::post('/{id}/pause', [AbTestController::class, 'pause'])->name('api.ab-tests.pause');
    Route::post('/{id}/complete', [AbTestController::class, 'complete'])->name('api.ab-tests.complete');
    Route::delete('/{id}', [AbTestController::class, 'destroy'])->name('api.ab-tests.destroy');
    Route::get('/{id}/results', [AbTestController::class, 'results'])->name('api.ab-tests.results');
});

/*
|--------------------------------------------------------------------------
| Analytics API Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'can:viewAny,App\Models\User'])->prefix('analytics')->group(function () {
    // Dashboard KPIs
    Route::get('/dashboard/kpis', [AnalyticsController::class, 'getDashboardKPIs'])->name('api.analytics.kpis');
    Route::get('/booking-trends', [AnalyticsController::class, 'getBookingTrends'])->name('api.analytics.booking-trends');
    
    // Forecasts
    Route::get('/forecast/demand', [AnalyticsController::class, 'getDemandForecast'])->name('api.analytics.demand-forecast');
    Route::get('/forecast/revenue', [AnalyticsController::class, 'getRevenueForecast'])->name('api.analytics.revenue-forecast');
    
    // Customer predictions
    Route::get('/customers/predictions', [AnalyticsController::class, 'getCustomerPredictions'])->name('api.analytics.customer-predictions');
    
    // Insights
    Route::get('/insights', [AnalyticsController::class, 'getInsights'])->name('api.analytics.insights');
    Route::post('/insights/{id}/read', [AnalyticsController::class, 'markInsightRead'])->name('api.analytics.mark-insight-read');
    
    // Geographic data
    Route::get('/geographic', [AnalyticsController::class, 'getGeographicAnalytics'])->name('api.analytics.geographic');
    
    // Performance data
    Route::get('/packages/performance', [AnalyticsController::class, 'getPackagePerformance'])->name('api.analytics.package-performance');
    Route::get('/destinations/performance', [AnalyticsController::class, 'getDestinationPerformance'])->name('api.analytics.destination-performance');
    Route::get('/categories/breakdown', [AnalyticsController::class, 'getCategoryBreakdown'])->name('api.analytics.category-breakdown');
    
    // Model management
    Route::post('/retrain', [AnalyticsController::class, 'retrainModels'])->name('api.analytics.retrain');
    
    // Export routes
    Route::prefix('export')->group(function () {
        Route::get('/excel', [ExportController::class, 'exportExcel'])->name('api.analytics.export.excel');
        Route::get('/csv', [ExportController::class, 'exportCSV'])->name('api.analytics.export.csv');
        Route::get('/pdf', [ExportController::class, 'exportPDF'])->name('api.analytics.export.pdf');
        Route::get('/bookings', [ExportController::class, 'exportBookings'])->name('api.analytics.export.bookings');
    });
});

// Public route for analytics engine to push data
Route::post('/analytics/metrics', [AnalyticsController::class, 'storeMetrics'])->name('api.analytics.store-metrics');
