<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Services\OpenAIEmbeddingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GeneratePackageEmbeddings extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'packages:generate-embeddings 
                            {--id= : Specific package ID to generate embedding for}
                            {--batch-size=10 : Number of packages to process in each batch}
                            {--force : Force regeneration even if embedding exists}';

    /**
     * The console command description.
     */
    protected $description = 'Generate OpenAI embeddings for packages for semantic search';

    protected OpenAIEmbeddingService $embeddingService;

    public function __construct(OpenAIEmbeddingService $embeddingService)
    {
        parent::__construct();
        $this->embeddingService = $embeddingService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting package embedding generation...');

        $packageId = $this->option('id');
        $batchSize = (int) $this->option('batch-size');
        $force = $this->option('force');

        if ($packageId) {
            return $this->generateForSinglePackage($packageId, $force);
        }

        return $this->generateForAllPackages($batchSize, $force);
    }

    /**
     * Generate embedding for a single package.
     */
    protected function generateForSinglePackage(int $packageId, bool $force): int
    {
        $package = Package::with(['destination', 'vendor'])->find($packageId);

        if (!$package) {
            $this->error("Package with ID {$packageId} not found.");
            return self::FAILURE;
        }

        if (!$force && $package->embedding) {
            $this->warn("Package {$package->title} already has an embedding. Use --force to regenerate.");
            return self::SUCCESS;
        }

        $this->info("Generating embedding for package: {$package->title}");

        try {
            $packageData = [
                'title' => $package->title,
                'description' => $package->description,
                'highlights' => $package->highlights,
                'destination_name' => $package->destination?->name ?? '',
                'destination_region' => $package->destination?->region ?? '',
                'search_tags' => $package->search_tags ?? [],
                'activities' => $package->activities ?? [],
                'accommodation_type' => $package->accommodation_type,
                'meal_plan' => $package->meal_plan,
            ];

            $embedding = $this->embeddingService->generatePackageEmbedding($packageData);

            $package->update(['embedding' => $embedding]);

            $this->info("✓ Embedding generated successfully for package: {$package->title}");

            // Index in Scout
            $this->info("Indexing package in Scout...");
            $package->searchable();

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("✗ Failed to generate embedding for package: {$package->title}");
            $this->error("Error: {$e->getMessage()}");
            Log::error("Embedding generation failed for package {$package->id}: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Generate embeddings for all packages.
     */
    protected function generateForAllPackages(int $batchSize, bool $force): int
    {
        $query = Package::with(['destination', 'vendor'])->published();

        if (!$force) {
            $query->whereNull('embedding');
        }

        $totalPackages = $query->count();
        $processed = 0;
        $failed = 0;

        if ($totalPackages === 0) {
            $this->info('No packages to process.');
            return self::SUCCESS;
        }

        $this->info("Found {$totalPackages} packages to process.");

        $bar = $this->output->createProgressBar($totalPackages);
        $bar->start();

        $query->chunkById($batchSize, function ($packages) use (&$processed, &$failed, $bar, $force) {
            foreach ($packages as $package) {
                try {
                    $packageData = [
                        'title' => $package->title,
                        'description' => $package->description,
                        'highlights' => $package->highlights,
                        'destination_name' => $package->destination?->name ?? '',
                        'destination_region' => $package->destination?->region ?? '',
                        'search_tags' => $package->search_tags ?? [],
                        'activities' => $package->activities ?? [],
                        'accommodation_type' => $package->accommodation_type,
                        'meal_plan' => $package->meal_plan,
                    ];

                    $embedding = $this->embeddingService->generatePackageEmbedding($packageData);

                    $package->update(['embedding' => $embedding]);

                    $processed++;
                } catch (\Exception $e) {
                    $failed++;
                    $this->newLine();
                    $this->error("✗ Failed for package: {$package->title} - {$e->getMessage()}");
                    Log::error("Embedding generation failed for package {$package->id}: " . $e->getMessage());
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->info("Embedding generation completed.");
        $this->info("✓ Processed: {$processed}");
        if ($failed > 0) {
            $this->warn("✗ Failed: {$failed}");
        }

        // Index all packages in Scout
        $this->info('Indexing packages in Scout...');
        try {
            Package::published()->searchable();
            $this->info('✓ Scout indexing completed.');
        } catch (\Exception $e) {
            $this->error("✗ Scout indexing failed: {$e->getMessage()}");
            return self::FAILURE;
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
