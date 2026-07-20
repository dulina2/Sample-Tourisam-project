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
        Schema::create('ab_test_experiments', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Experiment name
            $table->string('description')->nullable();
            $table->enum('status', ['draft', 'running', 'paused', 'completed'])->default('draft');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('sample_size')->default(0); // Target sample size
            $table->json('config')->nullable(); // Experiment configurationJSON
            $table->json('results')->nullable(); // Aggregated results
            $table->string('winning_variant')->nullable(); // Which variant won
            $table->decimal('statistical_significance', 5, 4)->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ab_test_experiments');
    }
};
