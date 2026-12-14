<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Presensi Harian</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F4F7FD; color: #0B1C30; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #F4F7FD; padding: 28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden;">
                    <tr>
                        <td style="background-color: #004AC6; padding: 24px 28px;">
                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #DBEAFE;">Pass Hadir</p>
                            <h1 style="margin: 6px 0 0; font-size: 22px; line-height: 30px; font-weight: 700; color: #FFFFFF;">Rekap Presensi Harian</h1>
                            <p style="margin: 6px 0 0; font-size: 13px; color: #DBEAFE;">{{ $dateLabel }}</p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 28px;">
                            <p style="margin: 0; font-size: 15px; line-height: 24px;">Halo <strong>{{ $teacher->name }}</strong>,</p>
                            <p style="margin: 8px 0 0; font-size: 14px; line-height: 22px; color: #434655;">
                                Berikut ringkasan kehadiran siswa untuk kelas yang Anda ampu pada {{ $dateLabel }}.
                                Rekap detail per siswa tersedia pada lampiran CSV.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top: 22px;">
                                <tr>
                                    <td width="50%" style="padding: 0 5px 10px 0;">
                                        <div style="border: 1px solid #EFF4FF; border-radius: 8px; background-color: #F8FAFF; padding: 14px;">
                                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #434655;">Hadir</p>
                                            <p style="margin: 5px 0 0; font-size: 24px; font-weight: 700; color: #006C49;">{{ $summary['hadir'] }}</p>
                                        </div>
                                    </td>
                                    <td width="50%" style="padding: 0 0 10px 5px;">
                                        <div style="border: 1px solid #EFF4FF; border-radius: 8px; background-color: #F8FAFF; padding: 14px;">
                                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #434655;">Terlambat</p>
                                            <p style="margin: 5px 0 0; font-size: 24px; font-weight: 700; color: #B45309;">{{ $summary['terlambat'] }}</p>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="50%" style="padding: 0 5px 10px 0;">
                                        <div style="border: 1px solid #EFF4FF; border-radius: 8px; background-color: #F8FAFF; padding: 14px;">
                                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #434655;">Izin / Sakit</p>
                                            <p style="margin: 5px 0 0; font-size: 24px; font-weight: 700; color: #784B00;">{{ $summary['izin'] + $summary['sakit'] }}</p>
                                        </div>
                                    </td>
                                    <td width="50%" style="padding: 0 0 10px 5px;">
                                        <div style="border: 1px solid #EFF4FF; border-radius: 8px; background-color: #F8FAFF; padding: 14px;">
                                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #434655;">Alpa</p>
                                            <p style="margin: 5px 0 0; font-size: 24px; font-weight: 700; color: #BA1A1A;">{{ $summary['alpa'] }}</p>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 16px 0 0; font-size: 13px; line-height: 21px; color: #434655;">
                                Total {{ $summary['total'] }} catatan presensi dari {{ $sessionCount }} sesi.
                                Terlambat dihitung sebagai hadir, tetapi tetap ditandai pada lampiran.
                            </p>

                            <a href="{{ route('dashboard') }}"
                               style="display: inline-block; margin-top: 22px; border-radius: 8px; background-color: #004AC6; padding: 11px 18px; font-size: 13px; font-weight: 700; color: #FFFFFF; text-decoration: none;">
                                Buka Dashboard Guru
                            </a>

                            <p style="margin: 24px 0 0; padding-top: 18px; border-top: 1px solid #EFF4FF; font-size: 11px; line-height: 18px; color: #737686;">
                                Email ini dikirim otomatis oleh Pass Hadir setiap pukul 16:30 WIB.
                                Jika rekap harian tidak diperlukan, admin dapat menonaktifkannya di Pengaturan Sistem.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
