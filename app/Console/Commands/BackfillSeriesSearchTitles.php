<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Series;
class BackfillSeriesSearchTitles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backfill-series-search-titles';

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
        Series::select('id', 'title', 'original_title')
            ->chunkById(1000, function ($items) {
                foreach ($items as $item) {
                    $item->search_title = $this->normalize($item->title);
                    $item->search_original_title = $this->normalize($item->original_title);
                    $item->save();
                    $this->info("Updated series ID: {$item->id} search title: ". $item->search_title);
                }
            });

        $this->info('Series search titles generated.');
    }

    private function normalize($value)
    {
        return strtolower(preg_replace('/[[:punct:]\s]+/', '', $value ?? ''));
    }
}
