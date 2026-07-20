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
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type'); // Model class (e.g., App\Models\Package)
            $table->unsignedBigInteger('translatable_id'); // Model ID
            $table->string('field'); // Field name (e.g., title, description)
            $table->string('language', 10); // Target language (en, si, ta, fr, de, ru)
            $table->text('translation'); // Translated content
            $table->text('original_text'); // Original text for reference
            $table->decimal('confidence_score', 3, 2)->default(0.00); // AI confidence (0.00-1.00)
            $table->boolean('is_manual')->default(false); // Whether translation was manually edited
            $table->boolean('is_approved')->default(true); // Admin approval status
            $table->unsignedBigInteger('approved_by')->nullable(); // Admin who approved
            $table->integer('quality_flags')->default(0); // Number of quality reports
            $table->timestamps();
            
            $table->index(['translatable_type', 'translatable_id']);
            $table->index(['field', 'language']);
            $table->index('confidence_score');
        });

        Schema::create('translation_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->text('reason'); // Why this translation was flagged
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_reports');
        Schema::dropIfExists('translations');
    }
};
