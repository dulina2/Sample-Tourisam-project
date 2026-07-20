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
        Schema::create('customer_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('booking_likelihood', 5, 2)->default(0);
            $table->decimal('churn_probability', 5, 2)->default(0);
            $table->decimal('predicted_lifetime_value', 12, 2)->default(0);
            $table->integer('predicted_next_purchase_days')->nullable();
            $table->json('recommended_packages')->nullable();
            $table->json('risk_factors')->nullable();
            $table->json('engagement_score')->nullable();
            $table->string('model_version')->default('ml-v1');
            $table->timestamp('predicted_at');
            $table->timestamps();

            $table->index('user_id');
            $table->index('booking_likelihood');
            $table->index('churn_probability');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_predictions');
    }
};
