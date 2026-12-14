<x-layouts.app :title="'Dashboard Guru'">
    @php
        $room = match ($schoolClass?->department?->code) {
            'RPL' => 'Lab Komputer 3',
            'TKR' => 'Lab Otomotif',
            'TPM' => 'Lab Mesin',
            'TITL' => 'Lab Listrik',
            default => 'Ruang Kelas',
        };
    @endphp

    <div class="space-y-8">
        <x-session-summary
            :session="$session"
            :school-class="$schoolClass"
            :room="$room"
            :total-students="$stats['total_students']"
            :hadir="$stats['hadir']"
            :izin-sakit="$stats['izin_sakit']"
            :alpa="$stats['alpa']"
            :classes="$availableClasses"
            :show-class-picker="true"
        />

        <x-attendance-table
            :session="$session"
            :students="$students"
            :hadir-count="$stats['hadir']"
            :search="$search"
            :class-id="$schoolClass?->id"
        />
    </div>
</x-layouts.app>
