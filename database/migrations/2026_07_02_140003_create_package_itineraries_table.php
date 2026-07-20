<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migration: Create package_itineraries table
     * Stores daily itinerary details for tour packages
     */
    public function up(): void
    {
        Schema::create('package_itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
            
            $table->integer('day_number');
            $table->string('title');
            $table->text('description');
            $table->text('activities')->nullable();
            
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            
            $table->string('location')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            
            $table->json('meal_info')->nullable();
            $table->json('transport_info')->nullable();
            
            $table->integer('sort_order')->default(0);
            
            $table->timestamps();
            
            $table->index(['package_id', 'day_number']);
            $table->index(['package_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_itineraries');
    }
};
