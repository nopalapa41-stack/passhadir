<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\PasscodeAttempt;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function dailyOverview(?Carbon $date = null): array
    {
        $date ??= today();

        $totalStudents = Student::active()->count();

        $todayAttendances = Attendance::whereDate('created_at', $date)->get();
        $rate = $todayAttendances->count()
            ? round($todayAttendances->where('status', 'hadir')->count() / $todayAttendances->count() * 100, 1)
            : 0.0;

        return [
            'total_enrolled_students' => $totalStudents,
            'campus_attendance_rate' => $rate,
            'pending_leave_requests' => LeaveRequest::pending()->count(),
        ];
    }

    public function liveClassMonitoring()
    {
        return SchoolClass::with(['department', 'homeroomTeacher'])
            ->get()
            ->map(function (SchoolClass $class) {
                $session = $class->activeSession();

                return [
                    'class' => $class,
                    'session' => $session,
                    'present' => $session?->countByStatus('hadir') ?? 0,
                    'total' => $class->students()->active()->count(),
                    'status' => $session ? $session->status : 'waiting',
                ];
            });
    }

    public function overallAttendanceRate(): float
    {
        $total = Attendance::count();

        return $total ? round(Attendance::where('status', 'hadir')->count() / $total * 100, 1) : 0.0;
    }

    public function passcodeAuditSummary(): array
    {
        return [
            'valid_redemptions' => PasscodeAttempt::valid()->thisWeek()->count(),
            'flagged_attempts' => PasscodeAttempt::flagged()->thisWeek()->count(),
        ];
    }

    public function classAttendanceSummary(SchoolClass $class, Carbon $from, Carbon $to): array
    {
        $sessionIds = ClassSession::query()
            ->where('school_class_id', $class->id)
            ->whereBetween('opened_at', [$from, $to])
            ->pluck('id');

        $attendances = Attendance::query()->whereIn('class_session_id', $sessionIds);

        $counts = [
            'hadir' => (clone $attendances)->where('status', 'hadir')->count(),
            'sakit' => (clone $attendances)->where('status', 'sakit')->count(),
            'izin' => (clone $attendances)->where('status', 'izin')->count(),
            'alpa' => (clone $attendances)->where('status', 'alpa')->count(),
        ];

        $totalRecords = array_sum($counts);

        return [
            'total_students' => $class->students()->active()->count(),
            'sessions_count' => $sessionIds->count(),
            'rate' => $totalRecords ? round($counts['hadir'] / $totalRecords * 100, 1) : 0.0,
            'izin_sakit' => $counts['izin'] + $counts['sakit'],
            'alpa' => $counts['alpa'],
            'late' => (clone $attendances)->where('is_late', true)->count(),
            'distribution' => $counts + ['total' => $totalRecords],
        ];
    }

    public function studentAttendanceHistory(Student $student, SchoolClass $class, Carbon $from, Carbon $to): Collection
    {
        $sessionIds = ClassSession::query()
            ->where('school_class_id', $class->id)
            ->whereBetween('opened_at', [$from, $to])
            ->pluck('id');

        return Attendance::query()
            ->with('classSession.teacher:id,name')
            ->where('student_id', $student->id)
            ->whereIn('class_session_id', $sessionIds)
            ->get()
            ->sortByDesc(fn (Attendance $attendance) => $attendance->classSession?->opened_at)
            ->values();
    }

    public function weeklyAttendanceTrend(SchoolClass $class, Carbon $anchor): array
    {
        $weekStart = $anchor->copy()->startOfWeek(CarbonInterface::MONDAY);
        $bars = [];

        for ($i = 4; $i >= 0; $i--) {
            $start = $weekStart->copy()->subWeeks($i)->startOfDay();
            $end = $start->copy()->endOfWeek()->endOfDay();

            $sessionIds = ClassSession::query()
                ->where('school_class_id', $class->id)
                ->whereBetween('opened_at', [$start, $end])
                ->pluck('id');

            $attendances = Attendance::query()->whereIn('class_session_id', $sessionIds);
            $total = (clone $attendances)->count();
            $hadir = (clone $attendances)->where('status', 'hadir')->count();

            $bars[] = [
                'label' => 'Mgg '.(5 - $i).($i === 0 ? '*' : ''),
                'pct' => $total ? round($hadir / $total * 100, 1) : 0.0,
                'current' => $i === 0,
            ];
        }

        return $bars;
    }

    public function classRecap(
        SchoolClass $class,
        Carbon $from,
        Carbon $to,
        int $totalSessions,
        int $perPage = 7,
        ?string $search = null,
        ?string $statusFilter = null,
    ): LengthAwarePaginator {
        $sessionIds = ClassSession::query()
            ->where('school_class_id', $class->id)
            ->whereBetween('opened_at', [$from, $to])
            ->pluck('id');

        $rows = $class->students()
            ->active()
            ->search($search)
            ->withCount([
                'attendances as h_count' => fn ($query) => $query->whereIn('class_session_id', $sessionIds)->where('status', 'hadir'),
                'attendances as s_count' => fn ($query) => $query->whereIn('class_session_id', $sessionIds)->where('status', 'sakit'),
                'attendances as i_count' => fn ($query) => $query->whereIn('class_session_id', $sessionIds)->where('status', 'izin'),
                'attendances as a_count' => fn ($query) => $query->whereIn('class_session_id', $sessionIds)->where('status', 'alpa'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Student $student) use ($totalSessions) {
                $hadir = (int) $student->h_count;
                $percentage = $totalSessions > 0 ? round($hadir / $totalSessions * 100, 1) : 0.0;

                $status = match (true) {
                    $percentage >= 100 => 'Sempurna',
                    $percentage >= 85 => 'Aman',
                    $percentage >= 75 => 'Perhatian',
                    default => 'Peringatan',
                };

                return (object) [
                    'student' => $student,
                    'total' => $totalSessions,
                    'h' => $hadir,
                    's' => (int) $student->s_count,
                    'i' => (int) $student->i_count,
                    'a' => (int) $student->a_count,
                    'pct' => $percentage,
                    'status' => $status,
                ];
            });

        if ($statusFilter) {
            $rows = $rows->where('status', $statusFilter)->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => request()->query(),
            ]
        );
    }
}
