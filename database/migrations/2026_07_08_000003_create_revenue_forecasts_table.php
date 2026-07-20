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
        Schema::create('revenue_forecasts', function (Blueprint $table) {
            $table->id();
            $table->date('forecast_date');
            $table->enum('period', ['monthly', 'quarterly', 'yearly']);
            $table->json('predictions');
            $table->json('confidence_intervals')->nullable();
            $table->json('revenue_by_category')->nullable();
            $table->json('revenue_by_destination')->nullable();
            $table->json('revenue_leakage_points')->nullable();
            $table->json('top_performing_categories')->nullable();
            $table->json('marketing_roi')->nullable();
            $table->decimal('growth_rate', 5, 2)->nullable();
            $table->string('model_version')->default('prophet-v1');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index('forecast_date');
            $table->index('period');
            $table->index('generated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenue_forecasts');
    }
};
