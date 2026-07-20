<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migration: Create package_inclusions table
     * Stores dynamic inclusions/exclusions for tour packages
     */
    public function up(): void
    {
        Schema::create('package_inclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
            
            $table->enum('type', ['inclusion', 'exclusion'])->default('inclusion');
            $table->string('title');
            $table->text('description')->nullable();
            
            $table->integer('sort_order')->default(0);
            
            $table->timestamps();
            
            $table->index(['package_id', 'type']);
            $table->index(['package_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_inclusions');
    }
};
