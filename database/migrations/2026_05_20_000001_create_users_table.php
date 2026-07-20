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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            
            // Extended fields
            $table->enum('role', ['Admin', 'Vendor', 'Customer'])->default('Customer');
            $table->string('avatar')->nullable();
            $table->string('phone')->nullable();
            $table->json('preferences')->nullable(); // Store traveler/vendor preferences (e.g. dietary, languages)
            
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes(); // Enable soft deletes

            // Indexes
            $table->index('role');
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
