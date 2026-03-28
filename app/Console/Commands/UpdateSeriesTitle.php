<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Series;

class UpdateSeriesTitle extends Command
{
    protected $signature = 'series:update-spanish-title {--limit=50}';

    protected $description = 'Update series titles in Spanish using TMDB ID';

    public function handle()
    {
        $apiKey   = "8b4ce723e3e4d640600df93d2b3dd7a6";
        $language = config('services.tmdb.language', 'en-US');
        $limit    = (int) $this->option('limit');

        if (!$apiKey) {
            $this->error('TMDB API key not found.');
            return Command::FAILURE;
        }

        $seriesList = Series::whereNotNull('tmdb_id')
            ->orderBy('id','desc')
            ->get();

        if ($seriesList->isEmpty()) {
            $this->info('No series found.');
            return Command::SUCCESS;
        }

        foreach ($seriesList as $series) {
            try {
                $response = Http::timeout(10)->get(
                    "https://api.themoviedb.org/3/tv/{$series->tmdb_id}",
                    [
                        'api_key' => $apiKey,
                        'language' => $language,
                    ]
                );

                if (!$response->successful()) {
                    $this->warn("TMDB failed for ID {$series->tmdb_id}");
                    continue;
                }

                $data = $response->json();

                if (!empty($data['name'])) {
                    $series->title = $data['name'];
                    $series->original_title = $data['original_name'] ?? $series->original_title;
                    $series->save();

                    $this->info("Updated series: {$data['name']}");
                } else {
                    $this->warn("No Spanish title for TMDB ID {$series->tmdb_id}");
                }

                // Prevent rate-limit issues
                usleep(300000);

            } catch (\Throwable $e) {
                $this->error("Error TMDB ID {$series->tmdb_id}: {$e->getMessage()}");
            }
        }

        $this->info('Spanish series titles update completed.');

        return Command::SUCCESS;
    }
}
