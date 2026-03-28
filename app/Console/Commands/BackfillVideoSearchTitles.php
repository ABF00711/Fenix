<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Video;
class BackfillVideoSearchTitles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backfill-video-search-titles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Video::select('videos_id', 'title', 'original_title')
            ->chunkById(1000, function ($videos) {
                foreach ($videos as $video) {                    
                    $video->search_title = $this->normalize($video->title);
                    $video->search_original_title = $this->normalize($video->original_title);
                    $video->save();
                    $this->info("Updated video ID: {$video->videos_id} search title: ". $video->search_title);
                }
            });

        $this->info('Search titles backfilled successfully.');
    }

    private function normalize($value)
    {
        return strtolower(preg_replace('/[[:punct:]\s]+/', '', $value ?? ''));
    }
}
