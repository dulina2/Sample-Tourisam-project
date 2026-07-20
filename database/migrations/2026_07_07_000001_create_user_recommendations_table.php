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
        Schema::create('user_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
            $table->string('algorithm')->default('hybrid'); // content_based, collaborative, hybrid, openai
            $table->decimal('score', 5, 4)->default(0); // Similarity score 0.0000 to 1.0000
            $table->string('reason')->nullable(); // AI-generated explanation
            $table->json('metadata')->nullable(); // Additional algorithm-specific data
            $table->boolean('is_clicked')->default(false); // Track if user clicked
            $table->boolean('is_booked')->default(false); // Track if user booked
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // Recommendation validity
            $table->timestamps();

            // Indexes for performance
            $table->index(['user_id', 'score']);
            $table->index(['user_id', 'algorithm']);
            $table->index(['package_id', 'score']);
            $table->index('expires_at');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_recommendations');
    }
};
