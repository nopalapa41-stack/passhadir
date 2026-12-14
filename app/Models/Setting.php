<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'school_name',
        'school_start_time',
        'late_cutoff_minutes',
        'late_tolerance_enabled',
        'daily_recap_enabled',
        'passcode_expiration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance_enabled' => 'boolean',
            'daily_recap_enabled' => 'boolean',
        ];
    }

    // Single-row settings table helper
    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }
}
