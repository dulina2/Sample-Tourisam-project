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
        Schema::create('ab_test_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experiment_id')->constrained('ab_test_experiments')->onDelete('cascade');
            $table->string('name'); // Variant name (e.g., 'control', 'variant_a')
            $table->string('description')->nullable();
            $table->json('algorithm_config')->nullable(); // Algorithm-specific config
            $table->integer('traffic_percentage')->default(50); // Traffic split percentage
            $table->integer('impressions')->default(0); // How many times shown
            $table->integer('clicks')->default(0);
            $table->integer('conversions')->default(0);
            $table->decimal('click_rate', 5, 4)->default(0);
            $table->decimal('conversion_rate', 5, 4)->default(0);
            $table->decimal('revenue', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['experiment_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ab_test_variants');
    }
};
