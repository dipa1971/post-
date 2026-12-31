<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class License extends Model
{
    protected $fillable = ['site_id', 'license_key', 'days', 'starts_at', 'ends_at', 'payment_note', 'issued_by'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    // NF-XXXX-XXXX-XXXX-XXXX
    public static function makeKey(): string
    {
        do {
            $key = 'NF-' . implode('-', array_map(fn () => strtoupper(Str::random(4)), range(1, 4)));
        } while (static::where('license_key', $key)->exists());

        return $key;
    }
}
