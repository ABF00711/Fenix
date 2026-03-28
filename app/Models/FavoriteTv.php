<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FavoriteTv extends Model
{
    use HasFactory;
    // Relationships  
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function series()
    {
        return $this->belongsTo(Series::class, 'series_id', 'id');
    }

    
}
