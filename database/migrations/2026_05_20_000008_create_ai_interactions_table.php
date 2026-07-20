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
        Schema::create('ai_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade'); // Nullable to allow guest AI usage
            $table->string('query_type'); // e.g. 'itinerary_generator', 'review_sentiment', 'chat_companion'
            $table->text('input_text'); // User's prompt/query
            $table->longText('ai_response'); // LLM response
            $table->integer('processing_time'); // Performance tracking (processing time in milliseconds)
            $table->timestamps();

            // Indexes
            $table->index('user_id');
            $table->index('query_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_interactions');
    }
};
