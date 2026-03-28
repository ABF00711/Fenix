<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditPackage extends Model
{
    protected $fillable = [
        'name',
        'credits',
        'price_usd',
        'credit_value',
        'valid_days',
        'description',
        'instant_activation',
        'all_channels_access',
        'email_support',
        'features',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'instant_activation' => 'boolean',
            'all_channels_access' => 'boolean',
            'email_support' => 'boolean',
            'price_usd' => 'decimal:2',
            'credit_value' => 'decimal:2',
        ];
    }
}
