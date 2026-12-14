<?php

namespace App\Console\Commands;

use App\Mail\DailyAttendanceRecap;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\SchoolClass;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class SendDailyAttendanceRecap extends Command
{
    protected $signature = 'attendance:send-daily-recap {--date= : Tanggal rekap (YYYY-MM-DD)}';

    protected $description = 'Kirim rekap presensi harian ke email wali kelas';

    public function handle(): int
    {
        $settings = Setting::current();

        if (! $settings->daily_recap_enabled) {
            $this->info('Rekap harian email sedang dinonaktifkan.');

            return self::SUCCESS;
        }

        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : today();

        $classes = SchoolClass::query()
            ->with([
                'homeroomTeacher:id,name,email',
                'classSessions' => fn ($query) => $query
                    ->whereDate('opened_at', $date)
                    ->with(['attendances.student:id,nis,name']),
            ])
            ->whereNotNull('homeroom_teacher_id')
            ->orderBy('class_code')
            ->get()
            ->filter(fn (SchoolClass $class) => $class->homeroomTeacher && $class->classSessions->isNotEmpty());

        $sent = 0;

        foreach ($classes->groupBy('homeroom_teacher_id') as $teacherClasses) {
            $teacher = $teacherClasses->first()->homeroomTeacher;

            if (! $teacher?->email) {
                continue;
            }

            $rows = $this->attendanceRows($teacherClasses);
            $summary = $this->summary($rows);
            $sessionCount = $teacherClasses->sum(fn (SchoolClass $class) => $class->classSessions->count());

            Mail::to($teacher->email)->send(new DailyAttendanceRecap(
                teacher: $teacher,
                dateLabel: $date->format('d/m/Y'),
                csv: $this->csv($rows),
                filename: 'rekap-presensi-'.$date->format('Y-m-d').'.csv',
                summary: $summary,
                sessionCount: $sessionCount,
            ));

            $sent++;
        }

        $this->info("Rekap presensi {$date->format('d/m/Y')} dikirim ke {$sent} wali kelas.");

        return self::SUCCESS;
    }

    private function attendanceRows(Collection $classes): Collection
    {
        return $classes->flatMap(fn (SchoolClass $class) => $class->classSessions->flatMap(
            fn (ClassSession $session) => $session->attendances->map(fn (Attendance $attendance) => [
                'date' => $session->opened_at?->format('d/m/Y') ?? '-',
                'class' => $class->class_code,
                'nis' => $attendance->student?->nis ?? '-',
                'name' => $attendance->student?->name ?? '-',
                'status' => $attendance->is_late ? 'Terlambat' : ucfirst($attendance->status),
                'time' => $attendance->checked_in_at?->format('H:i') ?? '-',
            ])
        ))->values();
    }

    private function summary(Collection $rows): array
    {
        return [
            'hadir' => $rows->where('status', 'Hadir')->count(),
            'terlambat' => $rows->where('status', 'Terlambat')->count(),
            'sakit' => $rows->where('status', 'Sakit')->count(),
            'izin' => $rows->where('status', 'Izin')->count(),
            'alpa' => $rows->where('status', 'Alpa')->count(),
            'total' => $rows->count(),
        ];
    }

    private function csv(Collection $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Tanggal', 'Kelas', 'NIS', 'Nama Siswa', 'Status', 'Jam Check-in']);

        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['date'],
                $row['class'],
                $row['nis'],
                $row['name'],
                $row['status'],
                $row['time'],
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
