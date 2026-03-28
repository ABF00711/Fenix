<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('packages')) {
            Schema::create('packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->enum('type', ['live', 'vod', 'mixed'])->default('live');
                $table->integer('duration_days')->default(30);
                $table->decimal('credit_cost', 8, 2)->default(0);
                $table->decimal('price_usd', 10, 2)->nullable();
                $table->integer('channels_count')->nullable();
                $table->integer('vod_count')->nullable();
                $table->string('logo')->nullable();
                $table->boolean('is_trial')->default(false);
                $table->integer('devices')->nullable();
                $table->string('gradient')->nullable();
                $table->boolean('popular')->nullable();
                $table->string('features')->nullable();
                $table->integer('created_by')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                // Note: FK to user table disabled - user table is managed externally
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
