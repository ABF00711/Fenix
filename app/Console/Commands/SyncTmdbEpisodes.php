<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncTmdbEpisodes extends Command
{
    protected $signature = 'tmdb:sync-episodes {--limit=1000}';
    protected $description = 'Sync TMDB episode data';
    
    public function handle()
    {
        $this->info('Starting TMDB episode sync...');
        $key = env('TMDB_API_KEY');
        $tmdb_api = env('TMDB_API_SERVER');
        $episodes = DB::table('episodes')
            ->join('series', 'series.id', '=', 'episodes.series_id')
            ->join('seasons', 'seasons.id', '=', 'episodes.season_id')
            ->whereNull('episodes.tmdb_id')
            ->select(
                'episodes.id',
                'episodes.episode_number',
                'series.tmdb_id as tv_id',
                'seasons.season_number'
            )
         //   ->limit($this->option('limit'))
            ->get();

        foreach ($episodes as $episode) {           
            $response = Http::timeout(10)->get(
                "https://api.themoviedb.org/3/tv/{$episode->tv_id}/season/{$episode->season_number}/episode/{$episode->episode_number}",
                [
                    'api_key' => $key,
                ]
            );
            $this->info("https://api.themoviedb.org/3/tv/{$episode->tv_id}/season/{$episode->season_number}/episode/{$episode->episode_number}");
            if (!$response->successful()) {
                $this->warn("Not found: Episode ID {$episode->id}");
                continue;
            }

            $tmdb = $response->json();

            DB::table('episodes')
                ->where('id', $episode->id)
                ->update([
                    'tmdb_id'       => $tmdb['id'] ?? null,
                    'title'         => $tmdb['name'] ?? '',
                    'run_time'      => $tmdb['runtime'] ?? null,
                    'vote_average'  => $tmdb['vote_average'] ?? null,
                    'still_path'    => $tmdb['still_path'] ?? null,
                    'release_date'  => $tmdb['air_date'] ?? null,
                    'description'   => $tmdb['overview'] ?? null,
                ]);

            $this->info("✔ Updated episode {$episode->id}");

            sleep(1); // TMDB rate limit safe
        }

        $this->info('TMDB episode sync completed.');
    }
}
