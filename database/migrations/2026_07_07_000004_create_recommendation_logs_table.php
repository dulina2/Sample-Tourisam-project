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
        Schema::create('recommendation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('algorithm'); // Which algorithm was used
            $table->string('request_type'); // homepage, package_page, email, etc.
            $table->json('request_context')->nullable(); // Additional context
            $table->integer('recommendations_count')->default(0);
            $table->decimal('avg_score', 5, 4)->nullable();
            $table->integer('clicks_count')->default(0);
            $table->integer('bookings_count')->default(0);
            $table->decimal('click_through_rate', 5, 4)->nullable();
            $table->decimal('conversion_rate', 5, 4)->nullable();
            $table->integer('generation_time Ms')->default(0); // Performance tracking
            $table->string('ab_test_group')->nullable(); // A/B test group assignment
            $table->timestamps();

            // Indexes for analytics
            $table->index(['algorithm', 'created_at']);
            $table->index(['request_type', 'created_at']);
            $table->index('ab_test_group');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendation_logs');
    }
};
