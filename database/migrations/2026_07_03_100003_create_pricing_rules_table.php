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
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->nullable()->constrained('packages')->onDelete('cascade');
            $table->enum('rule_type', ['early_bird', 'last_minute', 'group', 'seasonal', 'custom']);
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('discount_percentage', 5, 2)->nullable();
            $table->decimal('surcharge_percentage', 5, 2)->nullable();
            $table->integer('min_days_before')->nullable();
            $table->integer('max_days_before')->nullable();
            $table->integer('min_travelers')->nullable();
            $table->integer('max_travelers')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0);
            $table->json('conditions')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['package_id', 'rule_type']);
            $table->index('rule_type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
