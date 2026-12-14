<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClassSessionRequest;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\SchoolClass;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassSessionController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    /** Show (or lazily open) the live session screen for a class. */
    public function show(Request $request, SchoolClass $schoolClass)
    {
        $session = $schoolClass->activeSession()
            ?? $this->attendanceService->openSession($schoolClass, auth()->id());

        $search = trim((string) $request->query('search', '')) ?: null;

        $students = $schoolClass->students()
            ->active()
            ->search($search)
            ->with(['attendances' => fn ($q) => $q->where('class_session_id', $session->id)])
            ->orderBy('name')
            ->paginate(5)
            ->withQueryString();

        return view('class-sessions.show', [
            'schoolClass' => $schoolClass,
            'session' => $session,
            'students' => $students,
            'search' => $search,
        ]);
    }

    public function store(StoreClassSessionRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::findOrFail($request->validated('school_class_id'));
        $this->attendanceService->openSession($schoolClass, $request->user()->id);

        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()
                ->route('dashboard', ['class_id' => $schoolClass->id])
                ->with('success', "Sesi presensi kelas {$schoolClass->class_code} berhasil dibuka.");
        }

        return redirect()->route('class-sessions.show', $schoolClass);
    }

    public function regenerate(ClassSession $classSession): RedirectResponse
    {
        $this->authorizeTeacherOwnsSession($classSession);
        $this->attendanceService->regeneratePasscode($classSession);

        return back();
    }

    public function pause(ClassSession $classSession): RedirectResponse
    {
        $this->authorizeTeacherOwnsSession($classSession);
        $this->attendanceService->pauseSession($classSession);

        return back();
    }

    public function close(ClassSession $classSession): RedirectResponse
    {
        $this->authorizeTeacherOwnsSession($classSession);

        if ($classSession->status === 'closed') {
            return back()->with('error', 'Sesi ini sudah ditutup.');
        }

        $this->attendanceService->closeSession($classSession);

        return redirect()
            ->route('dashboard', ['class_id' => $classSession->school_class_id])
            ->with('success', 'Sesi presensi berhasil ditutup.');
    }

    /** Allow teachers/admins to correct a student's attendance status manually. */
    public function updateAttendance(Request $request, ClassSession $classSession, Attendance $attendance): RedirectResponse
    {
        abort_unless($attendance->class_session_id === $classSession->id, 404);
        $this->authorizeTeacherOwnsSession($classSession);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['hadir', 'terlambat', 'sakit', 'izin', 'alpa'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $isLate = $validated['status'] === 'terlambat';
        $status = $isLate ? 'hadir' : $validated['status'];

        $attendance->update([
            'status' => $status,
            'is_late' => $isLate,
            'note' => $validated['note'] ?? null,
            'checked_in_at' => $status === 'hadir'
                ? ($attendance->checked_in_at ?? now())
                : null,
        ]);

        return back()->with('success', 'Status kehadiran berhasil diperbarui.');
    }

    /** Export laporan kehadiran sesi sebagai file CSV. */
    public function export(ClassSession $classSession): StreamedResponse
    {
        $this->authorizeTeacherOwnsSession($classSession);

        $classSession->load(['schoolClass', 'attendances.student.schoolClass']);

        $filename = sprintf(
            'laporan-kehadiran-%s-%s.csv',
            $classSession->schoolClass?->class_code ?? 'kelas',
            $classSession->opened_at?->format('Y-m-d_H-i') ?? now()->format('Y-m-d_H-i')
        );

        return response()->streamDownload(function () use ($classSession) {
            $handle = fopen('php://output', 'w');

            // BOM untuk Excel agar baca UTF-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            // Header kolom
            fputcsv($handle, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Status', 'Waktu Check-In', 'Sesi Dibuka', 'Sesi Ditutup']);

            $no = 1;
            foreach ($classSession->attendances->sortBy('student.name') as $att) {
                fputcsv($handle, [
                    $no++,
                    $att->student?->nis ?? '-',
                    $att->student?->name ?? '-',
                    $att->student?->schoolClass?->class_code ?? '-',
                    $att->is_late ? 'Terlambat' : ucfirst($att->status ?? 'alpa'),
                    $att->checked_in_at?->format('H:i:s') ?? '-',
                    $classSession->opened_at?->format('d/m/Y H:i') ?? '-',
                    $classSession->closed_at?->format('d/m/Y H:i') ?? 'Masih Buka',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeTeacherOwnsSession(ClassSession $session): void
    {
        abort_unless(
            auth()->user()->isAdmin() || auth()->user()->isTeacher(),
            403,
            'Anda tidak memiliki akses ke sesi ini.'
        );
    }
}
