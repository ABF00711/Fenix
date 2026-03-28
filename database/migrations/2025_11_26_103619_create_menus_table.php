<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();   // your "id" from Vue: home, reseller, etc.
            $table->string('title');
            $table->string('icon')->nullable(); // store icon name
            $table->boolean('expanded')->default(false);
            $table->boolean('active')->default(false);
            $table->string('href')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
