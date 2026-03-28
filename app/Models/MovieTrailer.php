<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovieTrailer extends Model
{
    //
    public function movie()
    {
        return $this->belongsTo(Video::class, 'videos_id', 'videos_id');
    }
}
