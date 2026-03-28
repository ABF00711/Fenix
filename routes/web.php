<?php


use App\Http\Controllers\SubresellersController;
use App\Http\Controllers\ResellersController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomersController;
use App\Http\Controllers\MoviesController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\TransactionsController;
use App\Http\Controllers\ChannelsController;
use App\Http\Controllers\NotificationsController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\ProxyController;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home/menu', [DashboardController::class, 'getMenuData'])->name('home.menu');

});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/sanctum/csrf-cookie', function () {
    return response()->noContent();
});

Route::middleware(['auth', 'verified'])->group(function () {
    //Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    //Customers Routes
    Route::get('/customers/index', [CustomersController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomersController::class, 'create'])->name('customers.create');
    Route::get('/customers/demo', [CustomersController::class, 'demo'])->name('customers.demo');
    Route::post('/customers/store', [CustomersController::class, 'store'])->name('customers.store');
    Route::get('/customers/edit/{id}', [CustomersController::class, 'edit'])->name('customers.edit');
    Route::post('/customers/update/{id}', [CustomersController::class, 'update'])->name('customers.update');
    Route::post('/customers/delete/{id}', [CustomersController::class, 'delete'])->name('customers.delete');
    Route::post('/customers/delete', [CustomersController::class, 'delete'])->name('customers.bulk-delete');
    Route::post('/customers/add/subscription', [CustomersController::class, 'addSubscription']);
    Route::post('/customers/stop/subscription/{id}', [CustomersController::class, 'stopSubscription']);
    Route::post('/customers/resume/subscription/{id}', [CustomersController::class, 'resumeSubscription']);
    Route::post('/customers/delete/subscription/{id}', [CustomersController::class, 'deleteSubscription']);
    //SubResellers Routes
    Route::get('/subresellers/index', [SubresellersController::class, 'index'])->name('subresellers.index');

    Route::middleware(['role'])->group(function () {
        Route::get('/subresellers/create', [SubresellersController::class, 'create'])->name('subresellers.create');
        Route::post('/subresellers/store', [SubresellersController::class, 'store'])->name('subresellers.store');
        Route::post('/subresellers/reset/password', [SubresellersController::class, 'resetPassword'])->name('subresellers.reset');
        Route::get('/subresellers/edit/{id}', [SubresellersController::class, 'edit'])->name('subresellers.edit');
        Route::post('/subresellers/update/status', [SubresellersController::class, 'updateStatus'])->name('subresellers.updateStatus');
        Route::post('/subresellers/update/{id}', [SubresellersController::class, 'update'])->name('subresellers.update');
        Route::post('/subresellers/delete', [SubresellersController::class, 'delete'])->name('subresellers.delete');
        Route::post('/subresellers/add/credit', [SubresellersController::class, 'addCredit'])->name('subresellers.addCredit');
    });


    // Route::middleware(['role'])->group(function () {
    Route::get('/resellers/index', [ResellersController::class, 'index'])->name('resellers.index');
    Route::get('/resellers/create', [ResellersController::class, 'create'])->name('resellers.create');
    Route::post('/resellers/store', [ResellersController::class, 'store'])->name('resellers.store');
    Route::post('/resellers/reset/password', [ResellersController::class, 'resetPassword'])->name('resellers.reset');
    Route::get('/resellers/edit/{id}', [ResellersController::class, 'edit'])->name('resellers.edit');
    Route::post('/resellers/update/status', [ResellersController::class, 'updateStatus'])->name('resellers.updateStatus');
    Route::post('/resellers/update/{id}', [ResellersController::class, 'update'])->name('resellers.update');
    Route::post('/resellers/delete', [ResellersController::class, 'delete'])->name('resellers.delete');
    Route::post('/resellers/add/credit', [ResellersController::class, 'addCredit'])->name('resellers.addCredit');
    // });

    //Movie, Vod Routes
    Route::get('/movie_vod/index', [MoviesController::class, 'index'])->name('movie_vod.index');
    Route::get('/movie_vod/search', [MoviesController::class, 'search'])->name('movie_vod.search');
    Route::get('/movie_vod/detail', [MoviesController::class, 'detail'])->name('movie_vod.detail');
    Route::post('/movie_vod/delete', [MoviesController::class, 'delete'])->name('movie_vod.delete');
    Route::post('/movie_vod/upload', [MoviesController::class, 'upload'])->name('movie_vod.upload');

    Route::get('/movie_vod/import', [MoviesController::class, 'import'])->name('movie_vod.import');
    Route::post('/movie_vod/tmdb_data', [MoviesController::class, 'tmdbData'])->name('movie_vod.tmdb');
    Route::post('/movie_vod/import_movie', [MoviesController::class, 'importMovie'])->name('movie_vod.import');
    Route::get('/movie_vod/edit/{id}', action: [MoviesController::class, 'editMovie'])->name('movie_vod.editMovie');
    Route::post('/movie_vod/edit', action: [MoviesController::class, 'updateMovie'])->name('movie_vod.updateMovie');
    Route::get('/movie_match/index', action: [MoviesController::class, 'matchIndex'])->name('movie_match.index');
    Route::post('/movie_match/manual', action: [MoviesController::class, 'matchByManual'])->name('movie_match.manual');
    Route::get('/movie_vod/get_tmdb', action: [MoviesController::class, 'getMovieTmdb'])->name('movie_vod.get_tmdb');
    //Series Route
    Route::get('/series/index', [SeriesController::class, 'index'])->name('series.index');
    Route::get('/series/edit/{id}', [SeriesController::class, 'seriesEdit'])->name('series.edit');
    Route::post('/series/edit', [SeriesController::class, 'seriesUpdate'])->name('series.update');
    Route::get('/series/season/{id}', [SeriesController::class, 'season'])->name('series.season');
    Route::get('/series/episode/{id}', [SeriesController::class, 'episode'])->name('series.episod');
    Route::get('/series/search', [SeriesController::class, 'search'])->name('series.search');
    Route::post('/series/delete', [SeriesController::class, 'seriesDelete'])->name('series.delete');
    Route::get('/series/get_tmdb', [SeriesController::class, 'getSeriesTmdb'])->name('series.tmdb');

    Route::post('/season/delete', [SeriesController::class, 'seasonDelete'])->name('series.delete');
    Route::get('/season/edit/{id}', [SeriesController::class, 'seasonEdit'])->name('series.edit');
    Route::post('/season/edit', [SeriesController::class, 'seasonUpdate'])->name('series.update');
    Route::get('/season/get_tmdb', [SeriesController::class, 'getSeasonTmdb'])->name('season.tmdb');

    Route::get('/episode/edit/{id}', [SeriesController::class, 'episodeEdit'])->name('episode.edit');
    Route::post('/episode/edit', [SeriesController::class, 'episodeUpdate'])->name('episode.update');
    Route::get('/episode/detail', [SeriesController::class, 'episodeDetail'])->name('episode.detail');
    Route::post('/episode/delete', [SeriesController::class, 'episodeDelete'])->name('episode.delete');
    Route::post('/episode/upload', [SeriesController::class, 'episodeUpload'])->name('episode.upload');
    Route::get('/episode/get_tmdb', [SeriesController::class, 'getEpisodeTmdb'])->name('episode.tmdb');
    //Transactions Routes
    Route::get('/transactions/index', [TransactionsController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/search', [TransactionsController::class, 'search'])->name('transactions.search');
    Route::get('/transactions/sent/index', [TransactionsController::class, 'sent'])->name('transactions.sent');

    //Channels Routes
    Route::get('/channels/index', [ChannelsController::class, 'index'])->name('channels.index');
    Route::get('/channels/create', [ChannelsController::class, 'create'])->name('channels.create');
    Route::get('/channels/edit/{id}', [ChannelsController::class, 'edit'])->name('channels.edit');
    Route::post('/channels/store', [ChannelsController::class, 'store'])->name('channels.store');
    Route::post('/channels/update', [ChannelsController::class, 'update'])->name('channels.update');
    Route::post('/channels/delete/{id}', [ChannelsController::class, 'delete'])->name('channels.delete');
    Route::get('/channels/search', [ChannelsController::class, 'search'])->name('channels.search');
    Route::post('/channels/publish', [ChannelsController::class, 'publish'])->name('channels.publish');
    Route::post('/channels/import-m3u', [ChannelsController::class, 'importM3u'])->name('channels.importM3u');
    Route::post('/channels/bulk-delete', [ChannelsController::class, 'bulkDelete'])->name('channels.bulkDelete');

    //Notifications Routes
    Route::get('/notifications/index', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/create', [NotificationsController::class, 'create'])->name('notifications.create');
    Route::get('/notifications/edit/{id}', [NotificationsController::class, 'edit'])->name('notifications.edit');
    Route::post('/notifications/store', [NotificationsController::class, 'store'])->name('notifications.store');
    Route::post('/notifications/update', [NotificationsController::class, 'update'])->name('notifications.update');
    Route::post('/notifications/delete/{id}', [NotificationsController::class, 'delete'])->name('notifications.delete');
    Route::get('/notifications/search', [NotificationsController::class, 'search'])->name('notifications.search');
    Route::post('/notifications/toggle-active', [NotificationsController::class, 'toggleActive'])->name('notifications.toggle-active');


    Route::post('/language/switch', function (Request $request) {
        $locale = $request->input('locale', 'en');

        if (in_array($locale, ['en', 'es'])) {
            session(['locale' => $locale]);
            app()->setLocale($locale);
        }

        return back();
    })->name('language.switch');
});
Route::get('/m3u8-proxy', [ProxyController::class, 'fetchM3u8']);
Route::get('/proxy', [ProxyController::class, 'segment']);
Route::get('/video/playlist', [ProxyController::class, 'signedMasterPlaylist']);
Route::get('/video/getmp4', [ProxyController::class, 'getSignedMp4Url']);
Route::get('/video/signed/{filename}', [ProxyController::class, 'signedUrl']);
Route::get('/video/signed/{filename}/{segment}', [ProxyController::class, 'signedSegmentUrl']);
Route::get('/video/{filename}/master', [ProxyController::class, 'signedMaster']);
Route::get('/segment/{filename}/{segment}', [ProxyController::class, 'signedSegmentUrl']);


Route::get('/movie_match/sync_by_tmdb_test', action: [MoviesController::class, 'syncByTmdb'])->name('movie_match.tmdb');
Route::get('/movie_match/sync_by_tmdb', action: [SeriesController::class, 'suncSeriesByTmdb'])->name('movie_match.tmdb');
Route::get('/series_match/sync_by_tmdb', action: [SeriesController::class, 'suncSeriesByTmdb'])->name('series_match.tmdb');
Route::get('/movie_match/sync_by_ai', action: [MoviesController::class, 'syncByAI'])->name('movie_match.tmdb');


Route::get('/iptv/logo', function () {
    $url = request('url');

    abort_unless(str_starts_with($url, 'http://'), 403);

    $image = @file_get_contents($url);

    if (!$image) {
        abort(404);
    }

    return response($image, 200)
        ->header('Content-Type', 'image/png')
        ->header('Cache-Control', 'public, max-age=86400');
});


//Sync Top Rated Vidoes
Route::get('/sync/top_rate', action: function () {
    syncTopRate();
});

//Sync Popular Vidoes
Route::get('/sync/popular', action: function () {
    syncPopular();
});

//Sync Oscar Vidoes
Route::get('/sync/oscar', action: function () {
    syncOscar();
});


//Sync Oscar Vidoes
Route::get('/sync/saga', action: function () {
    syncSaga();
});

//Import Live Channel
Route::get('/import/live_channel', action: function () {
    importLiveChannel();
});


//Sync Oscar Vidoes
Route::get('/sync/series_data', action: function () {
    syncSeriesData();
});


require __DIR__ . '/auth.php';
