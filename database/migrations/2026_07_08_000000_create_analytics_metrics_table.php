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
        Schema::create('analytics_metrics', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->integer('total_bookings')->default(0);
            $table->decimal('total_revenue', 12, 2)->default(0);
            $table->integer('unique_visitors')->default(0);
            $table->integer('conversion_count')->default(0);
            $table->decimal('conversion_rate', 5, 2)->default(0);
            $table->decimal('avg_order_value', 10, 2)->default(0);
            $table->integer('confirmed_bookings')->default(0);
            $table->integer('pending_bookings')->default(0);
            $table->integer('cancelled_bookings')->default(0);
            $table->integer('completed_bookings')->default(0);
            $table->json('metrics_by_category')->nullable();
            $table->json('metrics_by_destination')->nullable();
            $table->json('metrics_by_vendor')->nullable();
            $table->timestamps();

            $table->unique('date');
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_metrics');
    }
};
