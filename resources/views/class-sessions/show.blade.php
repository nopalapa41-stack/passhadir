<x-layouts.app :title="'Dashboard Guru'">
    @php
        $room = match ($schoolClass->department?->code) {
            'RPL' => 'Lab Komputer 3',
            'TKR' => 'Lab Otomotif',
            'TPM' => 'Lab Mesin',
            'TITL' => 'Lab Listrik',
            default => 'Ruang Kelas',
        };
        $totalStudents = $schoolClass->students()->active()->count();
        $hadir = $session->countByStatus('hadir');
        $izinSakit = $session->countByStatus('sakit') + $session->countByStatus('izin');
        $alpa = $session->countByStatus('alpa');
    @endphp

    <div class="space-y-8">
        <x-session-summary
            :session="$session"
            :school-class="$schoolClass"
            :room="$room"
            :total-students="$totalStudents"
            :hadir="$hadir"
            :izin-sakit="$izinSakit"
            :alpa="$alpa"
            :show-regenerate="true"
            :close-confirm="true"
        />

        <x-attendance-table
            :session="$session"
            :students="$students"
            :hadir-count="$hadir"
            :search="$search"
            :class-id="$schoolClass->id"
            :search-action="route('class-sessions.show', $schoolClass)"
        />
    </div>
</x-layouts.app>
