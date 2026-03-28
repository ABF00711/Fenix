<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class SyncMovieContents extends Command
{
    protected $signature = 'syncMovieContents';
    protected $description = 'Parse filenames and sync Movies / TV shows with TMDB';

    public function handle(): int
    {
        $this->info('🔄 Syncing movie contents...');

        $files = DB::table('processed_files')
            ->where('status', 'sync_faild')
            ->get();

        $this->info('Found ' . count($files) . ' files');

        foreach ($files as $file) {
            if (!str_ends_with(strtolower($file->path), '.mp4')) {
                continue;
            }

            $this->processFile($file->path);
        }

        $this->info('✅ Sync finished');
        return Command::SUCCESS;
    }

    /* ===========================
       MAIN FILE PROCESSOR
    ============================ */

    protected function processFile(string $path): void
    {
        $rawName = pathinfo(basename($path), PATHINFO_FILENAME);

        $year  = $this->extractYear($rawName);
        $title = $this->cleanTitle($rawName, $year);
        $isTv  = $this->isTvEpisode($rawName);

        if (strlen($title) < 2) {
            $this->warn("⚠️ Skipped (invalid title): {$rawName}");
            return;
        }

        $this->line("🎬 {$title} ({$year})");

        /* 1️⃣ MOVIE SEARCH */
        $movie = $this->tmdbSearch('movie', $title, $year);
        if ($movie) {
            $this->info("✔ Movie matched: {$movie['title']} ({$movie['id']})");
            $this->updateProcessedFileStatus($path, $movie['id']);
            return;
        }

        /* 2️⃣ TV SEARCH */
        $tv = $this->tmdbSearch('tv', $title, $year);
        if ($tv) {
            $this->info("✔ TV matched: {$tv['name']} ({$tv['id']})");
            return;
        }

        /* 3️⃣ MULTI SEARCH */
        $multi = $this->tmdbSearch('multi', $title, null);
        if ($multi) {
            $name = $multi['media_type'] === 'movie'
                ? $multi['title']
                : ($multi['name'] ?? 'Unknown');            
            $this->info("✔ Multi matched: {$name} ({$multi['media_type']})");
            if ($multi['media_type'] === 'movie') {
                $this->updateProcessedFileStatus($path, $multi['id']);
            }
            return;
        }

        $this->warn("⚠️ No TMDB result for {$title}");
    }

    /* ===========================
       TMDB SEARCH
    ============================ */

    protected function tmdbSearch(string $type, string $title, ?int $year): ?array
    {
        $langs = ['en-US', 'es-ES'];
        foreach ($langs as $lang) {
            $params = [
                'api_key'  => '8b4ce723e3e4d640600df93d2b3dd7a6',
                'query'    => $title,
                'language' => $lang,
                'page'     => 1
            ];

            if ($type === 'movie' && $year) {
                $params['year'] = $year;
            }

            if ($type === 'tv' && $year) {
                $params['first_air_date_year'] = $year;
            }

            $response = Http::timeout(10)->get(
                "https://api.themoviedb.org/3/search/{$type}",
                $params
            );

            if (!$response->successful()) {
                return null;
            }
        }
        return $response->json('results.0');
    }

    /* ===========================
       HELPERS
    ============================ */

    protected function isTvEpisode(string $name): bool
    {
        return (bool) preg_match('/S\d{1,2}E\d{1,2}/i', $name);
    }

    protected function extractYear(string $name): ?int
    {
        preg_match_all('/(19|20)\d{2}/', $name, $matches);

        if (empty($matches[0])) {
            return null;
        }

        $year = (int) end($matches[0]);

        // Guard against invalid future years
        return ($year >= 1900 && $year <= date('Y') + 1) ? $year : null;
    }

    protected function cleanTitle(string $name, ?int $year): string
    {
        $removeWords = [
            'dual',
            'eng',
            'esp',
            'lat',
            'ita',
            'sub',
            'subs',
            'hd',
            'dvd',
            'bluray',
            '720p',
            '1080p',
            '2160p',
            'hdrip',
            'webrip',
            'web',
            'x264',
            'x265',
            'se',
            's',
            're',
            'fl',
            'e',
            'part',
            'episode',
            'complete',
            '1'
        ];

        if ($year) {
            $name = str_replace($year, '', $name);
        }

        // Remove episode markers
        $name = preg_replace('/S\d{1,2}E\d{1,2}.*/i', '', $name);

        // Replace separators
        $name = preg_replace('/[._-]+/', ' ', $name);

        // Remove junk words
        foreach ($removeWords as $word) {
            $name = preg_replace('/\b' . preg_quote($word, '/') . '\b/i', '', $name);
        }

        // Normalize spaces
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return $name;
    }

    protected function updateProcessedFileStatus($path,$tmdbId): void
    {
        DB::table('processed_files')
            ->where('path', $path)
            ->update(['tmdb_id' => $tmdbId, 'status' => 'synced']);
    }
}
