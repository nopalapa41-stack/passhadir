<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\PasscodeAttempt;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class PasscodeLogController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request)
    {
        $sessions = ClassSession::with(['schoolClass', 'teacher'])
            ->when($request->filled('class'), fn ($q) => $q->whereHas(
                'schoolClass',
                fn ($sub) => $sub->where('class_code', $request->string('class'))
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q');
                $q->whereHas('schoolClass', fn ($sub) => $sub->where('class_code', 'like', "%{$term}%"))
                    ->orWhereHas('teacher', fn ($sub) => $sub->where('name', 'like', "%{$term}%"));
            })
            ->latest('opened_at')
            ->paginate(10)
            ->withQueryString();

        return view('passcode-logs.index', [
            'sessions' => $sessions,
            'summary' => $this->analytics->passcodeAuditSummary(),
            'avgRedemptionMinutes' => $this->averageRedemptionTime(),
        ]);
    }

    private function averageRedemptionTime(): string
    {
        $avgSeconds = PasscodeAttempt::valid()
            ->with('classSession:id,opened_at')
            ->get()
            ->map(fn (PasscodeAttempt $attempt) => $attempt->classSession
                ? $attempt->classSession->opened_at->diffInSeconds($attempt->attempted_at)
                : null)
            ->filter()
            ->avg() ?? 0;

        return sprintf('%02d:%02d', intdiv((int) $avgSeconds, 60), (int) $avgSeconds % 60);
    }
}
