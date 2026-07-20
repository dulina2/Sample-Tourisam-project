<?php

namespace App\Console\Commands;

use App\Jobs\AutoCancelExpiredBookings as AutoCancelJob;
use Illuminate\Console\Command;

class AutoCancelExpiredBookingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:auto-cancel-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-cancel expired pending bookings';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting auto-cancel of expired bookings...');
        
        AutoCancelJob::dispatch();
        
        $this->info('Auto-cancel job dispatched successfully.');
        
        return self::SUCCESS;
    }
}
