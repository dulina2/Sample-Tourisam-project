<?php

namespace App\Jobs;

use App\Services\BookingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoCancelExpiredBookings implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(BookingService $bookingService): void
    {
        try {
            $cancelledCount = $bookingService->autoCancelExpiredBookings();
            
            if ($cancelledCount > 0) {
                Log::info("Auto-cancelled {$cancelledCount} expired bookings.");
            }
        } catch (\Exception $e) {
            Log::error("Failed to auto-cancel expired bookings: " . $e->getMessage());
        }
    }
}
