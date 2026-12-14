# Dokumentasi Tim PassHadir

## 1. Gambaran Singkat

PassHadir adalah aplikasi presensi sekolah berbasis web. Guru membuka sesi presensi untuk sebuah kelas, sistem membuat passcode 4 digit, lalu siswa melakukan check-in melalui kiosk tanpa perlu login.

Tujuan utama sistem:

- mempercepat presensi di kelas;
- mengurangi input manual guru;
- menyimpan riwayat kehadiran secara terstruktur;
- menyediakan audit setiap percobaan passcode;
- membantu admin mengelola izin dan sakit;
- menyediakan laporan presensi per sesi dalam format CSV.

## 2. Teknologi yang Digunakan

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Tampilan | Blade, Tailwind CSS v4, Alpine.js |
| Database lokal | MySQL atau MariaDB |
| Database produksi yang disarankan | MySQL atau MariaDB |
| Asset build | Vite |
| Autentikasi | Laravel Breeze |
| API internal | Laravel route dan Sanctum |
| Bahasa antarmuka | Bahasa Indonesia |

## 3. Role dan Tanggung Jawab

### Admin / TU

Admin memiliki akses ke fungsi pengelolaan sekolah:

- melihat dashboard;
- mengelola siswa;
- mengelola akun guru dan admin;
- membuka atau mengawasi sesi kelas;
- melihat Log Passcode;
- mencatat dan memproses Izin & Sakit;
- mengubah pengaturan sekolah;
- mengunduh laporan presensi.

### Guru

Guru berfokus pada kegiatan presensi kelas:

- login ke portal;
- memilih kelas;
- membuka sesi presensi;
- membagikan passcode kepada siswa;
- membuat passcode baru;
- menjeda atau menutup sesi;
- memantau jumlah siswa yang sudah hadir;
- mengunduh laporan sesi.

### Siswa

Siswa menggunakan kiosk publik di halaman utama tanpa login:

1. mencari nama atau NIS;
2. memilih identitasnya;
3. memasukkan passcode dari guru;
4. menerima notifikasi berhasil atau gagal.

## 4. Modul Aplikasi

### 4.1 Dashboard

Dashboard menampilkan kondisi presensi hari ini:

- total siswa aktif;
- jumlah hadir;
- jumlah izin/sakit;
- jumlah alpa;
- pengajuan izin yang masih pending;
- daftar sesi kelas dan progres kehadiran;
- aktivitas presensi terbaru.

Dashboard adalah halaman pemantauan, bukan tempat utama untuk melakukan check-in.

### 4.2 Data Siswa dan Guru

Admin dapat menambah, mengubah, dan menghapus data siswa serta akun staff.

Data siswa penting:

- NIS;
- nama;
- kelas;
- status aktif atau tidak aktif.

Data akun staff penting:

- employee ID;
- nama;
- username (dipakai untuk login);
- email;
- role;
- departemen;
- status akun;
- password.

### 4.3 Sesi Kelas

Sesi kelas adalah periode presensi untuk satu kelas.

Saat sesi dibuka:

1. sesi aktif lama untuk kelas yang sama ditutup;
2. sistem membuat passcode acak 4 digit;
3. masa berlaku passcode diambil dari pengaturan sekolah;
4. siswa aktif di kelas tersebut dibuatkan record presensi awal dengan status `alpa`;
5. guru melihat passcode dan timer.

Status sesi:

| Status | Arti |
|---|---|
| `active` | Siswa masih dapat check-in |
| `paused` | Check-in sementara dihentikan |
| `closed` | Sesi selesai dan tidak menerima check-in |
| `expired` | Status untuk sesi/kode yang sudah kedaluwarsa |

### 4.4 Kiosk Check-in

Kiosk berada di halaman `/` dan dapat dibuka tanpa login.

Sistem akan memvalidasi:

- siswa harus aktif;
- siswa harus memiliki kelas;
- harus ada sesi aktif untuk kelas siswa;
- passcode harus terdiri dari 4 digit;
- passcode belum kedaluwarsa;
- passcode harus cocok dengan sesi;
- setiap percobaan dicatat ke audit log.

Route check-in dibatasi maksimal 10 request per menit per sumber request untuk mengurangi percobaan brute-force passcode.

### 4.5 Log Passcode

Log Passcode digunakan untuk audit keamanan dan pemeriksaan masalah presensi.

Informasi yang disimpan:

- sesi kelas;
- siswa;
- kode yang dimasukkan;
- valid atau tidak;
- alasan kegagalan;
- alamat IP;
- waktu percobaan.

Contoh `flag_reason`:

- `wrong_code` — kode salah;
- `expired` — kode kedaluwarsa;
- `session_not_active` — sesi tidak aktif.

### 4.6 Izin & Sakit

Admin dapat mencatat pengajuan izin atau sakit untuk siswa.

Alurnya:

1. admin memilih siswa;
2. admin memilih tanggal;
3. admin memilih jenis `izin` atau `sakit`;
4. admin menulis keterangan;
5. data disimpan sebagai `pending`;
6. admin menyetujui atau menolak;
7. jika disetujui, presensi siswa pada tanggal tersebut diperbarui menjadi `izin` atau `sakit`.

Status pengajuan:

| Status | Arti |
|---|---|
| `pending` | Menunggu pemeriksaan |
| `approved` | Disetujui |
| `rejected` | Ditolak |

### 4.7 Pengaturan

Admin dan guru dapat mengatur:

- nama sekolah;
- jam mulai sekolah;
- durasi berlaku passcode (3, 5, 10, atau 15 menit; default 5 menit);
- toleransi keterlambatan (default 15 menit, dapat dinonaktifkan);
- rekap harian email ke wali kelas pukul 16:30 WIB.

## 5. Alur Operasional Harian

### Sebelum pelajaran

1. Admin memastikan data siswa, kelas, dan guru sudah benar.
2. Guru login ke portal.
3. Guru memilih kelas yang akan diajar.
4. Guru membuka sesi.
5. Guru menampilkan passcode di papan atau proyektor.

### Saat presensi berlangsung

1. Siswa membuka kiosk.
2. Siswa mencari nama/NIS.
3. Siswa memasukkan passcode.
4. Sistem mencatat siswa sebagai `hadir` jika valid. Check-in setelah batas toleransi ditandai `Terlambat` dan tetap dihitung hadir.
5. Guru memantau jumlah hadir pada halaman sesi.
6. Guru melakukan generate ulang jika passcode sudah kedaluwarsa atau perlu diganti.

### Setelah presensi

1. Guru menutup sesi.
2. Siswa yang belum check-in tetap berstatus `alpa`.
3. Admin memeriksa pengajuan izin/sakit.
4. Admin memeriksa Log Passcode jika ada percobaan mencurigakan.
5. Guru atau admin mengunduh laporan CSV jika dibutuhkan.
6. Sistem mengirim rekap harian ke email wali kelas pukul 16:30 WIB jika fitur diaktifkan.

## 6. Struktur Folder Penting

```text
app/
├── Http/Controllers/       Controller halaman dan proses request
├── Http/Requests/          Validasi request terpisah
├── Http/Middleware/        Pembatasan role
├── Models/                 Representasi tabel database
└── Services/               Logika bisnis presensi dan dashboard

database/
├── migrations/             Struktur tabel
├── factories/              Factory untuk testing
└── seeders/                Data awal/demo

resources/
├── views/                  Halaman Blade
├── css/app.css             Design token dan style global
└── js/app.js               Timer dan polling sesi

routes/
├── web.php                 Route halaman web
├── api.php                 Route API
└── auth.php                Route login dan akun

docs/
├── README.md               Dokumentasi tim ini
└── passhadir-erd-uml-userflow.md
                           ERD, UML, user flow, workflow
```

## 7. Model Data Inti

Relasi bisnis utama:

```text
User
 ├── membuka banyak ClassSession
 ├── menjadi wali banyak SchoolClass
 └── meninjau banyak LeaveRequest

Department
 └── memiliki banyak SchoolClass

SchoolClass
 ├── memiliki banyak Student
 └── memiliki banyak ClassSession

ClassSession
 ├── memiliki banyak Attendance
 └── memiliki banyak PasscodeAttempt

Student
 ├── memiliki banyak Attendance
 ├── memiliki banyak PasscodeAttempt
 └── memiliki banyak LeaveRequest
```

## 8. Cara Menjalankan Proyek

### Persyaratan

- PHP 8.3 atau lebih baru;
- Composer;
- Node.js 20 atau lebih baru;
- npm;
- MySQL/MariaDB (mis. melalui Laragon atau XAMPP) untuk lokal maupun produksi.

### Instalasi

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
```

### Menjalankan aplikasi

Terminal pertama:

```bash
php artisan serve
```

Terminal kedua:

```bash
npm run dev
```

Alamat penting:

| Alamat | Kegunaan |
|---|---|
| `/` | Kiosk check-in siswa |
| `/login` | Login admin/guru |
| `/dashboard` | Dashboard portal |
| `/sessions/class/{id}` | Halaman sesi kelas |
| `/leave-requests` | Manajemen izin/sakit admin |
| `/passcode-logs` | Audit passcode admin |
| `/settings` | Pengaturan admin |

## 9. Akun Demo Seeder

Seeder menyediakan akun demo dengan password `password`.

- Admin/TU: username `admin.passhadir`.
- Guru: username `<NamaTanpaSpasi>.passhadir` (mis. `Riskyputra.passhadir`).
- Siswa tidak login; check-in lewat kiosk dengan nama/NIS dan passcode kelas.

Semua akun staff (admin & guru) login memakai **username saja**.

Gunakan hanya untuk development. Sebelum production:

- hapus atau ubah semua password demo;
- gunakan email sekolah yang benar;
- pastikan email sudah diverifikasi;
- matikan pendaftaran publik jika akun hanya boleh dibuat admin;
- jangan menyimpan credential demo di dokumentasi production.

## 10. Aturan Pengembangan Tim

### Saat menambah fitur

1. Buat atau ubah migration terlebih dahulu.
2. Buat/update model dan relasi.
3. Pisahkan validasi ke Form Request.
4. Letakkan logika bisnis di Service jika melibatkan beberapa tabel.
5. Tambahkan route dengan middleware yang sesuai.
6. Buat atau update view Blade.
7. Tambahkan test untuk alur normal dan alur gagal.
8. Jalankan `php artisan view:cache` dan `npm run build` sebelum merge.

### Aturan keamanan

- Jangan menerima status presensi dari input frontend tanpa validasi server.
- Jangan mempercayai `student_id` tanpa memastikan hubungan dengan sesi kelas.
- Semua aksi admin harus berada di balik `auth`, `verified`, dan `role:admin`.
- Semua perubahan presensi manual harus memiliki alasan dan sebaiknya dicatat dalam audit log.
- Jangan menampilkan password, token, atau data sensitif di log.
- Gunakan HTTPS pada deployment.

## 11. Catatan yang Perlu Diperbaiki Sebelum Production

Beberapa hal masih perlu diselesaikan oleh tim:

1. Tambahkan pembatasan agar guru hanya dapat mengelola kelas yang memang ditugaskan kepadanya.
2. Pastikan check-in siswa tidak dapat diarahkan ke sesi kelas lain melalui manipulasi request.
3. Ganti data riwayat placeholder di halaman kiosk dengan data presensi database sebenarnya.
4. Tambahkan upload lampiran surat sakit/izin jika diperlukan sekolah.
5. Pertimbangkan menonaktifkan route `/register` dan biarkan akun dibuat oleh admin.
6. Tambahkan test feature untuk login, check-in valid, kode salah, kode kedaluwarsa, sesi dijeda, dan approval izin.
7. Gunakan Redis untuk session, cache, queue, dan komunikasi real-time jika jumlah siswa besar.
8. Siapkan backup database otomatis dan monitoring error.

## 12. Definisi Selesai Sebuah Fitur

Sebuah fitur dianggap selesai jika:

- bisa digunakan dari UI;
- memiliki route dan middleware yang benar;
- memiliki validasi server;
- memiliki state kosong dan pesan error;
- tidak menggunakan data dummy untuk alur produksi;
- sudah diuji pada desktop dan mobile;
- tidak merusak role atau fitur lain;
- dokumentasinya diperbarui.

