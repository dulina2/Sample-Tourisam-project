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
        Schema::create('analytics_insights', function (Blueprint $table) {
            $table->id();
            $table->string('insight_type');
            $table->text('insight_text');
            $table->json('metrics')->nullable();
            $table->decimal('impact_score', 5, 2)->default(0);
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->json('recommendations')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('insight_date');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->index('insight_type');
            $table->index('insight_date');
            $table->index('is_read');
            $table->index('severity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_insights');
    }
};
