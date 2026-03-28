<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Episode;
use App\Models\User;
use App\Models\VideoFile;
use App\Models\Series;
use App\Models\Video;
use App\Models\Star;
use App\Models\Genre;
use App\Models\Country;
use App\Models\Season;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use DateTime;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Laravel\SerializableClosure\Serializers\Native;
use Pion\Laravel\ChunkUpload\Receiver\FileReceiver;
use Pion\Laravel\ChunkUpload\Handler\HandlerFactory;

class SeriesController extends Controller
{
    /**
     * customer list
     */
    public function index(Request $request): Response
    {
        $page  = $request->page ?? 1;
        $sort  = $request->sort ?? 'id';
        $order = $request->order ?? 'DESC';

        $search = trim($request->search);
        $normalizedSearch = strtolower(preg_replace('/[[:punct:]\s]+/', '', $search));

        $data = Series::when($normalizedSearch, function ($query) use ($normalizedSearch) {
            $query->where(function ($q) use ($normalizedSearch) {
                $q->where('search_title', 'LIKE', "%{$normalizedSearch}%")
                    ->orWhere('search_original_title', 'LIKE', "%{$normalizedSearch}%");
            });
        })
            ->orderBy($sort, $order)
            ->orderBy('updated_at', 'DESC')
            ->paginate(10, ['*'], 'page', $page);

        
        return Inertia::render('Series/Index', ['series' => $data]);
    }

    public function seriesEdit($id = null)
    {
        if ($id == null) return;
        $series = Series::with(['seasons.episodes'])->find($id);
        return Inertia::render('Series/SeriesEdit', ['data' => $series]);
    }

    public function seriesUpdate(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'title' => 'required|string|max:255',
            'seo_title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'description' => 'nullable|string',
            'release' => 'nullable|date',
            'rating' => 'nullable|string|max:10',
            'genre' => 'nullable|string|max:255',
            'card_url' => 'nullable|url',
            'tmdb_id' => 'nullable|integer',
            'imdb_id' => 'nullable|string',
            'firste_air_date' => 'nullable|date',
            'last_air_date' => 'nullable|date',
            'bg_url' => 'nullable|url',
        ]);

        $series = Series::find($request->id);
        if (!$series) {
            return response()->json([
                'success' => false,
                'message' => 'Series not found.',
            ]);
        }

        $series->title = $request->title;
        $series->slug = $request->slug;
        $series->seo_title = $request->seo_title;
        $series->release = $request->release;
        $series->genre = $request->genre;
        $series->country = $request->countries ? getCountries($request->countries) : '';
        $series->stars = $request->stars ? getStars($request->stars) : '';
        $series->original_title = $request->original_title;
        $series->description = $request->description;
        $series->vote_average = $request->vote_average;
        $series->rating = $request->vote_average;
        $series->thumbnail = $request->card_url;
        $series->backdrop = $request->bg_url;
        $series->tmdb_id = $request->tmdb_id;
        $series->imdb_id = $request->imdb_id;
        $series->first_air_date = $request->first_air_date;
        $series->release = $request->first_air_date;
        $series->last_air_date = $request->last_air_date;
        $series->backdrop = $this->normalizeImageUrl($request->bg_url);
        $series->thumbnail = $this->normalizeImageUrl($request->card_url);
        $series->save();

        return response()->json([
            'success' => true,
            'message' => 'Series updated successfully.',
        ]);
    }
    public function search(Request $request)
    {
        $page = $request->page;
        $sort = $request->sort ?? 'id'; // default sort if not provided
        $order = $request->order ?? 'DESC'; // default order
        $search = trim($request->search);

        // Remove all punctuation from search input
        $normalizedSearch = preg_replace('/[[:punct:]]+/', '', $search);
        $data = Series::whereRaw("REGEXP_REPLACE(title, '[[:punct:]]', '') LIKE ?", ["%{$normalizedSearch}%"])
            //->orWhereRaw("REGEXP_REPLACE(description, '[[:punct:]]', '') LIKE ?", ["%{$normalizedSearch}%"])
            ->orWhereRaw("REGEXP_REPLACE(original_title, '[[:punct:]]', '') LIKE ?", ["%{$normalizedSearch}%"])
            ->orderBy($sort, $order)
            ->orderBy('updated_at', 'DESC')
            ->paginate(10, ['*'], 'page', $page);

        return response()->json(['data' => $data]);
    }

    public function seriesDelete(Request $request)
    {

        $series = Series::whereIn('id', $request->ids)->delete();
        if ($series) {
            //TODO delete on S3 server
            return response()->json([
                'success' => true,
                'message' => 'Episode deleted successfully.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Episode delete error.',
            ]);
        }
    }

    public function getSeriesTmdb(Request $request)
    {
        $tmdb_id = $request->tmdb_id;
        if (!$tmdb_id) {
            return response()->json([
                'success' => false,
                'message' => 'TMDB ID is required.',
            ]);
        }

        $series = getTmdbSeriesData($tmdb_id);
        if (!$series) {
            return response()->json([
                'success' => false,
                'message' => 'Series not found.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Series imported.',
            'data' => $series,
        ]);
    }
    public function seasonDelete(Request $request)
    {

        $season = Season::whereIn('id', $request->ids)->delete();
        if ($season) {
            //TODO delete on S3 server
            return response()->json([
                'success' => true,
                'message' => 'Season deleted successfully.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Season delete error.',
            ]);
        }
    }

    public function seasonEdit($id = null)
    {
        if ($id == null) return;
        $season = Season::find($id);
        return Inertia::render('Series/SeasonEdit', ['data' => $season]);
    }
    public function seasonUpdate(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'season_number' => 'required|integer',
            'description' => 'nullable|string',
            'release_year' => 'nullable|integer',
            'series_id' => 'nullable|integer',
            'thumbnail' => 'nullable|string',
            'tmdb_id' => 'nullable|integer',
        ]);

        $season = Season::find($request->id);
        if (!$season) {
            return response()->json([
                'success' => false,
                'message' => 'Season not found.',
            ]);
        }

        $season->season_number = $request->season_number;
        $season->air_date = $request->air_date;
        $season->description = $request->description;
        $season->release_year = $request->release_year;
        $season->series_id = $request->series_id;
        $season->thumbnail = $request->thumbnail;
        $season->tmdb_id = $request->tmdb_id;
        $season->save();

        return response()->json([
            'success' => true,
            'message' => 'Season updated successfully.',
        ]);
    }

    public function getSeasonTmdb(Request $request)
    {
        $tmdb_id = $request->tmdb_id;
        $series_id = $request->series_id;
        $series = Series::find($series_id);
        if (!$series) {
            return response()->json([
                'success' => false,
                'message' => 'Series not found.',
            ]);
        }
        $season_number = $request->season_number;
        if (!$tmdb_id) {
            return response()->json([
                'success' => false,
                'message' => 'TMDB ID is required.',
            ]);
        }

        $season = getTmdbSeasonData($series->tmdb_id, $season_number);
        if (!$season) {
            return response()->json([
                'success' => false,
                'message' => 'Season not found.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Season imported.',
            'data' => $season,
        ]);
    }
    public function season($id = null)
    {
        if ($id == null) return;
        $series = Series::with(['seasons'])->find($id);
        return Inertia::render('Series/Season', ['series' => $series]);
    }

    public function episode($id = null)
    {
        if ($id === null) return;

        $seasons = Season::with([
            'episodes' => function ($q) {
                $q->selectRaw('
                MIN(id) as id,
                episode_number,
                season_id,
                MIN(series_id) as series_id,
                MIN(title) as title,
                MIN(source_type) as source_type,
                MIN(video_url) as video_url,
                MIN(run_time) as run_time,
                MIN(vote_average) as vote_average,
                MIN(still_path) as still_path,
                MIN(updated_at) as updated_at,
                MIN(release_date) as release_date
            ')
                    ->groupBy('episode_number', 'season_id')
                    ->orderBy('episode_number', 'asc');
            }
        ])->find($id);

        return Inertia::render('Series/Episode', ['seasons' => $seasons]);
    }

    public function episodeEdit($id = null)
    {
        if ($id == null) return;
        $episode = Episode::find($id);
        return Inertia::render('Series/EpisodeEdit', ['data' => $episode]);
    }
    public function episodeUpdate(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover' => 'nullable|string',
            'release_date' => 'nullable|date',
            'rating' => 'nullable|string|max:10',
            'episode_number' => 'nullable|integer',
            'video_url' => 'nullable|string|max:255',
            'tmdb_id' => 'nullable|integer',
            'source_type' => 'nullable|string|max:50',
            'subtitle_tracks' => 'nullable|string|max:50',
            'run_time' => 'nullable|integer',
            'season_id' => 'nullable|integer',
            'series_id' => 'nullable|integer',
        ]);

        $episode = Episode::find($request->id);
        if (!$episode) {
            return response()->json([
                'success' => false,
                'message' => 'Episode not found.',
            ]);
        }

        $episode->title = $request->title;
        $episode->description = $request->description;
        $episode->vote_average = $request->rating;
        $episode->video_url = $request->video_url;
        $episode->tmdb_id = $request->tmdb_id;
        $episode->source_type = $request->source_type;
        $episode->episode_number = $request->episode_number;
        $episode->still_path = $request->cover;
        $episode->subtitle_tracks = $request->subtitle_tracks;
        $episode->release_date = $request->release_date;
        $episode->season_id = $request->season_id;
        $episode->series_id = $request->series_id;
        $episode->run_time = $request->run_time;
        $episode->save();

        return response()->json([
            'success' => true,
            'message' => 'Episode updated successfully.',
        ]);
    }
    public function episodeDetail(Request $request)
    {
        $episode_id = $request->id;
        $episode = Episode::find($episode_id);
        if (!$episode)  return response()->json(['success' => false, 'messege' => 'Not Found Episode']);
        return response()->json(['success' => true, 'data' => $episode]);
    }

    public function getEpisodeTmdb(Request $request)
    {

        $series_id = $request->series_id;
        $season_id = $request->season_id;
        $episode_number = $request->episode_number;
        $series = Series::find($series_id);
        $season = Season::find($season_id);
        if (!$series || !$season) {
            return response()->json([
                'success' => false,
                'message' => 'Series or Season not found.',
            ]);
        }


        $episode = getEpisodeTmdbData($series->tmdb_id, $season->season_number, $episode_number);
        if (!$episode) {
            return response()->json([
                'success' => false,
                'message' => 'Episode not found.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Episode imported.',
            'data' => $episode,
        ]);
    }


    public function episodeUpload(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file',
                'episode_id' => 'nullable|integer',
                'season_id' => 'required|integer',
                'episode_number' => 'nullable|integer',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        // ✅ Chunk receiver
        $receiver = new FileReceiver(
            'file',
            $request,
            HandlerFactory::classFromRequest($request)
        );

        if (!$receiver->isUploaded()) {
            return response()->json(['message' => 'File not uploaded'], 400);
        }

        $save = $receiver->receive();

        // ✅ Still uploading chunks
        if (!$save->isFinished()) {
            return response()->json([
                'progress' => $save->handler()->getPercentageDone(),
                'success' => false
            ]);
        }

        // ✅ File upload completed
        $file = $save->getFile();
        $extension = $file->getClientOriginalExtension();

        $episode = Episode::find($request->episode_id);
        $season = Season::find($request->season_id);

        if (!$season) {
            return response()->json([
                'message' => 'Season not found',
                'success' => false
            ]);
        }

        // ✅ Determine storage path
        if ($episode) {
            $storage_url = dirname($episode->video_url);
            $file_name = basename($episode->video_url);
        } else {
            $storage_url = "Series/" . date("Y");
            $file_name = $season->series_id . '_' .
                $season->id . '_' .
                ($request->episode_number ?? 0) . '_' .
                time() . '.' . $extension;
            $episode = new Episode();
        }

        // ✅ Upload to S3 / Sharktech
        $path = Storage::disk('sharktech')->putFileAs(
            $storage_url,
            $file,
            $file_name . "mp4"
        );

        // ✅ Remove temp file
        if (file_exists($file->getPathname())) {
            unlink($file->getPathname());
        }


        if (!$path) {
            return response()->json([
                'message' => 'File upload failed',
                'success' => false
            ]);
        }

        // ✅ Save episode data
        $episode->source_type = "mp4";
        $episode->video_url = $path;
        $episode->series_id = $season->series_id;
        $episode->season_id = $season->id;
        $episode->episode_number = $request->episode_number ?? 0;
        $episode->title = $season->season_number . "-" . $episode->episode_number;

        $episode->save();

        return response()->json([
            'message' => 'File uploaded successfully',
            'success' => true,
            'file_name' => $file_name,
            'path' => $path
        ]);
    }

    public function episodeDelete(Request $request)
    {
        $episode = Episode::whereIn('id', $request->ids)->delete();
        if ($episode) {
            //TODO delete on S3 server
            return response()->json([
                'success' => true,
                'message' => 'Episode deleted successfully.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Episode delete error.',
            ]);
        }
    }

    public function suncSeriesByTmdb(Request $request)
    {

        $sync_data =  DB::table('processed_s_files')
            ->whereIn('status', ['synced', 'invalid_season'])
            ->orderBy('id')
            ->limit(200)
            ->get();
        foreach ($sync_data as $item) {
            if (!$item->series_tmdb) continue;
            $tmdb_data = Series::with(['seasons.episodes'])
                ->where('tmdb_id', $item->series_tmdb)
                ->first();
            if (!$tmdb_data)
                $tmdb_data = importTmdbData($item->series_tmdb, 'tv');
            $eposode_data = getEpisodeTmdbData($item->series_tmdb, $item->season_number, $item->episode_number);

            $season_id = 1;

            // ===============================
            // CASE: SEASONLESS (flag_season = 2)
            // ===============================
            if ($item->status == 'synced' && $item->flag_season == 2) {
                // Use first season (Season 1)
                $season = $tmdb_data->seasons->first();
                $season_id = $season->id;
            }
            // ===============================
            // CASE: TMDB HAS THIS SEASON (flag_season = 0)
            // ===============================
            else if ($item->status == 'synced' && $item->flag_season == 0) {
                $season = Season::where('tmdb_id', $item->season_tmdb)
                    ->where('series_id', $tmdb_data->id)
                    ->first();
                if ($season) {
                    $season_id = $season->id;
                } else {
                    // If season not found, skip this item
                    DB::table('processed_s_files')->where('id', $item->id)->update(['status' => 'invalid_season']);
                    continue;
                }
            }
            // ===============================
            // CASE: LOCAL SEASON EXISTS BUT TMDB DOES NOT HAVE SEASON (flag_season = 1)
            // Create fallback season
            // ===============================
            else if ($item->status == 'synced' && $item->flag_season == 1) {
                $season = Season::where('series_id', $tmdb_data->id)
                    ->where('season_number', $item->season_number)
                    ->first();

                if (!$season) {
                    $season = new Season();
                    $season->series_id = $tmdb_data->id;
                    $season->tmdb_id = $item->season_tmdb; // NULL but OK
                    $season->season_number = $item->season_number;
                    $season->save();
                }
                $season_id = $season->id;
            }

            // ===============================
            // CASE: invalid_season (fallback)
            // ===============================
            else if ($item->status == 'invalid_season') {

                if ($item->season_number) {
                    $season = Season::where('season_number', $item->season_number)
                        ->where('series_id', $tmdb_data->id)
                        ->first();
                }
                // fallback: first available season
                if (empty($season)) {
                    $season = Season::where('series_id', $tmdb_data->id)->first();
                }
                // if still empty, create season 1
                if (!$season) {
                    $season = new Season();
                    $season->series_id = $tmdb_data->id;
                    $season->season_number = 1;
                    $season->tmdb_id = null;
                    $season->save();
                }
                $season_id = $season->id;
            }
            $newEpisode = Episode::where('series_id', $tmdb_data->id)
                ->where('season_id', $season_id)
                ->where('episode_number', $item->episode_number)
                ->first();
            if (!$newEpisode) $newEpisode = new Episode();
            $videoPath = preg_replace('/\.mkv$/i', '.mp4', $item->path);

            $newEpisode->series_id = $tmdb_data->id;
            $newEpisode->season_id = $season_id;
            $newEpisode->source_type = 'mp4';
            $newEpisode->tmdb_id = $eposode_data['id'] ?? null;
            $newEpisode->run_time = $eposode_data['runtime'] ?? null;
            $newEpisode->title = $eposode_data['name'] ?? "Eposide - " . $item->episode_number;
            $newEpisode->vote_average = $eposode_data['vote_average'] ?? null;
            $newEpisode->still_path = $eposode_data['still_path']  ?? $tmdb_data->poster;
            $newEpisode->release_date = $eposode_data['air_date'] ?? null;
            $newEpisode->description = $eposode_data['overview'] ?? null;
            $newEpisode->video_url = $videoPath;
            $newEpisode->audio_tracks = $item->track;
            $newEpisode->episode_number = $item->episode_number;
            // dd($newEpisode);
            $newEpisode->save();

            DB::table('processed_s_files')->where('id', $item->id)->update(['status' => 'matched']);
        }
        return response()->json([
            'success' => true,
            'message' => 'Series Sync successfully.',
        ]);
    }

    private function normalizeImageUrl($url)
    {
        if (!$url) {
            return null;
        }

        if (str_starts_with($url, 'https://image.tmdb.org/')) {
            return '/' . basename($url);
        }

        return $url;
    }
}
