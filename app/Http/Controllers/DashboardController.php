<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request)
    {
        $date = $request->date('ledger_date') ?? today();
        $availableClasses = SchoolClass::with('department')->orderBy('class_code')->get();
        $selectedClassId = $request->integer('class_id') ?: null;

        if (! $selectedClassId && auth()->user()?->isTeacher()) {
            $selectedClassId = SchoolClass::where('homeroom_teacher_id', auth()->id())->value('id');
        }

        $activeSessionQuery = ClassSession::active()
            ->with(['schoolClass.department', 'schoolClass.homeroomTeacher'])
            ->latest('opened_at');

        if ($selectedClassId) {
            $activeSessionQuery->where('school_class_id', $selectedClassId);
        }

        $activeSession = $activeSessionQuery->first();

        $schoolClass = $activeSession?->schoolClass
            ?? ($selectedClassId
                ? SchoolClass::with(['department', 'homeroomTeacher'])->find($selectedClassId)
                : $availableClasses->first());

        $search = trim((string) $request->query('search', '')) ?: null;

        $students = $schoolClass
            ? $schoolClass->students()
                ->active()
                ->search($search)
                ->when($activeSession, fn ($q) => $q->with(['attendances' => fn ($aq) => $aq->where('class_session_id', $activeSession->id)]))
                ->orderBy('name')
                ->paginate(5)
                ->withQueryString()
            : Student::whereRaw('1 = 0')->paginate(5);

        $stats = [
            'total_students' => $schoolClass ? $schoolClass->students()->active()->count() : Student::active()->count(),
            'hadir' => $activeSession ? $activeSession->countByStatus('hadir') : 0,
            'terlambat' => $activeSession ? $activeSession->attendances()->where('is_late', true)->count() : 0,
            'izin_sakit' => $activeSession
                ? ($activeSession->countByStatus('sakit') + $activeSession->countByStatus('izin'))
                : 0,
            'alpa' => $activeSession ? $activeSession->countByStatus('alpa') : 0,
            'attendance_rate' => $this->analytics->dailyOverview($date)['campus_attendance_rate'] ?? 0,
            'pending_leaves' => LeaveRequest::pending()->count(),
        ];

        $recentAttendances = Attendance::with(['student.schoolClass', 'classSession.schoolClass'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('dashboard.index', [
            'overview' => $this->analytics->dailyOverview($date),
            'liveClasses' => $this->analytics->liveClassMonitoring(),
            'ledgerDate' => $date,
            'stats' => $stats,
            'recentAttendances' => $recentAttendances,
            'availableClasses' => $availableClasses,
            'schoolClass' => $schoolClass,
            'session' => $activeSession,
            'students' => $students,
            'search' => $search,
        ]);
    }
}
