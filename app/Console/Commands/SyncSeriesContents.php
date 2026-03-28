<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncSeriesContents extends Command
{
    protected $signature = 'syncSeriesContents';
    protected $description = 'Extract series from file paths and fetch TMDB IDs';

    protected string $tmdbApiKey = '8b4ce723e3e4d640600df93d2b3dd7a6';

    public function handle(): int
    {
        $this->info('🔄 Syncing series TMDB IDs from file paths...');

        $files = DB::table('processed_s_files')
            ->whereIn('status', ['failed'])
            ->get();

        $this->info('Found ' . count($files) . ' files');

        foreach ($files as $file) {

            $ext = strtolower(pathinfo($file->path, PATHINFO_EXTENSION));
            if (!in_array($ext, ['mp4', 'mkv'])) {
                continue;
            }

            $seriesName = $this->extractSeriesName($file->path);

            if (!$seriesName) {
                $this->warn("⚠️ Could not extract series name from: {$file->path}");
                continue;
            }

            $tmdbId = $this->getTmdbSeriesId($seriesName);

            // Save or update in series table
            // DB::table('series')->updateOrInsert(
            //     ['name' => $seriesName],
            //     ['tmdb_id' => $tmdbId, 'updated_at' => now()]
            // );

            if ($tmdbId) {
                $this->info("✔ {$seriesName} → TMDB ID: {$tmdbId}");
            } else {
                $this->warn("⚠️ No TMDB ID found for {$seriesName}");
            }
        }

        $this->info('✅ Series sync finished');
        return Command::SUCCESS;
    }

    /**
     * Extract series name from a file path
     */
    protected function extractSeriesName(string $path): ?string
    {
        $path = str_replace('\\', '/', $path); // normalize separators
        $parts = explode('/', $path);

        // Look for common series folder patterns
        foreach ($parts as $i => $part) {
            if (preg_match('/Series|S\d|Season|T\d/i', $part)) {
                // Usually the next folder is series name
                if (isset($parts[$i + 1])) {
                    return $this->cleanSeriesName($parts[$i + 1]);
                }
            }
        }

        // Fallback: use the parent folder of the file
        $filenameParent = $parts[count($parts) - 2] ?? null;
        if ($filenameParent) {
            return $this->cleanSeriesName($filenameParent);
        }

        return null;
    }

    /**
     * Clean series name from filename/folder
     */
    protected function cleanSeriesName(string $name): string
    {
        $name = str_replace(['_', '.'], ' ', $name); // replace separators with space
        return trim($name);
    }

    /**
     * Fetch TMDB series ID by name
     */
    protected function getTmdbSeriesId(string $title): ?int
    {
        $response = Http::timeout(10)->get('https://api.themoviedb.org/3/search/tv', [
            'api_key'  => $this->tmdbApiKey,
            'query'    => $title,
            'language' => 'en-US',
            'page'     => 1
        ]);

        if (!$response->successful()) {
            return null;
        }

        $results = $response->json('results', []);
        if (empty($results)) {
            return null;
        }

        // Pick best match by similarity
        $bestScore  = 0;
        $bestResult = null;

        foreach ($results as $item) {
            $candidate = $item['name'] ?? '';
            similar_text(mb_strtolower($title), mb_strtolower($candidate), $percent);

            if ($percent > $bestScore) {
                $bestScore  = $percent;
                $bestResult = $item;
            }
        }

        return ($bestScore >= 60 && $bestResult) ? $bestResult['id'] : null;
    }
}
