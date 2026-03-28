<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Queue of scanned media paths for TMDB matching (Movie Match UI, sync commands).
     */
    public function up(): void
    {
        if (Schema::hasTable('processed_files')) {
            return;
        }

        Schema::create('processed_files', function (Blueprint $table) {
            $table->id();
            $table->text('path');
            $table->string('status', 32)->default('sync_faild')->index();
            $table->string('type', 32)->nullable();
            $table->unsignedBigInteger('tmdb_id')->nullable()->index();
            $table->text('audio_track')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_files');
    }
};
