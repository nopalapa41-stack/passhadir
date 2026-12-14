<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentPortalController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request)
    {
        $students = Student::active()
            ->with('schoolClass.department')
            ->orderBy('name')
            ->get();

        abort_if($students->isEmpty(), 404, 'Belum ada data siswa.');

        $selectedId = $request->integer('student_id');
        $student = $students->firstWhere('id', $selectedId) ?? $students->first();

        $activeSession = $student->school_class_id
            ? ClassSession::active()
                ->where('school_class_id', $student->school_class_id)
                ->where('passcode_expires_at', '>', now())
                ->with('teacher:id,name')
                ->latest('opened_at')
                ->first()
            : null;

        $todayAttendance = Attendance::query()
            ->where('student_id', $student->id)
            ->whereHas('classSession', fn ($query) => $query->whereDate('opened_at', today()))
            ->latest('updated_at')
            ->first();

        $statusDays = Attendance::query()
            ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
            ->where('attendances.student_id', $student->id)
            ->selectRaw('attendances.status, COUNT(DISTINCT DATE(class_sessions.opened_at)) as total')
            ->groupBy('attendances.status')
            ->pluck('total', 'status');

        $stats = [
            'hadir' => (int) ($statusDays['hadir'] ?? 0),
            'izin_sakit' => (int) ($statusDays['izin'] ?? 0) + (int) ($statusDays['sakit'] ?? 0),
            'alpa' => (int) ($statusDays['alpa'] ?? 0),
        ];

        $search = trim((string) $request->query('search', '')) ?: null;
        $status = (string) $request->query('status', '');
        $status = in_array($status, ['hadir', 'izin_sakit', 'alpa'], true) ? $status : null;

        $history = Attendance::query()
            ->select('attendances.*')
            ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
            ->with([
                'classSession.teacher:id,name',
                'classSession.schoolClass.department:id,name',
            ])
            ->where('attendances.student_id', $student->id)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->whereHas('classSession.teacher', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('classSession.schoolClass.department', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('classSession.schoolClass', fn ($q) => $q->where('class_code', 'like', "%{$search}%"));
                });
            })
            ->when($status === 'hadir', fn ($query) => $query->where('attendances.status', 'hadir'))
            ->when($status === 'izin_sakit', fn ($query) => $query->whereIn('attendances.status', ['izin', 'sakit']))
            ->when($status === 'alpa', fn ($query) => $query->where('attendances.status', 'alpa'))
            ->orderByDesc('class_sessions.opened_at')
            ->paginate(5)
            ->withQueryString();

        return view('student-portal.index', [
            'students' => $students,
            'student' => $student,
            'activeSession' => $activeSession,
            'todayAttendance' => $todayAttendance,
            'stats' => $stats,
            'history' => $history,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'passcode' => ['required', 'digits:4'],
        ]);

        $student = Student::with('schoolClass')->findOrFail($data['student_id']);

        if (! $student->school_class_id) {
            throw ValidationException::withMessages([
                'passcode' => 'Data kelas siswa belum diatur. Hubungi admin sekolah.',
            ]);
        }

        $session = ClassSession::active()
            ->where('school_class_id', $student->school_class_id)
            ->latest('opened_at')
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'passcode' => 'Belum ada sesi absensi aktif untuk kelas siswa ini.',
            ]);
        }

        $this->attendanceService->checkIn($session, $student, $data['passcode'], $request->ip());

        return redirect()
            ->route('student-portal.index', ['student_id' => $student->id])
            ->with('success', "Kehadiran {$student->name} berhasil dicatat.");
    }

    public function leave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'leave_date' => ['required', 'date'],
            'type' => ['required', 'in:sakit,izin'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        LeaveRequest::create($data);

        return redirect()
            ->route('student-portal.index', ['student_id' => $data['student_id']])
            ->with('success', 'Pengajuan izin/sakit berhasil dikirim.');
    }
}
