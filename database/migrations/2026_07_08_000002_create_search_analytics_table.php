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
        Schema::create('search_analytics', function (Blueprint $table) {
            $table->id();
            $table->string('search_term')->unique();
            $table->integer('search_count')->default(0);
            $table->integer('zero_result_count')->default(0);
            $table->integer('click_count')->default(0);
            $table->integer('booking_count')->default(0);
            $table->json('popular_filters')->nullable();
            $table->decimal('conversion_rate', 5, 2)->default(0);
            $table->timestamp('last_searched_at')->nullable();
            $table->timestamps();

            $table->index('search_count');
            $table->index('zero_result_count');
            $table->index('conversion_rate');
            $table->index('last_searched_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_analytics');
    }
};
