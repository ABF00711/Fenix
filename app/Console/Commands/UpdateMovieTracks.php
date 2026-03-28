<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use FFMpeg\FFProbe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateMovieTracks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'movie:update-tracks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update audio and subtitle tracks for all movies';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting movie tracks update...");

        // Create FFProbe instance
        $ffprobe = FFProbe::create([
            'ffprobe.binaries' => '/usr/bin/ffprobe', // adjust path if needed
        ]);

        // Fetch movies from DB
        $movies = DB::table('video_file')
            ->where('audio_tracks', null)
            ->orderBy('created_at', 'desc')
            ->get(['video_file_id', 'file_url']);
        $this->info("Found " . $movies->count() . " movies to process.");
        foreach ($movies as $movie) {
            $movieId = $movie->video_file_id;
            $fileUrl = $movie->file_url;

            $this->info("Processing movie ID: {$movieId}, File URL: {$fileUrl}");

            try {
                // Generate signed URL if using S3
                $signedUrl = getSignedMp4UrlFromS3($fileUrl);

                // Get tracks
                $tracks = $this->getMediaTracks($ffprobe, $signedUrl);

                // Update DB
                DB::table('video_file')
                    ->where('video_file_id', $movieId)
                    ->update([
                        'audio_tracks' => $tracks['audio'],
                        'subtitle_tracks' => $tracks['subtitle'],
                    ]);

                $this->info("Updated movie ID {$movieId} with audio: {$tracks['audio']}, subtitle: {$tracks['subtitle']}");

            } catch (\Exception $e) {
                $this->error("Failed to process movie ID {$movieId}: " . $e->getMessage());
            }
        }

        $this->info("All movies processed.");
    }

    // Generate signed URL (S3)
    

    // Extract audio and subtitle tracks
    private function getMediaTracks(FFProbe $ffprobe, $filePath)
{
    $streams = $ffprobe->streams($filePath)->all();

    $audioTracks = [];
    $subtitleTracks = [];

    foreach ($streams as $stream) {
        $codecType = $stream->get('codec_type');

        if ($codecType === 'audio') {
            $audioTracks[] = $stream->get('tags')['language'] ?? 'und';
        }

        if ($codecType === 'subtitle') {
            $subtitleTracks[] = $stream->get('tags')['language'] ?? 'und';
        }
    }

    return [
        'audio' => implode(',', $audioTracks),
        'subtitle' => implode(',', $subtitleTracks),
    ];
}

}
