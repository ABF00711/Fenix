<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class Package extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'duration_days',
        'credit_cost',
        'price_usd',
        'channels_count',
        'vod_count',
        'logo',
        'is_trial',
        'devices',
        'gradient',
        'popular',
        'features',
        'created_by',
        'status',
    ];
    protected function casts(): array
    {
        return [
            'is_trial' => 'boolean',
            'popular' => 'boolean',
            'credit_cost' => 'decimal:2',
            'price_usd' => 'decimal:2',
        ];
    }
    protected static function booted(): void
    {
        static::creating(function (Package $package): void {
            if (blank($package->slug)) {
                $base = Str::slug($package->name);
                $slug = $base;
                $n = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$n;
                    $n++;
                }
                $package->slug = $slug;
            }
        });
    }
}