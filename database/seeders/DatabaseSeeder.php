<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Setting::firstOrCreate([], [
            'school_name' => 'SMK ANTARTIKA 1 SIDOARJO',
            'school_start_time' => '07:00:00',
            'late_cutoff_minutes' => 15,
            'late_tolerance_enabled' => true,
            'daily_recap_enabled' => true,
            'passcode_expiration_seconds' => 300,
        ]);

        // --- Admin & TU account ---
        $admin = User::factory()->create([
            'employee_id' => 'ADM-991',
            'name' => 'Dina Marlina',
            'username' => 'admin.passhadir',
            'email' => 'admin@passhadir.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'department' => 'Administration',
        ]);

        // --- Teachers ---
        $teacherDefinitions = [
            ['EMP-0042', 'Atik', 'Atik.passhadir', 'Mathematics'],
            ['EMP-0101', 'Risky Putra', 'Riskyputra.passhadir', 'RPL'],
            ['EMP-0201', 'Agus Prasetyo', 'Agusprasetyo.passhadir', 'TKR'],
            ['EMP-0202', 'Nanda', 'Nanda.passhadir', 'TPM'],
            ['EMP-0203', 'Putra', 'Putra.passhadir', 'TITL'],
        ];

        $teachers = collect($teacherDefinitions)->map(fn ($t) => User::factory()->create([
            'employee_id' => $t[0],
            'name' => $t[1],
            'username' => $t[2],
            'email' => Str::slug($t[1], '.').'@passhadir.test',
            'password' => Hash::make('password'),
            'role' => 'teacher',
            'department' => $t[3],
        ]));

        // --- Departments ---
        $departmentDefinitions = [
            ['RPL', 'Rekayasa Perangkat Lunak', 'Risky Putra'],
            ['TKR', 'Teknik Kendaraan Ringan', 'Agus Prasetyo'],
            ['TPM', 'Teknik Pemesinan', 'Nanda'],
            ['TITL', 'Teknik Instalasi Tenaga Listrik', 'Putra'],
        ];

        $departments = collect($departmentDefinitions)->map(function ($d) use ($teachers) {
            return Department::create([
                'code' => $d[0],
                'name' => $d[1],
                'department_head_id' => $teachers->firstWhere('name', $d[2])?->id,
            ]);
        })->keyBy('code');

        // --- School classes ---
        $classDefinitions = [
            ['XII RPL 1', 'RPL', 12, 'Risky Putra'],
            ['XII TKR 1', 'TKR', 12, 'Agus Prasetyo'],
            ['XII TPM 1', 'TPM', 12, 'Nanda'],
            ['XII TITL 1', 'TITL', 12, 'Putra'],
        ];

        $classes = collect($classDefinitions)->map(function ($c) use ($departments, $teachers) {
            return SchoolClass::create([
                'class_code' => $c[0],
                'department_id' => $departments[$c[1]]->id,
                'grade_level' => $c[2],
                'homeroom_teacher_id' => $teachers->firstWhere('name', $c[3])?->id ?? $teachers->first()->id,
            ]);
        })->keyBy('class_code');

        // --- Students: daftar RPL sesuai lembar cek list (45 siswa) ---
        $rplStudents = [
            ['0082341001', 'ABIYAN ABDHUL RIESKY'],
            ['0082341002', 'ABRISYAM AHNAF SANTOSO'],
            ['0082341003', 'ACHMAD AFRIL BAGUS PRASETYO'],
            ['0082341004', 'ACHMAD SANDI MAULANA SYIFA'],
            ['0082341005', 'BADAR MAC FADHIL'],
            ['0082341006', 'CLARESTA ARISTAWATI'],
            ['0082341007', 'FAUZAN FIRDAUS'],
            ['0082341008', 'FAUZI AL AYUBI'],
            ['0082341009', 'FIRGO NOVELDIANSYAH'],
            ['0082341010', 'GALANG NUR YUDHISTIRA'],
            ['0082341011', 'HABIBURRAHMAN RAFSANJANI'],
            ['0082341012', 'HIDAYATUL MUSTAPID'],
            ['0082341013', 'JOELIO ABDIEL FERDINAND'],
            ['0082341014', "JOEVANT O'CONNOR RENAULT"],
            ['0082341015', 'LANDRA EKA PUTRI RISVALIA'],
            ['0082341016', 'M. RYAN ARISANDY'],
            ['0082341017', 'MARVEL CANDRA WINATA'],
            ['0082341018', 'MAULANA RASYA MAHENDRA'],
            ['0082341019', 'MOCH. NOVAL RIZKY RAMADHAN'],
            ['0082341020', 'MOCHAMMAD ALDIANSYAH'],
            ['0082341021', 'MOCHAMMAD NINDAR DEO PRADITYA'],
            ['0082341022', 'MOHAMMAD IBAD HABIBULLOH'],
            ['0082341023', 'MUHAMAD HAFIZ MUKTI WIBOWO'],
            ['0082341024', 'MUHAMMAD NIZAR CANDRA WINATA'],
            ['0082341025', 'MUHAMMAD RIFQI HAFIZUDDIN'],
            ['0082341026', 'MUHAMMAD ZACKLY IBROHIM'],
            ['0082341027', 'NAYAKA PUTRA SADEWA'],
            ['0082341028', 'NOVAN ARYA SYAHPUTRA'],
            ['0082341029', 'NOVITA HERAWATI LIONO'],
            ['0082341030', 'PUNGKY RUSMAWAN'],
            ['0082341031', 'RAFI IHSANUDDIN WAFA'],
            ['0082341032', 'RAFRIZZA HERLAMBANG WIJAYA'],
            ['0082341033', 'ROBERT STUART EKLESSIA'],
            ['0082341034', 'ROSSA KARTIKA DWI APRILLIA'],
            ['0082341035', 'ROYYAN DWI SUBONO'],
            ['0082341036', 'SATRIA MAHATVA TUNGGA'],
            ['0082341037', 'SHEVA MAULANA RAMADHAN'],
            ['0082341038', 'SYAMSURIZAL DWI NUR ALIANSYAH'],
            ['0082341039', 'TIARA PUTRI OKTAVIA'],
            ['0082341040', 'VALENTINO ATHALLA AKBAR'],
            ['0082341041', 'VINO HAFIZH KHAIRUDDIN'],
            ['0082341042', 'WAHYU FARRAS SATYA MAHARDIKA'],
            ['0082341043', 'YOGA PRATAMA'],
            ['0082341044', 'ZAKY AVRIANO NUGROHO'],
            ['0082341045', 'ZUUMAR IZZATUL ZIDNA FANN'],
        ];

        $rplClass = $classes->get('XII RPL 1');

        $rplClass->students()->createMany(
            collect($rplStudents)->map(fn ($s) => [
                'nis' => $s[0],
                'name' => $s[1],
                'status' => 'active',
            ])->all()
        );

        // --- Randomized students for TKR, TPM, TITL (28-42 per class) ---
        $usedNis = Student::pluck('nis')->flip()->all();

        $summary = [
            [$rplClass->class_code, $rplClass->department->code, $rplClass->homeroomTeacher->name, count($rplStudents), $rplStudents[0][0]],
        ];

        foreach (['XII TKR 1', 'XII TPM 1', 'XII TITL 1'] as $classCode) {
            $class = $classes->get($classCode);
            $studentCount = random_int(28, 42);
            $rows = [];

            for ($i = 0; $i < $studentCount; $i++) {
                do {
                    $nisn = sprintf('%010d', random_int(0, 9999999999));
                } while (isset($usedNis[$nisn]));

                $usedNis[$nisn] = true;

                $rows[] = [
                    'nis' => $nisn,
                    'name' => fake('id_ID')->name(),
                    'status' => 'active',
                ];
            }

            $class->students()->createMany($rows);

            $summary[] = [
                $class->class_code,
                $class->department->code,
                $class->homeroomTeacher->name,
                $studentCount,
                $rows[0]['nis'],
            ];
        }

        if ($this->command) {
            $this->command->table(
                ['Kelas', 'Jurusan', 'Wali Kelas', 'Jumlah Siswa', 'Contoh NISN'],
                $summary
            );
        }

        // --- A sample active session on "XII RPL 1" ---
        $session = ClassSession::create([
            'school_class_id' => $rplClass->id,
            'teacher_id' => $teachers->firstWhere('name', 'Risky Putra')->id,
            'passcode' => '8492',
            'status' => 'active',
            'passcode_duration_seconds' => 300,
            'opened_at' => now()->subMinutes(17),
            'passcode_expires_at' => now()->addSeconds(300),
        ]);

        $rplClass->students->each(function (Student $student, int $i) use ($session) {
            $status = match ($i) {
                0, 1, 2 => 'hadir',
                3 => 'sakit',
                default => 'alpa',
            };

            $isLate = $status === 'hadir' && $i === 2;

            $checkedInAt = match ($i) {
                0 => now()->subMinutes(16),
                1 => now()->subMinutes(15),
                2 => now()->subMinute(),
                default => null,
            };

            $session->attendances()->create([
                'student_id' => $student->id,
                'status' => $status,
                'is_late' => $isLate,
                'checked_in_at' => $checkedInAt,
            ]);
        });

        // --- Sedikit leave request (1 saja) ---
        $leaveStudent = Student::first();
        if ($leaveStudent) {
            LeaveRequest::create([
                'student_id' => $leaveStudent->id,
                'leave_date' => today(),
                'type' => 'sakit',
                'reason' => 'Demam dan flu ringan',
                'status' => 'pending',
            ]);
        }
    }
}
