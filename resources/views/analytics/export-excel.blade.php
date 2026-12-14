<!DOCTYPE html>
<html lang="id" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <meta name="ProgId" content="Excel.Sheet">
    <title>Rekap Presensi {{ $selectedClass->class_code }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #0B1C30; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #434655; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #C9D4E5; padding: 6px 8px; }
        th { background: #EFF4FF; text-align: left; font-weight: bold; }
        td.num { text-align: center; }
        .summary { margin-bottom: 16px; }
    </style>
</head>
<body>
    <h1>Rekapitulasi Presensi {{ $selectedClass->class_code }}</h1>
    <p>
        {{ $periodOptions[$period] }} &middot; {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }}
        @if ($search) &middot; Pencarian: {{ $search }} @endif
        @if ($statusFilter) &middot; Status: {{ $statusFilter }} @endif
    </p>

    <table class="summary">
        <tr>
            <th>Rata-rata Presensi</th>
            <th>Total Siswa</th>
            <th>Total Sesi</th>
            <th>Izin &amp; Sakit</th>
            <th>Alpa</th>
        </tr>
        <tr>
            <td>{{ $summary['rate'] }}%</td>
            <td>{{ $summary['total_students'] }}</td>
            <td>{{ $summary['sessions_count'] }}</td>
            <td>{{ $summary['izin_sakit'] }}</td>
            <td>{{ $summary['alpa'] }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>NIS</th>
                <th>Hadir</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Alpa</th>
                <th>Total Sesi</th>
                <th>Persentase</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($recap as $index => $row)
                <tr>
                    <td class="num">{{ $recap->firstItem() + $index }}</td>
                    <td>{{ $row->student->name }}</td>
                    <td>{{ $row->student->nis }}</td>
                    <td class="num">{{ $row->h }}</td>
                    <td class="num">{{ $row->s }}</td>
                    <td class="num">{{ $row->i }}</td>
                    <td class="num">{{ $row->a }}</td>
                    <td class="num">{{ $row->total }}</td>
                    <td class="num">{{ $row->pct }}%</td>
                    <td>{{ $row->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="num">Belum ada data siswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
