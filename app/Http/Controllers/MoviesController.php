<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Models\VideoFile;
use App\Models\Video;
use App\Models\Series;
use App\Models\Season;
use App\Models\Star;
use App\Models\Genre;
use App\Models\Country;
use App\Models\Episode;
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

use function Aws\dir_iterator;

class MoviesController extends Controller
{
    /**
     * customer list
     */
    public function index(Request $request)
    {
        $page     = $request->page ?? 1;
        $search   = trim($request->search ?? '');
        $sort     = $request->sort ?? 'release';
        $order    = $request->order ?? 'DESC';
        $language = $request->language;
        $search = strtolower(
            preg_replace('/[[:punct:]\s]+/', '', $search)
        );

        $movies = Video::with('file:video_file_id,videos_id,file_url,audio_tracks,subtitle_tracks')
            ->has('file')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('search_title', 'LIKE', "%{$search}%")
                        ->orWhere('search_original_title', 'LIKE', "%{$search}%");
                });
            })
            ->when($language, function ($query) use ($language) {
                $query->whereHas('file', function ($q) use ($language) {
                    $q->whereJsonContains('audio_tracks', $language);
                });
            })
            ->orderBy($sort, $order)
            ->orderBy('videos_id', 'DESC')
            ->paginate(10, ['*'], 'page', $page);


        return Inertia::render('Movies/Index', ['movie_list' => $movies]);
    }

    public function search(Request $request)
    {
        $page     = $request->page ?? 1;
        $search   = trim($request->search ?? '');
        $sort     = $request->sort ?? 'id';
        $order    = $request->order ?? 'DESC';
        $language = $request->language;
        $search = strtolower(
            preg_replace('/[[:punct:]\s]+/', '', $search)
        );

        $movies = Video::with('file:video_file_id,videos_id,file_url,audio_tracks,subtitle_tracks')
            ->has('file')
            ->when($search, function ($query) use ($search) {
                $query->whereRaw(
                    "LOWER(
                                REPLACE(
                                REPLACE(
                                REPLACE(
                                REPLACE(title, '-', ''),
                                ':', ''),
                                ' ', ''),
                                '.', '')
                            ) LIKE ?",
                    ["%{$search}%"]
                )->orWhereRaw(
                    "LOWER(
                                REPLACE(
                                REPLACE(
                                REPLACE(
                                REPLACE(original_title, '-', ''),
                                ':', ''),
                                ' ', ''),
                                '.', '')
                            ) LIKE ?",
                    ["%{$search}%"]
                );
            })

            ->when($language, function ($query) use ($language) {
                $query->whereHas('file', function ($q) use ($language) {
                    $q->where('audio_tracks', 'LIKE', "%{$language}%");
                });
            })
            ->orderBy($sort, $order)
            ->orderBy('updated_at', 'DESC')
            ->paginate(10, ['*'], 'page', $page);

        return response()->json([
            'movie_list' => $movies
        ]);
    }


    public function detail(Request $request)
    {

        $video_id = $request->id;
        $movie = DB::table('videos')
            ->where('videos_id', $video_id)
            ->first();
        if (!$movie)  return response()->json(['success' => false, 'messege' => 'Not Found Movie']);
        $movie->video_file = DB::table('video_file')->where('videos_id', $video_id)->first();
        $str_director = "";
        if ($movie->director) {
            $directors = explode(',', $movie->director);
            $directors_name = DB::table('star')->select('star_name')->whereIn('star_id', $directors)->get();
            $directors = $directors_name->pluck('star_name')->implode(', ');
            $movie->director = $directors;
        } else $movie->director = '';
        if ($movie->genre) {
            $genres = explode(',', $movie->genre);
            $genres_name = DB::table('genre')->select('name')->whereIn('genre_id', $genres)->get();
            $genres = $genres_name->pluck('name')->implode(', ');
            $movie->genre = $genres;
        } else $movie->genre = '';
        return response()->json(['movie' => $movie]);
    }

    public function delete(Request $request)
    {
        $videos_ids = $request->ids;
        VideoFile::whereIn('videos_id',$videos_ids)->delete();
        Video::whereIn('videos_id',$videos_ids)->delete();        
        if (count($videos_ids) > 0) {
            return response()->json([
                'success' => true,
                'message' => 'Movie deleted successfully.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Movie delete error.',
            ]);
        }
    }

    public function upload(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|max:5242880', // adjust size
                'movie_id' => 'required|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
            ], 422);
        }
        $file = $request->file('file');
        $extension = $request->file('file')->getClientOriginalExtension();
        $video = Video::with('file')->find($request->movie_id);
        if ($video->file) {
            $storage_url = dirname($video->file->file_url);
            $file_name = basename($video->file->file_url);
        } else {
            $storage_url = "Movies/" . date("Y");
            $file_name = $request->movie_id . '_' . time() . '.' . $extension;
        }
        //TODO send storage server
        $path = Storage::disk('sharktech')->putFileAs(
            $storage_url,          // S3 folder
            $file,             // file object
            $file_name          // name on S3
        );
        if ($path) {
            if ($video->file) {
                $video_file = VideoFile::find($video->file->video_file_id);
                $video_file->file_url = $path;
                $video_file->source_type = $extension;
            } else {
                $video_file = new VideoFile();
                $video_file->file_url = $path;
                $video_file->videos_id = $request->movie_id;
                $video_file->source_type = $extension;
            }

            if ($video_file->save()) {
                // Optional: store path in DB or return response
                return response()->json([
                    'message' => "File uploaded successfully",
                    'movie_id' => $request->movie_id,
                    'success' => true,
                    'file_name' => $file_name,
                    'path' => $path,
                ]);
            } else {
                // Optional: store path in DB or return response
                return response()->json([
                    'message' => "File uploaded failed",
                    'success' => false
                ]);
            }
        }
    }



    public function import(Request $request)
    {
        return Inertia::render('Movies/Import');
    }

    public  function tmdbData(Request $request)
    {
        $type = $request->input('type', 'MovieByTitle');
        $search_str = $request->input('search_str', '');
        $search_year = $request->input('search_year', 2020);
        $page = $request->input('page', 1);
        $url = "";
        $key = env('TMDB_API_KEY');
        $tmdb_api = env('TMDB_API_SERVER');
        $media_type = 'movie';
        if ($type == 'MovieByTitle') {
            $url = "$tmdb_api/search/multi?api_key=$key&query=$search_str&page=$page";
        } else if ($type == 'PopularMovies') {
            $url = "$tmdb_api/movie/popular?api_key=$key&page=$page";
        } else if ($type == 'TopRatedMovies') {
            $url = "$tmdb_api/movie/top_rated?api_key=$key&page=$page";
        } else if ($type == 'MovieShowsbyYear') {
            $url = "$tmdb_api/discover/movie?api_key=$key&primary_release_year=$search_year&page=$page";
        } else if ($type == 'UncommingMovies') {
            $url = "$tmdb_api/movie/upcoming?api_key=$key&page=$page";
        } else if ($type == 'TVShowsByTitle') {
            $url = "$tmdb_api/search/tv?api_key=$key&query=$search_str&page=$page";
            $media_type = 'tv';
        } else if ($type == 'PopularTVShows') {
            $url = "$tmdb_api/tv/popular?api_key=$key&page=$page";
            $media_type = 'tv';
        } else if ($type == 'TopRatedTVShows') {
            $url = "$tmdb_api/tv/top_rated?api_key=$key&page=$page";
            $media_type = 'tv';
        } else if ($type == 'TVShowsbyYear') {
            $url = "$tmdb_api/discover/tv?api_key=$key&first_air_date_year=$search_year&page=$page";
            $media_type = 'tv';
        }
        $response = Http::get($url);
        $data = $response->json();


        if ($media_type == 'movie') {
            //Get all tmdb_ids from your local DB
            $existingIds = Video::with('file')->has('file')->pluck('tmdbid')->toArray();
            //Attach 'exist' field and thumbnail
            foreach ($data['results'] as &$movie) {
                $movie['exist'] = in_array($movie['id'], $existingIds);
                $movie['media_type'] = $media_type;
            }
        } else {
            $existingIds = Series::with('episodes')->has('episodes')->pluck('tmdb_id')->toArray();
            //Attach 'exist' field and thumbnail            
            foreach ($data['results'] as &$item) {
                $item['exist'] = in_array($item['id'], $existingIds);
                $item['media_type'] = $media_type;
            }
        }


        if ($data)
            return response()->json(['data' => $data, 'success' => true]);
        else return response()->json(['success' => false]);
    }

    public  function  importMovie(Request $request)
    {
        $tmdbId = $request->input('id');
        $tmdbType = $request->input('type', 'movie');
        if (!$tmdbId) return response()->json(['success' => false]);
        $data =  importTmdbData($tmdbId, $tmdbType);
        //TODO handle if video file exits
        if ($tmdbType == 'movie') {
            try {
                $request->validate([
                    'video_file' => 'required|file|max:5242880', // adjust size                   
                ]);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'errors' => $e->errors(),
                ], 422);
            }
            $file = $request->file('video_file');
            $extension = $request->file('video_file')->getClientOriginalExtension();
            $video = Video::with('file')->find($data->videos_id);
            if ($video->file) {
                $storage_url = dirname($video->file->file_url);
                $file_name = basename($video->file->file_url);
            } else {
                $storage_url = "Movies/" . date("Y");
                $file_name = $data->videos_id . '_' . time() . '.' . $extension;
            }
            //send storage server
            $path = Storage::disk('sharktech')->putFileAs(
                $storage_url,          // S3 folder
                $file,             // file object
                $file_name          // name on S3
            );
            if ($path) {
                if ($video->file) {
                    $video_file = VideoFile::find($video->file->video_file_id);
                    $video_file->file_url = $path;
                    $video_file->source_type = $extension;
                } else {
                    $video_file = new VideoFile();
                    $video_file->file_url = $path;
                    $video_file->videos_id = $data->videos_id;
                    $video_file->source_type = $extension;
                }

                if ($video_file->save()) {
                    // Optional: store path in DB or return response
                    return response()->json([
                        'message' => "File uploaded successfully",
                        'movie_id' => $data->videos_id,
                        'success' => true,
                        'file_name' => $file_name,
                        'path' => $path,
                    ]);
                } else {
                    // Optional: store path in DB or return response
                    return response()->json([
                        'message' => "File uploaded failed",
                        'success' => false
                    ]);
                }
            }
        } else if ($tmdbType == 'tv') {
            $existingEpisodes = Episode::where('series_id', $data->series_id)->first();
            if ($existingEpisodes) {
                return response()->json(['data' => $data, 'success' => true, 'message' => 'TV Show already imported.']);
            }
        }
        if ($data)  return response()->json(['data' => $data, 'success' => true]);
        else return response()->json(['success' => false]);
    }

    public function  editMovie(Request $request, $id =  null)
    {
        if ($id == null)
            return  response()->json(['success' => false]);
        $data =  Video::find($id);
        if ($data->genre) {
            $genre_id = explode(",", $data->genre);
            $genres = "";
            foreach ($genre_id  as  $index =>  $item) {
                $genre =  Genre::find($item);
                if ($index == 0) $genres .= $genre->name;
                else $genres .= " - " . $genre->name;
                $data->genre = $genres;
            }
        } else $data->genre = "";

        return Inertia::render('Movies/Edit', ['data' => $data]);
    }

    public function updateMovie(Request $request)
    {
        $video = Video::findOrFail($request->id);

        $video->title = $request->title;
        $video->original_title = $request->original_title;
        $video->is_paid = (int) $request->is_paid;
        $video->trailler_youtube_source = $request->trailler_youtube_source;
        $video->enable_download = (int) $request->enable_download;
        $video->video_quality = $request->video_quality;
        $video->description = $request->description;
        $video->release = $request->release;
        $video->imdbid = $request->imdbid;
        $video->tmdbid = $request->tmdb_id;


        //Normalize images
        $video->poster    = $this->normalizeImageUrl($request->bg_url);
        $video->thumbnail = $this->normalizeImageUrl($request->card_url);
        //$video->backdrop  = $this->normalizeImageUrl($request->bg_url);

        if ($video->save()) {
            return response()->json([
                'data' => $video,
                'success' => true,
                'message' => 'Movie updated successfully.',
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'Movie update failed.',
        ]);
    }

    public function getMovieTmdb(Request $request)
    {
        $tmdb_id = $request->tmdb_id;
        if (!$tmdb_id) return response()->json(['success' => false]);
        $key = env('TMDB_API_KEY');
        $tmdb_api = env('TMDB_API_SERVER');
        $url = "$tmdb_api/movie/$tmdb_id?api_key=$key&append_to_response=videos,images,credits&language=en-US";
        $response = Http::get($url);
        $data = $response->json();
        if ($data)
            return response()->json(['data' => $data, 'success' => true, 'message' => 'Movie data fetched successfully.']);
        else return response()->json(['success' => false, 'message' => 'Failed to fetch movie data.']);
    }

    public function matchIndex(Request $request)
    {
        $file_paths =  DB::table('processed_files')
            ->whereIn('status', ['sync_faild'])
            ->orderBy('created_at')->get();
        $videos = Video::doesntHave('file')->get();
        foreach ($videos as $index => $item) { {
                $genre = $item->genre ? explode(',', $item->genre) : null;
                if ($genre) {
                    $genre_list = Genre::whereIn('genre_id', $genre)->get();
                    $genre_str = "";
                    foreach ($genre_list as $index1 => $item1) {
                        if ($index1 != 0) $genre_str .= ", ";
                        $genre_str .= $item1->description;
                    }
                    $item->genre = $genre_str;
                } else  $item->genre = "";
            }
        }
        return Inertia::render('Movies/Match', ['file_paths' => $file_paths, 'videos' => $videos]);
    }

    public function matchByManual(Request $request)
    {
        $data = $request->data ?? [];
        foreach ($data as $item) {
            $newVideoFile = new VideoFile();
            $newVideoFile->videos_id =  $item['movie']['videos_id'];
            $newVideoFile->file_source =  'link';
            $newVideoFile->source_type =  'mp4';
            $newVideoFile->file_url =  $item['path']['path'];
            $newVideoFile->label =  $item['movie']['title'];
            if ($newVideoFile->save()) {
                DB::table('processed_files')->where('id', $item['path']['id'])->update(['status' => 'matched']);
            }
        }

        return response()->json(['success' => true]);
    }

    public  function syncByTmdb(Request $request)
    {
        $sync_data =  DB::table('processed_files')
            ->where('status', 'synced')
            ->where('type', 'movie')
            ->orderBy('created_at')
            ->limit(40)
            ->get();

        foreach ($sync_data as $item) {
            $check_video = Video::where('tmdbid', $item->tmdb_id)->first();
            if ($check_video == null) {
                if ($item->type != 'movie') {
                    $check_video = importTmdbData($item->tmdb_id, 'tv');
                } else {
                    $check_video = importTmdbData($item->tmdb_id);
                }
                if ($check_video == null)  continue;
            }

            $new_video_file =  new VideoFile();
            $new_video_file->videos_id = $check_video->videos_id;
            $new_video_file->file_source = 'link';
            $new_video_file->source_type = 'mp4';
            $new_video_file->file_url = $item->path;
            $new_video_file->label = $check_video->title;
            $new_video_file->audio_tracks = $item->audio_track;
            $new_video_file->save();
            DB::table('processed_files')->where('id', $item->id)->update(['status' => 'matched']);
        }
        return response()->json([
            'success' => true,
            'message' => 'Movie Sync successfully.',
        ]);
    }



    public  function syncByAI(Request $request)
    {
        $sync_data =  DB::table('processed_files')
            ->where('status', 'sync_faild')
            ->orderBy('created_at')
            ->limit(1)
            ->get();
        $basename = basename("BUNNYG/M/1946/El.Pirata.Hidalgo.1946.720p.DUAL-SE.mp4");
        $video_data = $this->checkInfo($basename);
        dd($video_data);
        foreach ($sync_data as $item) {
            //$basename = basename($item->path);
            $basename = basename("28/My.left.foot .the.story.of.christy.brown.(1989) Eng-se-1.mp4");
            dd($basename);
            DB::table('processed_files')->where('id', $item->id)->update(['status' => 'matched']);
        }
        return response()->json([
            'success' => true,
            'message' => 'Movie Sync successfully.',
        ]);
    }


    private function checkInfo($name)
    {
        $key = env('TMDB_API_KEY');
        $data = find_media_from_filename($name, $key);
        return  $data;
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


    function filter_tv_countries($countries)
    {
        $countries_name = '';
        for ($i = 0; $i < sizeof($countries); $i++) {
            if ($i > 0) {
                $countries_name .= ',';
            }
            $countries_name .= trim($countries[$i] ?? "");
        }
        return $countries_name;
    }
}
