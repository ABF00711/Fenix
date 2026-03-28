<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class LiveTvStream extends Authenticatable
{
    use HasFactory;
    protected $table = 'live_tv_stream'; // table name
    protected $primaryKey = 'id'; // custom primary key
    protected $fillable = ['live_tv_id', 'url', 'quality'];

     public function liveTv()
     {
         return $this->belongsTo(LiveTv::class, 'live_tv_id', 'live_tv_id');
     }

}
