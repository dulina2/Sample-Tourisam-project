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
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('duration'); // Duration in days
            $table->json('inclusions')->nullable(); // JSON: ['flights', 'hotels', 'meals', etc.]
            $table->json('itinerary')->nullable(); // JSON: day-by-day description
            $table->integer('max_capacity'); // Maximum travelers per tour package
            $table->json('dates')->nullable(); // JSON: Array of available departure dates
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('title');
            $table->index('price');
            $table->index('destination_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
