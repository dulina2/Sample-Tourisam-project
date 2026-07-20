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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->morphs('model'); // model_id, model_type (Package, Destination, Attraction, etc.)
            $table->string('file_name');
            $table->string('file_type'); // image/jpeg, video/mp4, etc.
            $table->string('mime_type');
            $table->string('disk')->default('public');
            $table->string('directory')->nullable();
            $table->string('path');
            $table->string('url')->nullable();
            $table->json('manipulations')->nullable(); // Image manipulations (resize, crop, etc.)
            $table->json('custom_properties')->nullable();
            $table->json('responsive_images')->nullable();
            $table->unsignedInteger('size');
            $table->integer('order_column')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('caption')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('model_id');
            $table->index('model_type');
            $table->index('disk');
            $table->index('is_primary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
