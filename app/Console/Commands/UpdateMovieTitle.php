<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Video;   

class UpdateMovieTitle extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'movies:update-spanish-title {--limit=50}';

    /**
     * The console command description.
     */
    protected $description = 'Update movie titles in Spanish using TMDB ID';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $apiKey   = '8b4ce723e3e4d640600df93d2b3dd7a6';
        $language = config('services.tmdb.language', 'en-US');
        $limit    = (int) $this->option('limit');

        if (!$apiKey) {
            $this->error('TMDB API key not found.');
            return Command::FAILURE;
        }

        $movies = Video::whereNotNull('tmdbid')     
            ->orderBy('videos_id','desc')      
            ->get();

        if ($movies->isEmpty()) {
            $this->info('No movies found.');
            return Command::SUCCESS;
        }

        foreach ($movies as $movie) {
            try {
                $response = Http::timeout(10)->get(
                    "https://api.themoviedb.org/3/movie/{$movie->tmdbid}",
                    [
                        'api_key' => $apiKey,
                        'language' => $language,
                    ]
                );

                if (!$response->successful()) {
                    $this->warn("TMDB failed for ID {$movie->tmdbid}");
                    continue;
                }

                $data = $response->json();

                if (!empty($data['title'])) {
                    $movie->title = $data['title'];
                    $movie->original_title = $data['original_title'] ?? $movie->original_title;
                    $movie->save();
                    $this->info("Updated: {$data['title']}");
                } else {
                    $this->warn("No Spanish title for TMDB ID {$movie->tmdbid}");
                }

                // Avoid TMDB rate limit
                usleep(300000); // 0.3 sec

            } catch (\Throwable $e) {
                $this->error("Error TMDB ID {$movie->tmdbid}: {$e->getMessage()}");
            }
        }

        $this->info('Spanish movie titles update completed.');

        return Command::SUCCESS;
    }
}
