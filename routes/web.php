<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Api\ClassSessionStatusController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ClassSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\PasscodeLogController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

/* Public student kiosk: no login, students search their name and enter the class passcode. */
Route::get('/', [CheckInController::class, 'create'])->name('check-in.create');
Route::get('/check-in/students', [CheckInController::class, 'searchStudents'])->middleware('throttle:30,1')->name('check-in.students');
Route::post('/check-in', [CheckInController::class, 'store'])->middleware('throttle:10,1')->name('check-in.store');
Route::redirect('/student/login', '/');

/*
|--------------------------------------------------------------------------
| Authenticated routes — Institutional Portal (admin + teacher)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'role:admin,teacher'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/students/{student}', [AnalyticsController::class, 'studentHistory'])->name('analytics.students.history');
    Route::get('/analytics/export/excel', [AnalyticsController::class, 'exportExcel'])->name('analytics.export.excel');
    Route::get('/analytics/export/pdf', [AnalyticsController::class, 'exportPdf'])->name('analytics.export.pdf');

    // Teacher live session screen (teacher who owns the class OR any admin)
    Route::get('/sessions/class/{schoolClass}', [ClassSessionController::class, 'show'])->name('class-sessions.show');
    Route::post('/sessions', [ClassSessionController::class, 'store'])->name('class-sessions.store');
    Route::patch('/sessions/{classSession}/regenerate', [ClassSessionController::class, 'regenerate'])->name('class-sessions.regenerate');
    Route::patch('/sessions/{classSession}/pause', [ClassSessionController::class, 'pause'])->name('class-sessions.pause');
    Route::patch('/sessions/{classSession}/close', [ClassSessionController::class, 'close'])->name('class-sessions.close');
    Route::patch('/sessions/{classSession}/attendances/{attendance}', [ClassSessionController::class, 'updateAttendance'])->name('class-sessions.attendance.update');
    Route::get('/sessions/{classSession}/poll', [ClassSessionStatusController::class, 'show'])->name('sessions.poll');
    Route::get('/sessions/{classSession}/export', [ClassSessionController::class, 'export'])->name('class-sessions.export');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Student portal preview for staff, with per-student attendance history and actions.
    Route::get('/portal-siswa', [StudentPortalController::class, 'index'])->name('student-portal.index');
    Route::post('/portal-siswa/check-in', [StudentPortalController::class, 'checkIn'])->name('student-portal.check-in');
    Route::post('/portal-siswa/leave', [StudentPortalController::class, 'leave'])->name('student-portal.leave');

    // Admin-only management area
    Route::middleware('role:admin')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments/classes', [DepartmentController::class, 'storeClass'])->name('departments.classes.store');
        Route::delete('/departments/classes/{schoolClass}', [DepartmentController::class, 'destroyClass'])->name('departments.classes.destroy');
        Route::get('/data-master', [StudentController::class, 'index'])->name('data-master.index');
        Route::post('/data-master/students', [StudentController::class, 'store'])->name('students.store');
        Route::put('/data-master/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/data-master/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('/data-master/staff', [TeacherController::class, 'index'])->name('data-master.staff');
        Route::post('/data-master/staff', [TeacherController::class, 'store'])->name('staff.store');
        Route::delete('/data-master/staff/{user}', [TeacherController::class, 'destroy'])->name('staff.destroy');

        Route::get('/passcode-logs', [PasscodeLogController::class, 'index'])->name('passcode-logs.index');

        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('/leave-requests', [LeaveRequestController::class, 'store'])->name('leave-requests.store');
        Route::patch('/leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leave-requests.approve');
        Route::patch('/leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leave-requests.reject');
    });
});

require __DIR__.'/auth.php';
