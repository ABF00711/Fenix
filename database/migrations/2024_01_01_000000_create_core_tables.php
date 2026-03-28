<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Core tables from legacy OVOO IPTV system
     * This migration creates all the base tables required for the application
     */
    public function up(): void
    {
        // 1. USER table (resellers/admin)
        if (!Schema::hasTable('user')) {
            Schema::create('user', function (Blueprint $table) {
                $table->increments('user_id');
                $table->string('name')->nullable();
                $table->string('username')->unique();
                $table->string('email')->nullable();
                $table->string('password');
                $table->string('phone')->nullable();
                $table->enum('role', ['admin', 'reseller', 'subreseller', 'demo', 'client'])->default('reseller');
                $table->integer('parent_id')->nullable();
                $table->boolean('status')->default(1);
                $table->string('device_id')->nullable();
                $table->timestamps();
            });
        }

        // 2. GENRE table
        if (!Schema::hasTable('genre')) {
            Schema::create('genre', function (Blueprint $table) {
                $table->increments('genre_id');
                $table->string('name');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->integer('publication')->default(1);
                $table->timestamps();
            });
        }

        // 3. COUNTRY table
        if (!Schema::hasTable('country')) {
            Schema::create('country', function (Blueprint $table) {
                $table->increments('country_id');
                $table->string('name');
                $table->string('iso_3166_1', 10)->nullable();
                $table->string('flag')->nullable();
                $table->timestamps();
            });
        }

        // 4. STAR table (actors, directors, writers)
        if (!Schema::hasTable('star')) {
            Schema::create('star', function (Blueprint $table) {
                $table->increments('star_id');
                $table->string('star_name');
                $table->string('profile_path')->nullable();
                $table->text('biography')->nullable();
                $table->string('birthday')->nullable();
                $table->string('deathday')->nullable();
                $table->string('place_of_birth')->nullable();
                $table->integer('tmdb_id')->nullable();
                $table->timestamps();
            });
        }

        // 5. VIDEOS table (movies)
        if (!Schema::hasTable('videos')) {
            Schema::create('videos', function (Blueprint $table) {
                $table->increments('videos_id');
                $table->integer('tmdbid')->nullable();
                $table->string('imdbid')->nullable();
                $table->string('title');
                $table->string('original_title')->nullable();
                $table->string('search_title')->nullable();
                $table->string('search_original_title')->nullable();
                $table->text('description')->nullable();
                $table->string('genre')->nullable(); // comma-separated genre IDs
                $table->string('release')->nullable();
                $table->integer('runtime')->nullable();
                $table->string('video_quality')->nullable();
                $table->string('production_company')->nullable();
                $table->string('country')->nullable(); // comma-separated country IDs
                $table->string('stars')->nullable(); // comma-separated star IDs
                $table->string('director')->nullable(); // comma-separated star IDs
                $table->string('writer')->nullable(); // comma-separated star IDs
                $table->decimal('rating', 3, 1)->nullable();
                $table->integer('total_rating')->default(0);
                $table->string('thumbnail')->nullable();
                $table->string('poster')->nullable();
                $table->string('trailler_youtube_source')->nullable();
                $table->boolean('is_paid')->default(0);
                $table->boolean('enable_download')->default(0);
                $table->integer('publication')->default(1);
                $table->timestamps();
            });
        }

        // 6. VIDEO_FILE table
        if (!Schema::hasTable('video_file')) {
            Schema::create('video_file', function (Blueprint $table) {
                $table->increments('video_file_id');
                $table->unsignedInteger('videos_id');
                $table->string('label')->nullable();
                $table->string('file_source')->default('link');
                $table->string('source_type')->default('m3u8'); // m3u8, mp4
                $table->text('file_url')->nullable();
                $table->text('audio_tracks')->nullable();
                $table->text('subtitle_tracks')->nullable();
                $table->timestamps();

                $table->foreign('videos_id')->references('videos_id')->on('videos')->onDelete('cascade');
            });
        }

        // 7. SUBSCRIPTION table
        if (!Schema::hasTable('subscription')) {
            Schema::create('subscription', function (Blueprint $table) {
                $table->increments('subscription_id');
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('package_id')->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('status')->default(1);
                $table->timestamps();
            });
        }

        // 8. CREDITS table (credit transactions)
        if (!Schema::hasTable('credits')) {
            Schema::create('credits', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('sender_id');
                $table->unsignedInteger('receiver_id');
                $table->decimal('amount', 10, 2);
                $table->string('type')->default('credit'); // credit, debit
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 9. LIVE_TV table
        if (!Schema::hasTable('live_tv')) {
            Schema::create('live_tv', function (Blueprint $table) {
                $table->increments('live_tv_id');
                $table->string('name');
                $table->string('logo')->nullable();
                $table->integer('category_id')->nullable();
                $table->integer('publication')->default(1);
                $table->timestamps();
            });
        }

        // 10. LIVE_TV_STREAM table
        if (!Schema::hasTable('live_tv_stream')) {
            Schema::create('live_tv_stream', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('live_tv_id');
                $table->text('url');
                $table->string('quality')->nullable();
                $table->timestamps();

                $table->foreign('live_tv_id')->references('live_tv_id')->on('live_tv')->onDelete('cascade');
            });
        }

        // 11. FAVORITE_MOVIES table
        if (!Schema::hasTable('favorite_movies')) {
            Schema::create('favorite_movies', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('movie_id');
                $table->timestamps();
            });
        }

        // 12. FAVORITE_TV table
        if (!Schema::hasTable('favorite_tvs')) {
            Schema::create('favorite_tvs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('series_id');
                $table->timestamps();
            });
        }

        // 13. TV_VIEW_LOGS table
        if (!Schema::hasTable('tv_view_logs')) {
            Schema::create('tv_view_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('series_id')->nullable();
                $table->unsignedBigInteger('season_id')->nullable();
                $table->unsignedBigInteger('episode_id');
                $table->integer('last_position')->default(0);
                $table->integer('views')->default(0);
                $table->timestamp('viewed_at')->nullable();
                $table->timestamps();
            });
        }

        // 14. POPULAR table
        if (!Schema::hasTable('popular')) {
            Schema::create('popular', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('videos_id')->nullable();
                $table->string('poster_path')->nullable();
                $table->timestamps();
            });
        }

        // 15. TOP_RATES table
        if (!Schema::hasTable('top_rates')) {
            Schema::create('top_rates', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('videos_id')->nullable();
                $table->timestamps();
            });
        }

        // 16. OSCAR table
        if (!Schema::hasTable('oscars')) {
            Schema::create('oscars', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('videos_id')->nullable();
                $table->timestamps();
            });
        }

        // 17. SAGA table
        if (!Schema::hasTable('sagas')) {
            Schema::create('sagas', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('video_ids')->nullable(); // JSON array of video IDs
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sagas');
        Schema::dropIfExists('oscars');
        Schema::dropIfExists('top_rates');
        Schema::dropIfExists('popular');
        Schema::dropIfExists('tv_view_logs');
        Schema::dropIfExists('favorite_tvs');
        Schema::dropIfExists('favorite_movies');
        Schema::dropIfExists('live_tv_stream');
        Schema::dropIfExists('live_tv');
        Schema::dropIfExists('credits');
        Schema::dropIfExists('subscription');
        Schema::dropIfExists('video_file');
        Schema::dropIfExists('videos');
        Schema::dropIfExists('star');
        Schema::dropIfExists('country');
        Schema::dropIfExists('genre');
        Schema::dropIfExists('user');
    }
};
