<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClassSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'school_class_id',
        'teacher_id',
        'passcode',
        'status',
        'passcode_duration_seconds',
        'opened_at',
        'passcode_expires_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'passcode_expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ClassSession $session) {
            $session->uuid ??= (string) Str::uuid();
        });
    }

    // Relations
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function passcodeAttempts(): HasMany
    {
        return $this->hasMany(PasscodeAttempt::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForClass($query, int $schoolClassId)
    {
        return $query->where('school_class_id', $schoolClassId);
    }

    // Helpers
    public function isPasscodeExpired(): bool
    {
        return $this->passcode_expires_at->isPast();
    }

    public function remainingSeconds(): int
    {
        return max(0, now()->diffInSeconds($this->passcode_expires_at, false));
    }

    public function countByStatus(string $status): int
    {
        return $this->attendances()->where('status', $status)->count();
    }
}
