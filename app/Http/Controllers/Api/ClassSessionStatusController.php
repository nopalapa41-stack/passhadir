<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use Illuminate\Http\JsonResponse;

class ClassSessionStatusController extends Controller
{
    public function show(ClassSession $classSession): JsonResponse
    {
        return response()->json([
            'status' => $classSession->status,
            'passcode' => $classSession->passcode,
            'remaining_seconds' => $classSession->remainingSeconds(),
            'expires_at' => $classSession->passcode_expires_at?->toIso8601String(),
            'total_siswa' => $classSession->attendances()->count(),
            'hadir' => $classSession->countByStatus('hadir'),
            'terlambat' => $classSession->attendances()->where('is_late', true)->count(),
            'sakit_izin' => $classSession->countByStatus('sakit') + $classSession->countByStatus('izin'),
            'alpa' => $classSession->countByStatus('alpa'),
        ]);
    }
}
