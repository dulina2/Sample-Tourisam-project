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
        Schema::create('demand_forecasts', function (Blueprint $table) {
            $table->id();
            $table->date('forecast_date');
            $table->integer('forecast_days')->default(30);
            $table->json('predictions');
            $table->json('confidence_intervals')->nullable();
            $table->json('trend_components')->nullable();
            $table->json('seasonal_components')->nullable();
            $table->decimal('mape', 5, 2)->nullable();
            $table->json('peak_periods')->nullable();
            $table->json('pricing_recommendations')->nullable();
            $table->string('model_version')->default('prophet-v1');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index('forecast_date');
            $table->index('generated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demand_forecasts');
    }
};
