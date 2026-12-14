<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request)
    {
        $data = $this->buildReport($request);
        $data['weeklyTrend'] = $this->analytics->weeklyAttendanceTrend($data['selectedClass'], $data['to']);

        return view('analytics.index', $data);
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildReport($request, 5000);
        $filename = sprintf(
            'rekap-presensi-%s-%s.xls',
            Str::slug($data['selectedClass']->class_code),
            $data['period']
        );

        return response()
            ->view('analytics.export-excel', $data)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function exportPdf(Request $request)
    {
        return view('analytics.export-pdf', $this->buildReport($request, 5000));
    }

    public function studentHistory(Request $request, Student $student): JsonResponse
    {
        $data = $this->buildReport($request, 1);

        abort_unless((int) $student->school_class_id === (int) $data['selectedClass']->id, 404);

        $rows = $this->analytics
            ->studentAttendanceHistory($student, $data['selectedClass'], $data['from'], $data['to'])
            ->map(fn (Attendance $attendance) => [
                'date' => $attendance->classSession?->opened_at?->translatedFormat('d M Y') ?? '-',
                'day' => $attendance->classSession?->opened_at?->translatedFormat('l') ?? '-',
                'status' => $attendance->is_late ? 'Terlambat' : ucfirst($attendance->status),
                'time' => $attendance->checked_in_at?->format('H:i') ?? '-',
                'teacher' => $attendance->classSession?->teacher?->name ?? '-',
            ])
            ->values();

        return response()->json([
            'student' => [
                'name' => $student->name,
                'nis' => $student->nis,
                'class' => $data['selectedClass']->class_code,
            ],
            'period' => $data['periodLabel'],
            'rows' => $rows,
        ]);
    }

    private function buildReport(Request $request, int $perPage = 7): array
    {
        $classes = SchoolClass::with('department')->orderBy('class_code')->get();

        $selectedClass = $request->integer('class_id')
            ? $classes->firstWhere('id', $request->integer('class_id'))
            : null;

        if (! $selectedClass) {
            $selectedClass = auth()->user()?->isTeacher()
                ? ($classes->firstWhere('homeroom_teacher_id', auth()->id()) ?? $classes->first())
                : $classes->first();
        }

        abort_unless($selectedClass, 404, 'Belum ada data kelas.');

        $period = $request->string('period')->toString() ?: 'current';

        if ($period === 'previous') {
            $from = now()->subMonthNoOverflow()->startOfMonth();
            $to = $from->copy()->endOfMonth();
        } else {
            $period = 'current';
            $from = now()->startOfMonth();
            $to = now()->endOfDay();
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $currentMonth = (int) now()->format('n');
        $academicStartYear = $currentMonth >= 7 ? (int) now()->format('Y') : (int) now()->format('Y') - 1;
        $semesterLabel = 'Semester '.($currentMonth >= 7 ? 'Ganjil' : 'Genap').' '.$academicStartYear.'/'.($academicStartYear + 1);

        $periodOptions = [
            'current' => 'Bulan Ini ('.$months[$currentMonth].' '.now()->format('Y').')',
            'previous' => $months[now()->subMonthNoOverflow()->month].' '.now()->subMonthNoOverflow()->format('Y'),
        ];

        $search = trim((string) $request->query('search', '')) ?: null;
        $statusFilter = (string) $request->query('status', '');
        $statusFilter = in_array($statusFilter, ['Sempurna', 'Aman', 'Perhatian', 'Peringatan'], true)
            ? $statusFilter
            : null;

        $summary = $this->analytics->classAttendanceSummary($selectedClass, $from, $to);
        $recap = $this->analytics->classRecap(
            $selectedClass,
            $from,
            $to,
            $summary['sessions_count'],
            $perPage,
            $search,
            $statusFilter
        );

        return [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'period' => $period,
            'periodLabel' => $periodOptions[$period],
            'periodOptions' => $periodOptions,
            'semesterLabel' => $semesterLabel,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'recap' => $recap,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ];
    }
}
