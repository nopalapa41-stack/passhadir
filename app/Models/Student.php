<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nis',
        'name',
        'school_class_id',
        'status',
        'avatar_path',
    ];

    // Relations
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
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

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('nis', 'like', "%{$term}%");
        });
    }

    // Helpers
    public function attendanceRate(): float
    {
        $total = $this->attendances()->count();

        if ($total === 0) {
            return 0.0;
        }

        $hadir = $this->attendances()->where('status', 'hadir')->count();

        return round(($hadir / $total) * 100, 1);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(substr($parts[0] ?? 'S', 0, 1).substr($parts[count($parts) - 1] ?? 'S', 0, 1));
    }
}
