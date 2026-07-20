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
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            // Preference categories
            $table->json('preferred_destinations')->nullable(); // Array of destination IDs
            $table->json('preferred_activities')->nullable(); // Array of activity types
            $table->decimal('min_price', 10, 2)->nullable();
            $table->decimal('max_price', 10, 2)->nullable();
            $table->integer('min_duration')->nullable();
            $table->integer('max_duration')->nullable();
            $table->string('travel_style')->nullable(); // adventure, relaxation, cultural, etc.
            $table->string('group_type')->nullable(); // solo, couple, family, group
            $table->json('natural_language_preferences')->nullable(); // Free-form preferences from AI
            
            // Derived preferences (automatically calculated)
            $table->json('preference_vector')->nullable(); // ML feature vector
            $table->timestamp('last_calculated_at')->nullable();
            
            $table->timestamps();

            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
