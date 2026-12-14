<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\PasscodeAttempt;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Open a new class session and generate its first passcode.
     * Seeds every active student in the class as "alpa" until they check in.
     */
    public function openSession(SchoolClass $schoolClass, int $teacherId): ClassSession
    {
        return DB::transaction(function () use ($schoolClass, $teacherId) {
            // Close any stale active session for this class first
            $schoolClass->classSessions()->where('status', 'active')->update(['status' => 'closed', 'closed_at' => now()]);

            $duration = $this->passcodeDurationSeconds(Setting::current());

            $session = $schoolClass->classSessions()->create([
                'teacher_id' => $teacherId,
                'passcode' => $this->generatePasscode(),
                'status' => 'active',
                'passcode_duration_seconds' => $duration,
                'opened_at' => now(),
                'passcode_expires_at' => now()->addSeconds($duration),
            ]);

            $rows = $schoolClass->students()->active()->get()->map(fn (Student $s) => [
                'class_session_id' => $session->id,
                'student_id' => $s->id,
                'status' => 'alpa',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Attendance::insert($rows->toArray());

            return $session;
        });
    }

    /** Rotate the 4-digit passcode without closing the session. */
    public function regeneratePasscode(ClassSession $session): ClassSession
    {
        $duration = $this->passcodeDurationSeconds(Setting::current());

        $session->update([
            'passcode' => $this->generatePasscode(),
            'passcode_duration_seconds' => $duration,
            'passcode_expires_at' => now()->addSeconds($duration),
            'status' => 'active',
        ]);

        return $session->fresh();
    }

    public function pauseSession(ClassSession $session): ClassSession
    {
        $session->update(['status' => 'paused']);

        return $session;
    }

    public function closeSession(ClassSession $session): ClassSession
    {
        $session->update(['status' => 'closed', 'closed_at' => now()]);

        return $session;
    }

    /**
     * Validate a student's submitted passcode and mark them "hadir".
     * Every attempt (valid or not) is written to the passcode_attempts audit log.
     */
    public function checkIn(ClassSession $session, Student $student, string $passcode, ?string $ip): Attendance
    {
        // Step 1 dari flowchart: cek sesi masih aktif (bukan closed/paused)
        if ($session->status !== 'active') {
            PasscodeAttempt::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'entered_passcode' => $passcode,
                'is_valid' => false,
                'flag_reason' => 'session_not_active',
                'ip_address' => $ip,
                'attempted_at' => now(),
            ]);

            throw ValidationException::withMessages([
                'passcode' => 'Sesi absensi kelas ini sudah berakhir atau dijeda. Hubungi guru Anda.',
            ]);
        }

        // Step 2: cek passcode belum expired
        if ($session->isPasscodeExpired()) {
            PasscodeAttempt::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'entered_passcode' => $passcode,
                'is_valid' => false,
                'flag_reason' => 'expired',
                'ip_address' => $ip,
                'attempted_at' => now(),
            ]);

            throw ValidationException::withMessages([
                'passcode' => 'Kode passcode sudah kedaluwarsa. Minta guru untuk generate kode baru.',
            ]);
        }

        // Step 3: cek passcode benar
        $isValid = hash_equals($session->passcode, $passcode);

        PasscodeAttempt::create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'entered_passcode' => $passcode,
            'is_valid' => $isValid,
            'flag_reason' => $isValid ? null : 'wrong_code',
            'ip_address' => $ip,
            'attempted_at' => now(),
        ]);

        if (! $isValid) {
            throw ValidationException::withMessages([
                'passcode' => 'Kode passcode tidak sesuai. Periksa kembali kode di papan tulis / proyektor.',
            ]);
        }

        $attendance = Attendance::firstOrNew([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
        ]);

        if (! $attendance->checked_in_at) {
            $settings = Setting::current();
            $attendance->checked_in_at = now();
            $attendance->is_late = $settings->late_tolerance_enabled
                && $session->opened_at
                && now()->gt($session->opened_at->copy()->addMinutes($settings->late_cutoff_minutes));
        }

        $attendance->status = 'hadir';
        $attendance->save();

        return $attendance;
    }

    // flagReason dihapus — logika sudah diinline di checkIn() dengan validasi bertahap

    private function generatePasscode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    /** Resolve the configured passcode lifetime in seconds. */
    private function passcodeDurationSeconds(Setting $settings): int
    {
        return (int) min(65535, max(60, $settings->passcode_expiration_seconds));
    }
}
