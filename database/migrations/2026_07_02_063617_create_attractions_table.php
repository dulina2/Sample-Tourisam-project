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
        Schema::create('attractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['landmark', 'museum', 'park', 'beach', 'restaurant', 'hotel', 'activity', 'shopping', 'other'])->default('landmark');
            $table->json('coordinates')->nullable(); // { "latitude": xx, "longitude": yy }
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->decimal('rating', 3, 2)->nullable(); // Average rating from reviews
            $table->integer('review_count')->default(0);
            $table->json('opening_hours')->nullable(); // JSON schedule
            $table->decimal('entry_fee', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('destination_id');
            $table->index('name');
            $table->index('type');
            $table->index('is_featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attractions');
    }
};
