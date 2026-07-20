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
        Schema::table('packages', function (Blueprint $table) {
            // Add search-related fields
            $table->json('search_tags')->nullable()->after('meta_data');
            $table->json('activities')->nullable()->after('search_tags');
            $table->string('accommodation_type')->nullable()->after('activities');
            $table->string('meal_plan')->nullable()->after('accommodation_type');
            $table->decimal('latitude', 10, 7)->nullable()->after('meal_plan');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('embedding')->nullable()->after('longitude');
            
            // Add indexes
            $table->index('accommodation_type');
            $table->index('meal_plan');
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'search_tags',
                'activities',
                'accommodation_type',
                'meal_plan',
                'latitude',
                'longitude',
                'embedding',
            ]);
        });
    }
};
