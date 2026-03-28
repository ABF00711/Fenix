<?php


use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Models\VideoFile;
use App\Models\Video;
use App\Models\User;
use App\Models\Series;
use App\Models\Season;
use App\Models\Popular;
use App\Models\Star;
use App\Models\Genre;
use App\Models\Country;
use App\Models\LiveTv;
use App\Models\LiveTvStream;
use App\Models\Oscar;
use App\Models\Saga;
use App\Models\TopRates;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

define('TMDB_IMAGE_W300', 'https://image.tmdb.org/t/p/w300');
define('TMDB_IMAGE_W1280', 'https://image.tmdb.org/t/p/w1280');

if (!function_exists('getRealTitle')) {
    function getRealTitle($filename)
    {
        // Remove extension ONLY if it’s at the very end (e.g., ".mp4")
        $filename = preg_replace('/\.[a-z0-9]{2,4}$/i', '', $filename);

        // Split by dot, underscore, or multiple spaces
        $parts = preg_split('/[.\s_]+/', $filename);

        // Common unwanted words (case-insensitive)
        $removeWords = [
            '1080p',
            '720p',
            '480p',
            '2160p',
            '4k',
            'hdrip',
            'webrip',
            'bluray',
            'brrip',
            'dvdrip',
            'ds',
            'x264',
            'x265',
            'h264',
            'h265',
            'aac',
            'mp4',
            'mkv',
            'avi',
            'cam',
            'hdr',
            'uhd'
        ];

        $titleParts = [];

        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') continue;

            // Skip if it's a year
            // if (preg_match('/^(19|20)\d{2}$/', $p)) continue;

            // Skip if it’s one of the “technical tags”
            if (in_array(strtolower($p), $removeWords)) continue;

            // Keep the rest
            $titleParts[] = $p;
        }

        // Combine everything
        $title = implode(' ', $titleParts);

        // Capitalize each word
        $title = ucwords(mb_strtolower($title, 'UTF-8'));

        return $title;
    }
}

/**
 * Fetch full movie or series info from TMDB using title (and optionally year)
 */

function find_media_from_filename(string $filename, string $api_key): ?array
{
    $info = parse_filename($filename);
    $query = preg_replace('/\s+/', ' ', trim($info['title_guess']));
    if (!$query) return null;

    // Try movie (English then Spanish)
    $movie = search_tmdb_best($query, $info['year'], $api_key, 'movie', 'en-US');
    if (!$movie) $movie = search_tmdb_best($query, $info['year'], $api_key, 'movie', 'en-US');
    if ($movie) return ['type' => 'movie', 'result' => $movie];

    // Try TV show (English then Spanish)
    $tv = search_tmdb_best($query, $info['year'], $api_key, 'tv', 'en-US');
    if (!$tv) $tv = search_tmdb_best($query, $info['year'], $api_key, 'tv', 'en-US');
    if ($tv) return ['type' => 'tv', 'result' => $tv];

    return null;
}


// -------------------------------------------
// PARSING HELPERS
// -------------------------------------------

function parse_filename(string $filename): array
{
    $base = pathinfo($filename, PATHINFO_FILENAME);

    // detect season/episode
    if (preg_match('/s(\d{1,2})e(\d{1,2})/i', $base, $m)) {
        $season = (int)$m[1];
        $episode = (int)$m[2];
        $base = preg_replace('/s\d{1,2}e\d{1,2}/i', '', $base);
    } else {
        $season = $episode = null;
    }

    // detect year
    $year = null;
    if (preg_match('/(19|20)\d{2}/', $base, $y)) {
        $year = (int)$y[0];
        $base = str_replace($y[0], '', $base);
    }

    $title_guess = strip_noise($base);
    return [
        'title_guess' => $title_guess,
        'year' => $year,
        'season' => $season,
        'episode' => $episode,
    ];
}

function strip_noise(string $s): string
{
    $noise = [
        '1080p',
        '720p',
        '480p',
        '2160p',
        'x264',
        'x265',
        'h264',
        'h265',
        'bluray',
        'bdrip',
        'webrip',
        'web-dl',
        'hdrip',
        'dvdrip',
        'dvdr',
        'limited',
        'repack',
        'proper',
        'subs',
        'sub',
        'subtitled',
        'latino',
        'espanol',
        'castellano',
        'dual',
        'dual-audio',
        'dual_audio',
        'dual-se',
        'multi-audio',
        'audio latino',
        'audio ingles',
        'spanish',
        'english',
        'eng',
        'esp',
        'hd',
        'uhd',
        'hdr',
        'remastered',
        'extended',
        'unrated',
        'theatrical',
        'imax',
        'hmax',
        'hdtv',
        'web',
        'yts',
        'yify'
    ];

    // remove noise words
    $pattern = '/\b(' . implode('|', array_map('preg_quote', $noise)) . ')\b/i';
    $s = preg_replace($pattern, '', $s);

    // remove trailing short tags like -SE, -LAT, etc.
    $s = preg_replace('/[-_.](SE|ES|EN|LAT|DUAL|MULTI)$/i', '', $s);

    // remove short tags in brackets or parentheses
    $s = preg_replace('/\[[^\]]{1,15}\]|\([^\)]{1,15}\)/', '', $s);

    // normalize separators
    $s = preg_replace('/[-_.]+/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', trim($s));

    return trim($s);
}


// -------------------------------------------
// TMDB SEARCH HELPERS
// -------------------------------------------

function search_tmdb_best(string $query, ?int $year, string $api_key, string $type = 'movie', string $lang = 'en-US'): ?array
{
    $query_enc = urlencode($query);
    // Step 1: Try search WITH year
    $url = "https://api.themoviedb.org/3/search/$type?api_key=$api_key&language=$lang&query=$query_enc";
    if ($year && $type === 'movie') {
        $url_with_year = $url . "&year=$year";
    } elseif ($year && $type === 'tv') {
        $url_with_year = $url . "&first_air_date_year=$year";
    } else {
        $url_with_year = $url;
    }

    $results = fetch_tmdb_results($url_with_year);

    // Step 2: If no result, retry WITHOUT year filter
    if (empty($results) && $year) {
        $results = fetch_tmdb_results($url);
    }

    if (empty($results)) return null;

    // Step 3: Pick best match by similarity and year closeness

    $best = null;
    $bestScore = 0.0;

    foreach ($results as $r) {
        $title = $r['title'] ?? $r['name'] ?? '';
        $score = similarity_score($query, $title);

        // compute year closeness bonus
        $rYear = null;
        if (!empty($r['release_date'])) $rYear = (int)substr($r['release_date'], 0, 4);
        if (!empty($r['first_air_date'])) $rYear = (int)substr($r['first_air_date'], 0, 4);

        if ($year && $rYear) {
            $diff = abs($rYear - $year);
            if ($diff == 0) $score += 10;     // exact year
            elseif ($diff == 1) $score += 7;  // ±1 year difference
            elseif ($diff == 2) $score += 4;  // ±2 years difference
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $r;
        }
    }

    if ($best) $best['_type'] = $type;
    return $best;
}


// -------------------------------------------
// UTILITIES
// -------------------------------------------

// helper for fetching results safely
function fetch_tmdb_results(string $url): array
{
    $json = @file_get_contents($url);
    if (!$json) return [];
    $data = json_decode($json, true);
    return $data['results'] ?? [];
}

function similarity_score(string $a, string $b): float
{
    // Normalize accent-insensitive comparison
    $a = normalize_accents($a);
    $b = normalize_accents($b);
    similar_text(strtolower($a), strtolower($b), $percent);
    return $percent;
}

function normalize_accents(string $s): string
{
    $trans = [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'Á' => 'A',
        'É' => 'E',
        'Í' => 'I',
        'Ó' => 'O',
        'Ú' => 'U',
        'ñ' => 'n',
        'Ñ' => 'N'
    ];
    return strtr($s, $trans);
}


function getStars($list)
{
    $stars = "";
    foreach ($list as $index => $item) {
        $star =  Star::where('star_id', $item['id'])->first();
        if (!$star) {
            $star = new Star();
            $star->star_id = $item['id'];
            $star->star_name = $item['name'];
            $star->original_name = $item['original_name'];
            $star->profile_path = $item['profile_path'];
            $star->slug = Str::slug($item['name']);
            $star->save();
        }
        if ($index != 0) {
            $stars = $stars . "," . $star->star_id;
        } else {
            $stars = $stars . $star->star_id;
        }
    }


    return $stars;
}
function getDirectors($list)
{
    $stars = "";
    $flag_index = false;
    foreach ($list as $item) {
        if ($item['job'] == 'Director' || $item['department'] == 'Directing') {
            $star =  Star::where('star_name', $item['name'])->first();
            if (!$star) {
                $star = new Star();
                $star->star_id = $item['id'];
                $star->star_name = $item['name'];
                $star->original_name = $item['original_name'];
                $star->profile_path = $item['profile_path'];
                $star->slug = Str::slug($item['name']);
                $star->save();
            }
            if ($flag_index) {
                $stars = $stars . "," . $star->star_id;
            } else {
                $stars = $stars . $star->star_id;
                $flag_index = true;
            }
        }
    }
    return  $stars;
}
function getWriters($list)
{
    $stars = "";
    $flag_index = false;
    foreach ($list as $item) {
        if ($item['department'] == 'Writing') {
            $star =  Star::where('star_name', $item['name'])->first();
            if (!$star) {
                $star = new Star();
                $star->star_id = $item['id'];
                $star->star_name = $item['name'];
                $star->original_name = $item['original_name'];
                $star->profile_path = $item['profile_path'];
                $star->slug = Str::slug($item['name']);
                $star->save();
            }
            if ($flag_index) {
                $stars = $stars . "," . $star->star_id;
            } else {
                $stars = $stars . $star->star_id;
                $flag_index = true;
            }
        }
    }
    return  $stars;
}

function getCountries($list)
{

    $countries = "";
    foreach ($list as $index => $item) {
        $country =  Country::where('iso_3166_1', $item['iso_3166_1'])->first();
        if (!$country) {
            $country = new Country();
            $country->name = $item['name'];
            $country->description = $item['name'];
            $country->iso_3166_1 = $item['iso_3166_1'];
            $country->publication = 1;
            $country->slug = Str::slug($item['name']);
            $country->save();
        }
        if ($index != 0) {
            $countries = $countries . "," . $country->country_id;
        } else {
            $countries = $countries . $country->country_id;
        }
    }
    return  $countries;
}

function getGenres($list)
{
    $genres = "";
    foreach ($list as $index => $item) {
        $genre =  Genre::where('genre_id', $item['id'])->first();
        if (!$genre) {
            $genre = new Genre();
            $genre->genre_id = $item['id'];
            $genre->name = $item['name'];
            $genre->description = $item['name'];
            $genre->slug = Str::slug($item['name']);
            $genre->save();
        }
        if ($index != 0) {
            $genres = $genres . "," . $genre->genre_id;
        } else {
            $genres = $genres . $genre->genre_id;
        }
    }
    return  $genres;
}



function  importTmdbData($tmdbId, $tmdbType = 'movie')
{

    if (!$tmdbId) return response()->json(['success' => false]);
    $url = "";
    $key = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');
    if ($tmdbType == 'movie') {
        $url = "$tmdb_api/movie/{$tmdbId}?api_key=$key&append_to_response=videos,images,credits&language=en-US";
        $response = Http::get($url);
        $data = $response->json();
        if (!isset($data['title'])) return null;
        $newVideo = new Video();
        $newVideo->imdbid =  $data['imdb_id'] ?? null;
        $newVideo->tmdbid = $data['id'];
        $newVideo->title =  $data['title'] ?? '';
        $newVideo->original_title =  $data['original_title'] ?? '';
        $newVideo->seo_title =  $data['title'] ?? '';
        $newVideo->publication =  1;
        $newVideo->enable_download =  0;
        $newVideo->imdb_rating =  $data['vote_average'] ?? '';
        $newVideo->slug =  $newVideo->title ? Str::slug($newVideo->title) : '';
        $newVideo->description = "<p>" . $data['overview'] . "</p>";
        $newVideo->stars = $data['credits']['cast'] ? getStars($data['credits']['cast']) : '';
        $newVideo->director = $data['credits']['crew'] ?  getDirectors($data['credits']['crew']) : '';
        $newVideo->writer = $data['credits']['crew'] ? getWriters($data['credits']['crew']) : '';
        $newVideo->country = $data['production_countries'] ? getCountries($data['production_countries']) : '';
        $newVideo->genre = $data['genres'] ? getGenres($data['genres']) : '';
        $newVideo->runtime = isset($data['runtime']) ? $data['runtime'] . ' Min' : '';
        $newVideo->rating = $data['vote_average'] ?? '';
        $newVideo->release = ($data['release_date']) ?? null;
        if ($data['release_date'] == "") $newVideo->release = null;
        $newVideo->thumbnail = $data['poster_path'];
        $newVideo->poster = $data['backdrop_path'];
        $trailers = collect($data['videos']['results'])
            ->filter(fn($v) => $v['type'] === 'Trailer' && $v['site'] === 'YouTube')
            ->values();
        if (count($trailers) > 0) {
            $newVideo->trailler_youtube_source = "https://www.youtube.com/watch?v=" . $trailers[0]['key'];
        } else  $newVideo->trailler_youtube_source = "";
        if ($newVideo->save()) {
            return $newVideo;
        } else return null;
    } else {
        $url = "$tmdb_api/tv/{$tmdbId}?api_key=$key&append_to_response=videos,images,credits&language=en-US";
        $response = Http::get($url);
        $data = $response->json();
        $newSeries  = new Series();
        if (!isset($data['id'])) return response()->json(['success' => false]);
        $newSeries->tmdb_id = $data['id'];
        $newSeries->title = $data['name'] ?? '';
        $newSeries->original_title = $data['original_name'] ?? '';
        $newSeries->seo_title =  $data['name'] ?? '';
        $newSeries->publication =  1;
        $newSeries->first_air_date = !empty($data['first_air_date'])
            ? date('Y-m-d', strtotime($data['first_air_date']))
            : null;

        $newSeries->last_air_date = !empty($data['last_air_date'])
            ? date('Y-m-d', strtotime($data['last_air_date']))
            : null;

        $newSeries->release =  $newSeries->first_air_date;
        $newSeries->vote_average =  $data['vote_average'] ?? 0.0;
        $newSeries->slug =  $newSeries->title ? Str::slug($newSeries->title) : '';
        $newSeries->description = $data['overview'] ?? '';
        $newSeries->poster = $data['backdrop_path'] ?? '';
        $newSeries->backdrop = $data['backdrop_path'] ?? '';
        $newSeries->cover = $data['poster_path'] ?? '';
        $newSeries->thumbnail = $data['poster_path'] ?? '';
        $cast = data_get($data, 'credits.cast', []);
        $crew = data_get($data, 'credits.crew', []);
        $genres = data_get($data, 'genres', []);

        $newSeries->stars    = !empty($cast)   ? getStars($cast)       : '';
        $newSeries->director = !empty($crew)   ? getDirectors($crew)   : '';
        $newSeries->writer   = !empty($crew)   ? getWriters($crew)     : '';
        $newSeries->genre    = !empty($genres) ? getGenres($genres)    : '';
        $newSeries->country = $data['production_countries'] ? getCountries($data['production_countries']) : '';
        if ($newSeries->save()) {
            if (count($data['seasons']) > 0) {
                foreach ($data['seasons'] as $item) {
                    $newSeasons = new Season();
                    $newSeasons->series_id = $newSeries->id;
                    $newSeasons->season_number = $item['season_number'];
                    $newSeasons->description = $item['overview'];
                    $newSeasons->air_date = $item['air_date'];
                    $newSeasons->tmdb_id = $item['id'];
                    $newSeasons->thumbnail = $item['poster_path'] ? 'https://image.tmdb.org/t/p/w300/' . $item['poster_path'] : null;
                    $newSeasons->release_year = $item['air_date'] ? explode("-", $item['air_date'])[0] : null;
                    $newSeasons->save();
                }
            } else {
                $newSeries->has_season = 0;
                $newSeries->save();
            }
            $return_data = Series::with(['seasons', 'episodes'])->where('id', $newSeries->id)->first();
            return $return_data;
        } else return null;
    }
}

function  getTmdbSeriesData($tmdbId)
{

    if (!$tmdbId) return response()->json(['success' => false]);
    $url = "";
    $key = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');
    $url = "$tmdb_api/tv/{$tmdbId}?api_key=$key&append_to_response=videos,images,credits,external_ids&language=en-US";
    $response = Http::get($url);
    $data = $response->json();
    return $data;
}

function  getTmdbSeasonData($tmdbId, $season_number = 1)
{

    if (!$tmdbId) return response()->json(['success' => false]);
    $url = "";
    $key = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');
    $url = "$tmdb_api/tv/{$tmdbId}/season/{$season_number}?api_key=$key&append_to_response=videos,images,credits,external_ids&language=en-US";
    $response = Http::get($url);
    $data = $response->json();
    return $data;
}

function  getEpisodeTmdbData($series_id, $season_number = 1, $episode_number = 1)
{

    if (!$series_id) return response()->json(['success' => false]);
    $url = "";
    $key = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');
    null;

    $url = "$tmdb_api/tv/{$series_id}/season/{$season_number}/episode/$episode_number?api_key=$key&append_to_response=videos,images,credits";
    $response = Http::get($url);
    $data = $response->json();
    if (!isset($data['id'])) return null;
    return $data;
}


function getSignedMp4UrlFromS3($filePath, $expiresInMinutes =  3600)
{
    if ($filePath ==  null)
        return response()->json([
            'success' => false,
            'message' => 'Movie get error.',
        ]);
    /** @var \Illuminate\Filesystem\AwsS3V3Adapter|\Illuminate\Filesystem\FilesystemAdapter $disk */
    $disk = Storage::disk('sharktech');
    $signed = $disk->temporaryUrl($filePath, now()->addMinutes($expiresInMinutes));
    return $signed;
}

function get_tmdb_ids_from_path($file_path)
{
    $tmdb_api_key = env('TMDB_API_KEY');
    // Extract series name and season number from the path
    $parts = explode('/', $file_path);

    if (count($parts) < 3) return null;

    $series_folder = $parts[1];
    $series_name = str_replace('.', ' ', $series_folder);
    $season_number = intval($parts[2]);

    // Search series
    $search_url = "https://api.themoviedb.org/3/search/tv?api_key={$tmdb_api_key}&query=" . urlencode($series_name);
    $search_response = file_get_contents($search_url);
    $search_data = json_decode($search_response, true);

    if (empty($search_data['results'])) return  null;

    $series = $search_data['results'][0];
    $series_id = $series['id'];
    $series_name = $series['name'];

    $result = [
        'series_id' => $series_id,
        'series_name' => $series_name,
        'series_url' => "https://www.themoviedb.org/tv/{$series_id}-" . str_replace(' ', '-', strtolower($series_name))
    ];

    // Get series details to validate season
    $series_info_url = "https://api.themoviedb.org/3/tv/{$series_id}?api_key={$tmdb_api_key}";
    $series_info = json_decode(file_get_contents($series_info_url), true);

    if ($season_number > 0) {
        if ($season_number > $series_info['number_of_seasons']) {
            $result['season_error'] = "Season {$season_number} not found. Series has only {$series_info['number_of_seasons']} seasons.";
        } else {
            $season_url = "https://api.themoviedb.org/3/tv/{$series_id}/season/{$season_number}?api_key={$tmdb_api_key}";
            $season_data = json_decode(file_get_contents($season_url), true);

            $result['season_id'] = $season_data['id'] ?? null;
            $result['season_name'] = $season_data['name'] ?? "Season {$season_number}";
            $result['season_url'] = "https://www.themoviedb.org/tv/{$series_id}/season/{$season_number}";
        }
    }

    return $result;
}


function syncPopular()
{
    $apiKey = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');

    Popular::truncate();

    $moviesCount = 0;
    $seriesCount = 0;
    $moviesLimit = 10;
    $seriesLimit = 10;

    $moviePage = 1;
    $seriesPage = 1;

    // -------------------------------
    // Fetch popular movies until 10 4K
    // -------------------------------
    while ($moviesCount < $moviesLimit) {
        $response = Http::get($tmdb_api . "/movie/popular", [
            'api_key' => $apiKey,
            'page' => $moviePage,
        ]);

        $movies = $response->json()['results'] ?? [];
        if (empty($movies)) break;

        foreach ($movies as $movie) {
            if ($moviesCount >= $moviesLimit) break;

            $backdrop_path = $movie['backdrop_path'];
            if (!$backdrop_path) continue;

            $image_url = "https://image.tmdb.org/t/p/original" . $backdrop_path;
            $img_content = Http::get($image_url)->body();
            if (!$img_content) continue;

            $size = getimagesizefromstring($img_content);
            if ($size[0] >= 3840 && $size[1] >= 2160) {
                $p = new Popular();
                $p->tmdb_id = $movie['id'];
                $p->title = $movie['title'];
                $p->poster_path = $backdrop_path;
                $p->type = 'movie';
                $p->save();
                $moviesCount++;
            }
        }

        $moviePage++;
    }

    // -------------------------------
    // Fetch popular TV series until 10 4K
    // -------------------------------
    while ($seriesCount < $seriesLimit) {
        $response = Http::get($tmdb_api . "/tv/popular", [
            'api_key' => $apiKey,
            'page' => $seriesPage,
        ]);

        $series = $response->json()['results'] ?? [];
        if (empty($series)) break;

        foreach ($series as $show) {
            if ($seriesCount >= $seriesLimit) break;

            $backdrop_path = $show['backdrop_path'];
            if (!$backdrop_path) continue;

            $image_url = "https://image.tmdb.org/t/p/original" . $backdrop_path;
            $img_content = Http::get($image_url)->body();
            if (!$img_content) continue;

            $size = getimagesizefromstring($img_content);
            if ($size[0] >= 3840 && $size[1] >= 2160) {
                $p = new Popular();
                $p->tmdb_id = $show['id'];
                $p->title = $show['name'];
                $p->poster_path = $backdrop_path;
                $p->type = 'tv';
                $p->save();
                $seriesCount++;
            }
        }

        $seriesPage++;
    }

    return ['movies' => $moviesCount, 'series' => $seriesCount];
}

function syncTopRate()
{

    $apiKey = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');

    TopRates::truncate();
    for ($i = 1; $i <= 10; $i++) {
        $response = Http::get($tmdb_api . "/movie/top_rated", [
            'api_key' => $apiKey,
            'page' => $i,
        ]);

        $movies = $response->json()['results'];

        foreach ($movies as $movie) {
            $p = new TopRates();
            $p->tmdb_id = $movie['id'];
            $p->title = $movie['title'];
            $p->poster_path = $movie['poster_path'];
            $p->type = 'movie';
            $p->save();
        }

        $response = Http::get($tmdb_api . "/tv/top_rated", [
            'api_key' => $apiKey,
            'page' => 1,
        ]);
        $series = $response->json()['results'];
        foreach ($series as $movie) {
            $p = new TopRates();
            $p->tmdb_id = $movie['id'];
            $p->title = $movie['name'];
            $p->poster_path = $movie['poster_path'];
            $p->type = 'tv';
            $p->save();
        }
    }


    return true;
}

function syncOscar()
{

    $apiKey = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');

    Oscar::truncate();
    for ($i = 1; $i < 10; $i++) {
        $response = Http::get("$tmdb_api/list/285?api_key=$apiKey&page=$i");

        $movies = $response->json()['items'];

        foreach ($movies as $movie) {
            $p = new Oscar();
            $p->tmdb_id = $movie['id'];
            $p->title = $movie['title'];
            $p->poster_path = $movie['poster_path'];
            $p->type = $movie['media_type'];
            $p->save();
        }
    }

    return true;
}


function syncSaga()
{

    $apiKey = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');

    // STEP 1: Find keyword ID
    $keyword = "saga"; // you can also try: "franchise", "collection", etc.
    $urlKeyword = "$tmdb_api/search/keyword?api_key=$apiKey&query=$keyword";

    $keywordResponse = file_get_contents($urlKeyword);
    $keywordData = json_decode($keywordResponse, true);

    if (empty($keywordData['results'])) {
        die("No keyword found.");
    }
    Saga::truncate();
    foreach ($keywordData['results'] as $kw) {
        $keywordId = $kw['id'];
        $urlDiscover = "$tmdb_api/discover/tv?api_key=$apiKey&with_keywords=$keywordId&sort_by=popularity.desc";
        $discoverResponse = file_get_contents($urlDiscover);
        $discoverData = json_decode($discoverResponse, true);
        // Show titles only
        foreach ($discoverData['results'] as $show) {
            $p = new Saga();
            $p->tmdb_id = $show['id'];
            $p->title = $show['name'];
            $p->poster_path = $show['poster_path'];
            $p->type = 'tv';
            $p->save();
        }
    }
    return json_encode(['success' => true]);
}


function importLiveChannel()
{
    // ---------------- Load IPTV-org API ----------------
    $streams = Http::get('https://iptv-org.github.io/api/streams.json')->json();
    $channels = Http::get('https://iptv-org.github.io/api/channels.json')->json();
    $logos = Http::get('https://iptv-org.github.io/api/logos.json')->json();
    $countries = Http::get('https://iptv-org.github.io/api/countries.json')->json();
    $languages = Http::get('https://iptv-org.github.io/api/languages.json')->json();

    // ---------------- Lookup dictionaries ----------------
    $channelsDict = [];
    foreach ($channels as $c) {
        $channelsDict[$c['id']] = $c;
    }

    $countriesDict = [];
    foreach ($countries as $c) {
        $countriesDict[$c['code']] = $c;
    }

    $languagesDict = [];
    foreach ($languages as $l) {
        $languagesDict[$l['code']] = $l;
    }

    // Group logos per channel
    $logosDict = [];
    foreach ($logos as $logo) {
        $channel = $logo['channel'];
        if (!isset($logosDict[$channel])) {
            $logosDict[$channel] = [];
        }
        $logosDict[$channel][] = $logo['url'];
    }

    // ---------------- Filter valid streams ----------------
    $validStreams = array_filter($streams, fn($s) => !empty($s['channel']));

    // ---------------- Define your whitelist ----------------
    $keywords = [
        'Danz',
        'Movistar',
        'Movistar plus',
        'direct TV',
        'gol',
        'mega',
        'gol tv',
        'premier league',
        'Sky',
        'sky sport',
        'Tv3',
        'Canal +',
        'Bein sport',
        'MLS',
        'NBA',
        'MLB',
        'FOX',
        'Bally sports',
        'NBC sports',
        'ESPN',
        'Dominican',
        'USA',
        'Disney',
        'PPV',
        'UFC',
        'WWE',
        'RAW',
        'HBO',
        'Colombian',
        'RT Rusia',
        'Formula 1',
        'Miami Inter',
        'Spain'
    ];

    $allowedCountries = [
        'ES', // Spain
        'DO', // Dominican Republic
        'US', // USA
        'CO', // Colombia
        'RU', // Russia
    ];

    // ---------------- Filter streams ----------------
    $filteredStreams = array_filter($validStreams, function ($s) use ($channelsDict, $keywords, $countriesDict, $allowedCountries) {
        $channelId = $s['channel'];
        if (!isset($channelsDict[$channelId])) return false;

        $ch = $channelsDict[$channelId];

        // Filter by country whitelist
        $countryCode = $ch['country'] ?? null;
        if (!in_array($countryCode, $allowedCountries)) return false;

        // Filter by keyword match
        $channelName = strtolower($ch['name'] ?? '');
        foreach ($keywords as $kw) {
            if (str_contains(strtolower($channelName), strtolower($kw))) {
                return true;
            }
        }

        return false;
    });

    // ---------------- Group streams by channel ----------------
    $channelStreamsMap = [];
    foreach ($filteredStreams as $s) {
        $channelId = $s['channel'];
        if (!isset($channelStreamsMap[$channelId])) {
            $channelStreamsMap[$channelId] = [];
        }
        $channelStreamsMap[$channelId][] = [
            'url' => $s['url'] ?? null,
            'label' => $s['title'] ?? null,
            'source' => $s['feed'] ?? null,
            'quality' => $s['quality'] ?? null,
        ];
    }

    // ---------------- Merge channel info ----------------
    $mergedChannels = [];
    foreach ($channelStreamsMap as $channelId => $streamsArray) {
        $ch = $channelsDict[$channelId];
        $countryCode = $ch['country'] ?? null;
        $langCodes = $ch['languages'] ?? [];
        $categories = $ch['categories'] ?? [];

        $langs = [];
        foreach ($langCodes as $lc) {
            if (isset($languagesDict[$lc])) {
                $langs[] = $languagesDict[$lc]['name'];
            }
        }

        $channel = LiveTv::where('channel_id', $channelId)->first();
        if (!$channel) {
            $channel = new LiveTv();
            $channel->channel_id = $channelId;
            $channel->tv_name = $ch['name'] ?? null;
            $channel->thumbnail = $logosDict[$channelId][0] ?? null;
            $channel->country = $countriesDict[$countryCode]['name'] ?? null;
            $channel->language = implode(',', $langs);
            $channel->categories = implode(',', $categories);
            $channel->save();
        }

        // Save streams
        foreach ($streamsArray as $streamInfo) {
            $stream = LiveTvStream::where('live_tv_id', $channel->live_tv_id)
                ->where('url', $streamInfo['url'])
                ->where('label', $streamInfo['label'])->first();

            if (!$stream) {
                $stream = new LiveTvStream();
                $stream->live_tv_id = $channel->live_tv_id;
                $stream->url = $streamInfo['url'] ?? null;
                $stream->label = $streamInfo['label'] ?? null;
                $stream->source = $streamInfo['source'] ?? null;
                $stream->quality = $streamInfo['quality'] ?? null;
                $stream->save();
            }
        }

        $mergedChannels[] = [
            'channel_id' => $channelId,
            'title' => $ch['name'] ?? null,
            'logo' => $logosDict[$channelId][0] ?? null,
            'country' => $countriesDict[$countryCode]['name'] ?? null,
            'languages' => $langs,
            'categories' => $categories,
            'streams' => $streamsArray,
        ];
    }

    Log::info('Imported ' . count($mergedChannels) . ' channels from IPTV-org API.');
    return response()->json($mergedChannels);
}


function checkUserAccess($username, $password)
{
    $user = User::where('username', $username)->first();
    if ($password == null || $user == null) {
        return false;
    }
    return verifyPassword($password, $user);
}

/**
 * Verify password supporting both bcrypt hashed and legacy plain text passwords.
 * Auto-migrates plain text passwords to bcrypt on successful match.
 */
function verifyPassword($password, $user)
{
    // If stored password is a bcrypt hash, use Hash::check
    if (str_starts_with($user->password, '$2y$') || str_starts_with($user->password, '$2a$') || str_starts_with($user->password, '$2b$')) {
        return Hash::check($password, $user->password);
    }
    // Legacy plain text comparison
    if ($password === $user->password) {
        // Auto-migrate to bcrypt
        $user->password = Hash::make($password);
        $user->save();
        return true;
    }
    return false;
}


function syncSeriesData()
{
    $key = env('TMDB_API_KEY');
    $tmdb_api = env('TMDB_API_SERVER');
    Log::info($tmdb_api);
    $series = Series::whereNull('release')
        ->orderBy('id', 'DESC')
        ->limit(1)
        ->get();

    foreach ($series as $item) {
        $url = "$tmdb_api/tv/{$item->tmdb_id}?api_key=$key&append_to_response=videos,images,credits";
        $response = Http::get($url);
        $data = $response->json();
        $first_air_date = !empty($data['first_air_date'])
            ? date('Y-m-d', strtotime($data['first_air_date']))
            : null;
        $last_air_date = !empty($data['first_air_date'])
            ? date('Y-m-d', strtotime($data['last_air_date']))
            : null;
    }
}
