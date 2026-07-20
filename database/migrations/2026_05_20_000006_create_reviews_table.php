<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->onDelete('set null'); // Verified purchaser
            
            // Overall rating
            $table->unsignedTinyInteger('rating'); // 1 to 5 rating scale
            
            // Individual aspect ratings
            $table->unsignedTinyInteger('value_rating')->nullable(); // 1 to 5
            $table->unsignedTinyInteger('service_rating')->nullable(); // 1 to 5
            $table->unsignedTinyInteger('cleanliness_rating')->nullable(); // 1 to 5
            $table->unsignedTinyInteger('location_rating')->nullable(); // 1 to 5
            
            $table->text('comment')->nullable();
            
            // AI Sentiment evaluation columns
            $table->decimal('sentiment_score', 4, 3)->nullable(); // 0.000 to 1.000 (sentiment strength)
            $table->enum('sentiment_label', ['positive', 'neutral', 'negative'])->nullable();
            $table->json('key_phrases')->nullable(); // Extracted key phrases
            $table->boolean('is_flagged')->default(false); // Flagged inappropriate content
            $table->text('flag_reason')->nullable();
            
            // Vendor response
            $table->text('vendor_response')->nullable();
            $table->timestamp('vendor_response_at')->nullable();
            
            // Helpful votes
            $table->unsignedInteger('helpful_count')->default(0);
            $table->unsignedInteger('not_helpful_count')->default(0);
            
            // Verification
            $table->boolean('is_verified_purchase')->default(false);
            $table->timestamp('verified_at')->nullable();
            
            // Status
            $table->enum('status', ['pending', 'approved', 'rejected', 'flagged'])->default('pending');
            
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('user_id');
            $table->index('package_id');
            $table->index('booking_id');
            $table->index('rating');
            $table->index('sentiment_label');
            $table->index('status');
            $table->index('is_verified_purchase');
            $table->index('is_flagged');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
