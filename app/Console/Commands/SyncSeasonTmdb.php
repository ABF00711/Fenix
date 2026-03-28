<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncSeasonTmdb extends Command
{
    protected $signature = 'syncSeasonTmdb';
    protected $description = 'Sync TMDB season IDs for failed series rows';

    protected string $tmdbApiKey = '8b4ce723e3e4d640600df93d2b3dd7a6';

    public function handle(): int
    {
        $this->info('🔄 Syncing TMDB season IDs...');

        $rows = DB::table('processed_s_files')
            ->where('status', 'failed')
            ->whereNotNull('season_number')
            ->whereNotNull('series_tmdb')
            ->get(['id', 'series_tmdb', 'season_number']);

        $this->info('Found ' . $rows->count() . ' rows');

        foreach ($rows as $row) {
            $this->line("Checking row {$row->id}...");

            $seasonId = $this->getSeasonTmdbId(
                $row->series_tmdb,
                (int) $row->season_number
            );

            if ($seasonId) {
                DB::table('processed_s_files')
                    ->where('id', $row->id)
                    ->update([
                        'season_tmdb' => $seasonId,
                        'status'      => 'synced',
                        'updated_at'  => now(),
                    ]);

                $this->info("✔ Updated row {$row->id} → season_tmdb={$seasonId}");
            } else {
                $this->warn("✖ Season not found for row {$row->id}");
            }

            // VERY IMPORTANT: avoid Hostinger rate limits
            usleep(100000); // 0.1 seconds
        }

        $this->info('✅ Season sync finished');
        return Command::SUCCESS;
    }

    /**
     * Get TMDB season ID with retry
     */
    protected function getSeasonTmdbId(int $seriesTmdbId, int $seasonNumber): ?int
    {
        $url = "https://api.themoviedb.org/3/tv/{$seriesTmdbId}";

        for ($i = 0; $i < 3; $i++) {
            try {
                $response = Http::timeout(10)->get($url, [
                    'api_key' => $this->tmdbApiKey,
                ]);

                if (!$response->successful()) {
                    throw new \Exception('TMDB error');
                }

                $data = $response->json();

                if (!isset($data['seasons'])) {
                    return null;
                }

                foreach ($data['seasons'] as $season) {
                    if (($season['season_number'] ?? null) === $seasonNumber) {
                        return $season['id'] ?? null;
                    }
                }

                return null;

            } catch (\Throwable $e) {
                $this->warn('TMDB timeout, retrying...');
                sleep(2);
            }
        }

        return null;
    }
}
