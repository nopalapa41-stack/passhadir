<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Presensi {{ $selectedClass->class_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0B1C30; background: #fff; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        .muted { color: #5B6475; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0B1C30; padding-bottom: 12px; }
        .summary { display: flex; gap: 12px; margin: 18px 0 22px; }
        .card { flex: 1; border: 1px solid #C9D4E5; border-radius: 6px; padding: 10px 12px; }
        .card span { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; color: #5B6475; }
        .card strong { display: block; margin-top: 4px; font-size: 18px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #C9D4E5; padding: 6px 8px; }
        th { background: #EFF4FF; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.3px; }
        td.num { text-align: center; }
        .footer { margin-top: 20px; font-size: 10px; color: #5B6475; }
        .print-bar { margin-bottom: 18px; }
        .print-bar button { cursor: pointer; height: 36px; padding: 0 18px; border: 0; border-radius: 6px; background: #004AC6; color: #fff; font-weight: 600; }
        @media print {
            body { padding: 0; }
            .print-bar { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-bar">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    <div class="header">
        <div>
            <h1>Rekapitulasi Presensi {{ $selectedClass->class_code }}</h1>
            <div class="muted">{{ $periodOptions[$period] }} &middot; {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }}</div>
        </div>
        <div class="muted" style="text-align: right;">
            <div>{{ $semesterLabel }}</div>
            <div>Dicetak {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="summary">
        <div class="card">
            <span>Rata-rata Presensi</span>
            <strong>{{ $summary['rate'] }}%</strong>
        </div>
        <div class="card">
            <span>Total Siswa</span>
            <strong>{{ $summary['total_students'] }}</strong>
        </div>
        <div class="card">
            <span>Total Sesi</span>
            <strong>{{ $summary['sessions_count'] }}</strong>
        </div>
        <div class="card">
            <span>Izin &amp; Sakit</span>
            <strong>{{ $summary['izin_sakit'] }}</strong>
        </div>
        <div class="card">
            <span>Alpa</span>
            <strong>{{ $summary['alpa'] }}</strong>
        </div>
    </div>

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

    <div class="footer">
        @if ($search) Filter pencarian: {{ $search }}. @endif
        @if ($statusFilter) Filter status: {{ $statusFilter }}. @endif
        Dokumen dihasilkan oleh sistem PassHadir.
    </div>
</body>
</html>
