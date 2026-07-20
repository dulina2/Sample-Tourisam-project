<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\RecommendationService;
use App\Models\User;
use App\Models\UserPreference;
use App\Mail\RecommendationDigest;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendRecommendationDigests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recommendations:send-digests 
                            {--type=weekly : Digest type (daily, weekly, monthly)}
                            {--limit=5 : Number of recommendations per user}
                            {--dry-run : Run without sending emails}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send personalized recommendation digest emails to users';

    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        parent::__construct();
        $this->recommendationService = $recommendationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->option('type');
        $limit = (int) $this->option('limit');
        $dryRun = $this->option('dry-run');

        $this->info("Sending {$type} recommendation digests...");
        $this->info("Limit: {$limit} recommendations per user");
        
        if ($dryRun) {
            $this->warn("DRY RUN MODE - No emails will be sent");
        }

        try {
            // Get users who have opted in for recommendations
            $users = User::whereHas('preferences', function ($query) {
                $query->whereNotNull('preferred_destinations')
                      ->orWhereNotNull('preferred_activities');
            })
            ->where('email_verified_at', '!=', null)
            ->get();

            $this->info("Found {$users->count()} users with preferences");

            $sent = 0;
            $skipped = 0;
            $errors = 0;

            foreach ($users as $user) {
                try {
                    // Get recommendations for the user
                    $recommendations = $this->recommendationService->getRecommendationsForUser(
                        $user->id,
                        [
                            'algorithm' => 'hybrid',
                            'limit' => $limit,
                            'request_type' => 'email',
                            'force_refresh' => true,
                        ]
                    );

                    if (empty($recommendations['recommendations'])) {
                        $this->line("Skipping user {$user->id}: No recommendations available");
                        $skipped++;
                        continue;
                    }

                    if ($dryRun) {
                        $this->line("Would send digest to {$user->email} with " . count($recommendations['recommendations']) . " recommendations");
                        $sent++;
                    } else {
                        // Send the email
                        Mail::to($user->email)->send(new RecommendationDigest(
                            $user,
                            $recommendations['recommendations'],
                            $type
                        ));

                        $this->line("Sent digest to {$user->email}");
                        $sent++;
                    }

                } catch (\Exception $e) {
                    $this->error("Error processing user {$user->id}: {$e->getMessage()}");
                    $errors++;
                    Log::error('Recommendation digest error', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->info("\nDigest sending completed:");
            $this->info("Sent: {$sent}");
            $this->info("Skipped: {$skipped}");
            $this->info("Errors: {$errors}");
            
            Log::info('Recommendation digests completed', [
                'type' => $type,
                'sent' => $sent,
                'skipped' => $skipped,
                'errors' => $errors,
                'dry_run' => $dryRun,
            ]);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error sending digests: {$e->getMessage()}");
            Log::error('Recommendation digests error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return self::FAILURE;
        }
    }
}
