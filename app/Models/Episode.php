<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Episode extends Model
{
    //
    public function season()
    {
        return $this->belongsTo(Season::class);
    }
    public function viewLogs()
    {
        return $this->hasMany(TvViewLog::class, 'episode_id', 'id');
    }

    protected $appends = ['viewed', 'last_position', 'cover'];
    public function getViewedAttribute()
    {
        return $this->viewLogs->isNotEmpty();
    }
    public function getLastPositionAttribute()
    {
        // get the first log of the loaded relation
        return $this->viewLogs->first()?->last_position;
    }
    public function getCoverAttribute()
    {
        if (!$this->still_path) {
            return null;
        }

        // If already a full URL (has ://)
        if (str_contains($this->still_path, '://')) {
            return $this->still_path;
        }

        // Otherwise, TMDb relative path
        return config('constants.tmdb_image_w342') . $this->still_path;
    }
}
