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
        Schema::create('package_similarity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id_1')->constrained('packages')->onDelete('cascade');
            $table->foreignId('package_id_2')->constrained('packages')->onDelete('cascade');
            $table->string('algorithm')->default('content_based'); // content_based, collaborative
            $table->decimal('similarity_score', 5, 4)->default(0); // 0.0000 to 1.0000
            $table->json('factors')->nullable(); // Which factors contributed to similarity
            $table->timestamps();

            // Ensure uniqueness and prevent duplicates
            $table->unique(['package_id_1', 'package_id_2', 'algorithm'], 'unique_package_pair');

            // Indexes for performance
            $table->index(['package_id_1', 'similarity_score']);
            $table->index(['package_id_2', 'similarity_score']);
            $table->index('algorithm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_similarity');
    }
};
