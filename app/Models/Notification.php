<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'text_en',
        'text_es',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
