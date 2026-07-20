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
        Schema::table('bookings', function (Blueprint $table) {
            // Add booking date and time fields
            $table->date('booking_date')->nullable()->after('package_id');
            $table->time('start_time')->nullable()->after('booking_date');
            $table->time('end_time')->nullable()->after('start_time');
            
            // Add pricing breakdown fields
            $table->decimal('base_price', 10, 2)->nullable()->after('total_amount');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('base_price');
            $table->decimal('tax_amount', 10, 2)->default(0)->after('discount_amount');
            $table->decimal('service_fee', 10, 2)->default(0)->after('tax_amount');
            $table->json('pricing_breakdown')->nullable()->after('service_fee');
            
            // Add payment and expiry fields
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'refunded', 'failed'])->default('pending')->after('status');
            $table->timestamp('expires_at')->nullable()->after('payment_status');
            $table->timestamp('confirmed_at')->nullable()->after('expires_at');
            $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            
            // Add modification tracking
            $table->boolean('is_modified')->default(false)->after('cancellation_reason');
            $table->foreignId('modified_by')->nullable()->constrained('users')->onDelete('set null')->after('is_modified');
            $table->timestamp('modified_at')->nullable()->after('modified_by');
            
            // Add indexes
            $table->index('booking_date');
            $table->index('payment_status');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['modified_by']);
            $table->dropColumn([
                'booking_date',
                'start_time',
                'end_time',
                'base_price',
                'discount_amount',
                'tax_amount',
                'service_fee',
                'pricing_breakdown',
                'payment_status',
                'expires_at',
                'confirmed_at',
                'cancelled_at',
                'cancellation_reason',
                'is_modified',
                'modified_by',
                'modified_at',
            ]);
        });
    }
};
