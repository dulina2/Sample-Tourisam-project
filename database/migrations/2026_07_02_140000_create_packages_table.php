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
            // Add vendor_id if it doesn't exist
            if (!Schema::hasColumn('packages', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->constrained('users')->onDelete('cascade');
            }
            
            // Add new fields
            $table->string('slug')->nullable()->after('title');
            $table->text('highlights')->nullable()->after('description');
            $table->decimal('discount_price', 10, 2)->nullable()->after('price');
            $table->string('currency', 3)->default('USD')->after('discount_price');
            
            // Replace duration with duration_days and duration_nights
            if (Schema::hasColumn('packages', 'duration')) {
                $table->integer('duration_days')->default(1)->after('currency');
                $table->integer('duration_nights')->default(0)->after('duration_days');
            }
            
            // Replace dates JSON with individual date columns
            $table->date('start_date')->nullable()->after('duration_nights');
            $table->date('end_date')->nullable()->after('start_date');
            
            // Add capacity fields
            $table->integer('min_participants')->default(1)->after('max_capacity');
            
            // Add status and featured
            $table->enum('status', ['draft', 'published', 'archived', 'sold_out'])->default('draft')->after('dates');
            $table->boolean('featured')->default(false)->after('status');
            
            // Add tracking fields
            $table->integer('views_count')->default(0)->after('featured');
            $table->integer('bookings_count')->default(0)->after('views_count');
            
            // Add meta data and published_at
            $table->json('meta_data')->nullable()->after('bookings_count');
            $table->timestamp('published_at')->nullable()->after('meta_data');
            
            // Add indexes
            $table->index(['vendor_id', 'status']);
            $table->index('start_date');
            $table->index('end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn([
                'vendor_id',
                'slug',
                'highlights',
                'discount_price',
                'currency',
                'duration_days',
                'duration_nights',
                'start_date',
                'end_date',
                'min_participants',
                'status',
                'featured',
                'views_count',
                'bookings_count',
                'meta_data',
                'published_at',
            ]);
        });
    }
};
