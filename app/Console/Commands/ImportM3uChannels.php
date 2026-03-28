<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use App\Models\LiveTv;
use App\Models\LiveTvStream;
class ImportM3uChannels extends Command
{
    protected $signature = 'iptv:import';
    protected $description = 'Import IPTV channels from M3U playlist';

    public function handle()
    {
        $m3u = file_get_contents(storage_path('app/channels.m3u'));
        $lines = preg_split("/\r\n|\n|\r/", $m3u);

        $current = [];

        foreach ($lines as $index => $line) {
            $line = trim($line);
            if (str_starts_with($line, '#EXTINF')) {

                preg_match('/tvg-id="([^"]*)"/', $line, $tvgId);
                preg_match('/tvg-name="([^"]*)"/', $line, $tvgName);
                preg_match('/tvg-logo="([^"]*)"/', $line, $logo);
                preg_match('/group-title="([^"]*)"/', $line, $group);

                $name = trim(explode(',', $line, 2)[1] ?? '');

                $current = [
                    'name'       => $name,
                    'tvg_id'     => $tvgId[1] ?? null,
                    'tvg_name'   => $tvgName[1] ?? null,
                    'logo'       => $logo[1] ?? null,
                    'group'      => $group[1] ?? null,
                ];
            } elseif (filter_var($line, FILTER_VALIDATE_URL)) {

                $this->info(print_r($current, true));
                $channelId = Str::slug($current['tvg_name']);                
                $channel = LiveTv::where('channel_id', $channelId)->first();
                if (!$channel) {
                    $channel = new LiveTv();
                    $channel->channel_id = $channelId;
                    $channel->tv_name = $current['name'] ?? null;
                    $channel->thumbnail = $current['logo'] ?? null;
                    $channel->country = $current['group'] ?? null;
                    $channel->language = $current['group'];
                    $channel->publish = 1;
                    $channel->categories = $current['name'];
                    $channel->save();

                    $stream = LiveTvStream::where('live_tv_id', $channel->live_tv_id)
                        ->where('url', $line)
                        ->where('label', $current['tvg_name'])->first();

                    if (!$stream) {
                        $stream = new LiveTvStream();
                        $stream->live_tv_id = $channel->live_tv_id;
                        $stream->url = $line ?? null;
                        $stream->label = $current['tvg_name'] ?? null;
                        $stream->source = null;
                        $stream->quality = null;
                        $stream->save();
                    }
                }
                $current = [];
            }
        }

        $this->info('IPTV channels imported successfully.');
    }
}
