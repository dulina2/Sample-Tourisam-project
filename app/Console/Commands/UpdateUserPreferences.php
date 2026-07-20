<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;

class UpdateUserPreferences extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recommendations:update-preferences';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate and update user preferences based on booking history';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Updating user preferences...");

        try {
            $users = User::whereHas('bookings', function ($query) {
                $query->whereIn('status', ['confirmed', 'completed']);
            })->get();

            $this->info("Found {$users->count()} users with booking history");

            $updated = 0;
            $skipped = 0;

            foreach ($users as $user) {
                try {
                    $bookings = $user->bookings()
                        ->with('package')
                        ->whereIn('status', ['confirmed', 'completed'])
                        ->get();

                    if ($bookings->isEmpty()) {
                        $skipped++;
                        continue;
                    }

                    // Calculate preferences from bookings
                    $destinations = $bookings->pluck('package.destination_id')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray();

                    $prices = $bookings->pluck('package.price')
                        ->filter()
                        ->values()
                        ->toArray();

                    $durations = $bookings->map(function ($booking) {
                        return ($booking->package->duration_days ?? 0) + 
                               ($booking->package->duration_nights ?? 0);
                    })->filter()->values()->toArray();

                    if (empty($prices) || empty($durations)) {
                        $skipped++;
                        continue;
                    }

                    $avgPrice = collect($prices)->avg();
                    $avgDuration = collect($durations)->avg();

                    // Update or create user preference
                    $preference = UserPreference::firstOrCreate(['user_id' => $user->id]);
                    
                    $preference->preferred_destinations = $destinations;
                    $preference->min_price = $avgPrice * 0.8;
                    $preference->max_price = $avgPrice * 1.5;
                    $preference->min_duration = max(1, (int) ($avgDuration * 0.8));
                    $preference->max_duration = (int) ($avgDuration * 1.5);
                    $preference->last_calculated_at = now();
                    $preference->save();

                    $updated++;

                } catch (\Exception $e) {
                    $this->warn("Error processing user {$user->id}: {$e->getMessage()}");
                    Log::warning('User preference update error', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                    $skipped++;
                }
            }

            $this->info("Updated preferences for {$updated} users");
            $this->info("Skipped {$skipped} users");
            
            Log::info('User preferences update completed', [
                'updated' => $updated,
                'skipped' => $skipped,
            ]);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error updating user preferences: {$e->getMessage()}");
            Log::error('User preferences update error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return self::FAILURE;
        }
    }
}
