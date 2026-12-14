<?php

namespace Tests\Feature;

use App\Mail\DailyAttendanceRecap;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\PasscodeAttempt;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_guest_can_open_public_kiosk_without_student_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pass Absen')
            ->assertSee('Tidak perlu login');

        $this->get('/student/login')->assertRedirect('/');
        $this->get('/check-in/input')->assertNotFound();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_student_nis_login_is_no_longer_supported(): void
    {
        $student = Student::firstOrFail();

        $this->post('/login', [
            'username' => $student->nis,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertNull(session('student_id'));
    }

    public function test_admin_can_login_with_username(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->post('/login', [
            'username' => 'admin.passhadir',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_login_with_email(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->post('/login', [
            'username' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_teacher_can_login_with_username(): void
    {
        $teacher = User::where('name', 'Risky Putra')->firstOrFail();

        $this->post('/login', [
            'username' => 'riskyputra.passhadir',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($teacher);
    }

    public function test_teacher_cannot_login_with_email(): void
    {
        $teacher = User::where('name', 'Risky Putra')->firstOrFail();

        $this->post('/login', [
            'username' => $teacher->email,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_page_and_kiosk_are_public(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_public_student_search_endpoint(): void
    {
        $this->getJson('/check-in/students?q=0082341001')
            ->assertOk()
            ->assertJsonFragment(['nis' => '0082341001']);
    }

    public function test_kiosk_check_in_rejects_wrong_passcode_and_logs_attempt(): void
    {
        $session = ClassSession::active()->where('passcode_expires_at', '>', now())->firstOrFail();
        $student = $session->schoolClass->students()->firstOrFail();
        $wrongPasscode = $session->passcode === '0000' ? '1111' : '0000';

        $attempts = PasscodeAttempt::count();

        $this->post(route('check-in.store'), [
            'student_id' => $student->id,
            'passcode' => $wrongPasscode,
        ])->assertSessionHasErrors('passcode');

        $this->assertSame($attempts + 1, PasscodeAttempt::count());
        $this->assertTrue(
            PasscodeAttempt::where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->where('is_valid', false)
                ->exists()
        );
    }

    public function test_kiosk_check_in_marks_student_present_without_student_account(): void
    {
        $session = ClassSession::active()->where('passcode_expires_at', '>', now())->firstOrFail();
        $student = $session->schoolClass->students()->firstOrFail();

        $this->post(route('check-in.store'), [
            'student_id' => $student->id,
            'passcode' => $session->passcode,
        ])
            ->assertRedirect(route('check-in.create'))
            ->assertSessionHas('success');

        $attendance = Attendance::where('class_session_id', $session->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertSame('hadir', $attendance->status);
        $this->assertNotNull($attendance->checked_in_at);

        $this->assertTrue(
            PasscodeAttempt::where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->where('is_valid', true)
                ->exists()
        );
    }

    public function test_passcode_uses_configured_duration(): void
    {
        $service = app(AttendanceService::class);
        $teacher = User::where('role', 'teacher')->firstOrFail();
        Setting::current()->update(['passcode_expiration_seconds' => 600]);

        $session = $service->openSession(SchoolClass::firstOrFail(), $teacher->id);

        $this->assertSame(600, $session->passcode_duration_seconds);
        $this->assertTrue($session->passcode_expires_at->between(now()->addSeconds(595), now()->addSeconds(605)));

        Setting::current()->update(['passcode_expiration_seconds' => 180]);

        $regenerated = $service->regeneratePasscode($session);

        $this->assertSame(180, $regenerated->passcode_duration_seconds);
        $this->assertTrue($regenerated->passcode_expires_at->between(now()->addSeconds(175), now()->addSeconds(185)));
    }

    public function test_check_in_after_tolerance_is_late_but_still_present(): void
    {
        $session = ClassSession::active()->firstOrFail();
        $attendance = $session->attendances()->where('status', 'alpa')->firstOrFail();
        $student = $attendance->student;

        $session->update([
            'opened_at' => now()->subMinutes(20),
            'passcode_expires_at' => now()->addMinutes(5),
        ]);

        $this->post(route('check-in.store'), [
            'student_id' => $student->id,
            'passcode' => $session->passcode,
        ])->assertSessionHas('success');

        $attendance->refresh();

        $this->assertSame('hadir', $attendance->status);
        $this->assertTrue($attendance->is_late);
        $this->assertNotNull($attendance->checked_in_at);
    }

    public function test_check_in_within_tolerance_or_disabled_tolerance_is_not_late(): void
    {
        $session = ClassSession::active()->firstOrFail();
        $withinTolerance = $session->attendances()->where('status', 'alpa')->firstOrFail();

        $session->update([
            'opened_at' => now()->subMinutes(5),
            'passcode_expires_at' => now()->addMinutes(5),
        ]);

        $this->post(route('check-in.store'), [
            'student_id' => $withinTolerance->student_id,
            'passcode' => $session->passcode,
        ])->assertSessionHas('success');

        $this->assertFalse($withinTolerance->fresh()->is_late);

        $outsideTolerance = $session->attendances()->where('status', 'alpa')->firstOrFail();
        Setting::current()->update(['late_tolerance_enabled' => false]);
        $session->update(['opened_at' => now()->subMinutes(30)]);

        $this->post(route('check-in.store'), [
            'student_id' => $outsideTolerance->student_id,
            'passcode' => $session->passcode,
        ])->assertSessionHas('success');

        $this->assertFalse($outsideTolerance->fresh()->is_late);
    }

    public function test_teacher_can_manually_correct_attendance_status(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $session = ClassSession::active()->firstOrFail();
        $attendance = $session->attendances()->where('status', 'alpa')->firstOrFail();

        $this->from(route('class-sessions.show', $session->school_class_id))
            ->actingAs($teacher)
            ->patch(route('class-sessions.attendance.update', [$session, $attendance]), [
                'status' => 'izin',
                'note' => 'Surat izin dari orang tua',
            ])
            ->assertRedirect(route('class-sessions.show', $session->school_class_id))
            ->assertSessionHas('success');

        $attendance->refresh();

        $this->assertSame('izin', $attendance->status);
        $this->assertSame('Surat izin dari orang tua', $attendance->note);
        $this->assertNull($attendance->checked_in_at);
        $this->assertFalse($attendance->is_late);
    }

    public function test_teacher_can_mark_attendance_as_late(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $session = ClassSession::active()->firstOrFail();
        $attendance = $session->attendances()->where('status', 'alpa')->firstOrFail();

        $this->actingAs($teacher)
            ->patch(route('class-sessions.attendance.update', [$session, $attendance]), [
                'status' => 'terlambat',
            ])
            ->assertSessionHas('success');

        $attendance->refresh();

        $this->assertSame('hadir', $attendance->status);
        $this->assertTrue($attendance->is_late);
        $this->assertNotNull($attendance->checked_in_at);
    }

    public function test_dashboard_shows_all_class_options(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $teacher = User::where('role', 'teacher')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('XII TKR 1')
            ->assertSee('XII TPM 1')
            ->assertSee('XII TITL 1')
            ->assertSee('Portal Siswa');

        $this->actingAs($teacher)->get('/dashboard')
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Portal Siswa')
            ->assertDontSee('Log Passcode');
    }

    public function test_staff_can_open_student_portal_preview(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $student = Student::orderBy('name')->firstOrFail();

        $this->actingAs($teacher)
            ->get(route('student-portal.index'))
            ->assertOk()
            ->assertSee('Portal Siswa')
            ->assertSee('Riwayat Log Presensi Siswa')
            ->assertSee($student->name)
            ->assertSee('Pratinjau siswa');
    }

    public function test_staff_can_check_in_student_from_portal(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $session = ClassSession::active()->where('passcode_expires_at', '>', now())->firstOrFail();
        $attendance = $session->attendances()->where('status', 'alpa')->firstOrFail();

        $this->actingAs($teacher)
            ->post(route('student-portal.check-in'), [
                'student_id' => $attendance->student_id,
                'passcode' => $session->passcode,
            ])
            ->assertRedirect(route('student-portal.index', ['student_id' => $attendance->student_id]))
            ->assertSessionHas('success');

        $this->assertSame('hadir', $attendance->fresh()->status);
    }

    public function test_staff_can_submit_leave_from_student_portal(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $student = Student::orderBy('name')->firstOrFail();

        $this->actingAs($teacher)
            ->post(route('student-portal.leave'), [
                'student_id' => $student->id,
                'leave_date' => today()->toDateString(),
                'type' => 'izin',
                'reason' => 'Acara keluarga',
            ])
            ->assertRedirect(route('student-portal.index', ['student_id' => $student->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'student_id' => $student->id,
            'type' => 'izin',
            'reason' => 'Acara keluarga',
            'status' => 'pending',
        ]);
    }

    public function test_dashboard_search_filters_students_server_side(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $class = SchoolClass::firstOrFail();
        $student = $class->students()->orderBy('name')->firstOrFail();
        $otherStudent = $class->students()->whereKeyNot($student->id)->orderBy('name')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard', [
                'class_id' => $class->id,
                'search' => $student->nis,
            ]))
            ->assertOk()
            ->assertSee($student->name)
            ->assertDontSee($otherStudent->name);
    }

    public function test_teacher_and_admin_can_close_session_without_error(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();
        $session = ClassSession::active()->firstOrFail();

        $this->actingAs($teacher)
            ->patch(route('class-sessions.close', $session))
            ->assertRedirect(route('dashboard', ['class_id' => $session->school_class_id]));

        $this->assertSame('closed', $session->fresh()->status);

        $this->actingAs($teacher)
            ->get(route('dashboard', ['class_id' => $session->school_class_id]))
            ->assertOk()
            ->assertSee('Buka Sesi');
    }

    public function test_admin_management_pages_load(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        foreach ([
            '/data-master',
            '/departments',
            '/passcode-logs',
            '/leave-requests',
            '/analytics',
            '/settings',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_settings_can_update_school_and_attendance_policy(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->from(route('settings.edit'))
            ->actingAs($admin)
            ->put(route('settings.update'), [
                'school_name' => 'SMK Antartika 1 Sidoarjo',
                'school_start_time' => '06:45',
                'passcode_expiration_seconds' => 600,
                'late_tolerance_enabled' => '1',
                'daily_recap_enabled' => '1',
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'school_name' => 'SMK Antartika 1 Sidoarjo',
            'school_start_time' => '06:45',
            'passcode_expiration_seconds' => 600,
            'late_tolerance_enabled' => true,
            'daily_recap_enabled' => true,
        ]);
    }

    public function test_settings_rejects_unsupported_passcode_duration(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'school_name' => 'SMK Antartika 1 Sidoarjo',
                'school_start_time' => '06:45',
                'passcode_expiration_seconds' => 120,
                'late_tolerance_enabled' => '1',
                'daily_recap_enabled' => '0',
            ])
            ->assertSessionHasErrors('passcode_expiration_seconds');
    }

    public function test_session_poll_and_export_endpoints(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $session = ClassSession::firstOrFail();

        $this->actingAs($admin)->getJson(route('sessions.poll', $session))
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'passcode',
                'remaining_seconds',
                'expires_at',
                'total_siswa',
                'hadir',
                'terlambat',
                'sakit_izin',
                'alpa',
            ]);

        $export = $this->actingAs($admin)->get(route('class-sessions.export', $session));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
    }

    public function test_class_session_screen_loads(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $class = SchoolClass::firstOrFail();

        $this->actingAs($admin)->get("/sessions/class/{$class->id}")->assertOk();
    }

    public function test_analytics_student_history_endpoint_returns_student_rows(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $class = SchoolClass::firstOrFail();
        $student = $class->students()->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('analytics.students.history', [
                'student' => $student,
                'class_id' => $class->id,
                'period' => 'current',
            ]))
            ->assertOk()
            ->assertJsonStructure([
                'student' => ['name', 'nis', 'class'],
                'period',
                'rows',
            ])
            ->assertJsonPath('student.nis', $student->nis)
            ->assertJsonPath('student.class', $class->class_code);
    }

    public function test_daily_recap_command_emails_homeroom_teacher(): void
    {
        Mail::fake();
        Setting::current()->update(['daily_recap_enabled' => true]);
        $date = ClassSession::firstOrFail()->opened_at->toDateString();

        $this->artisan('attendance:send-daily-recap', ['--date' => $date])->assertSuccessful();

        $sent = Mail::sent(DailyAttendanceRecap::class);

        $this->assertCount(1, $sent);

        $mail = $sent->first();
        $teacher = User::where('name', 'Risky Putra')->firstOrFail();
        $this->assertSame($teacher->email, $mail->to[0]['address']);
        $this->assertGreaterThan(0, $mail->summary['total']);
        $this->assertStringContainsString('Status', $mail->csv);
    }

    public function test_daily_recap_mailable_renders_summary(): void
    {
        $teacher = User::where('role', 'teacher')->firstOrFail();

        $html = (new DailyAttendanceRecap(
            teacher: $teacher,
            dateLabel: '13/12/2026',
            csv: "Tanggal,Kelas,NIS,Nama Siswa,Status,Jam Check-in\n",
            filename: 'rekap-presensi-2026-12-13.csv',
            summary: ['hadir' => 2, 'terlambat' => 1, 'sakit' => 0, 'izin' => 0, 'alpa' => 1, 'total' => 4],
            sessionCount: 2,
        ))->render();

        $this->assertStringContainsString('Rekap Presensi Harian', $html);
        $this->assertStringContainsString($teacher->name, $html);
        $this->assertStringContainsString('Terlambat', $html);
    }

    public function test_daily_recap_command_does_nothing_when_disabled(): void
    {
        Mail::fake();
        Setting::current()->update(['daily_recap_enabled' => false]);

        $this->artisan('attendance:send-daily-recap')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_analytics_exports_download_excel_and_printable_pdf(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $class = SchoolClass::firstOrFail();

        $excel = $this->actingAs($admin)->get(route('analytics.export.excel', [
            'class_id' => $class->id,
            'period' => 'current',
        ]));

        $excel->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $excel->headers->get('Content-Type'));
        $this->assertStringContainsString('.xls', (string) $excel->headers->get('Content-Disposition'));
        $excel->assertSee('Rekapitulasi Presensi');

        $this->actingAs($admin)->get(route('analytics.export.pdf', [
            'class_id' => $class->id,
            'period' => 'current',
        ]))
            ->assertOk()
            ->assertSee('Rekapitulasi Presensi')
            ->assertSee('Cetak / Simpan sebagai PDF');
    }
}
