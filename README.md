# PassHadir — Institutional Attendance Portal

Laravel 13 + Blade + Tailwind CSS v4 + MySQL. Dibangun berdasarkan desain Google Stitch
(sistem presensi sekolah berbasis passcode kelas 4-digit).

Dokumentasi onboarding tim, struktur modul, ERD, UML, user flow, dan workflow tersedia di [docs/README.md](docs/README.md) dan [docs/passhadir-erd-uml-userflow.md](docs/passhadir-erd-uml-userflow.md).

---

## 1. Analisis UI/UX & Fitur

### Peran pengguna
| Peran | Akses |
|---|---|
| **Admin/TU** | Seluruh portal: Overview, Data Master, Department Management, Passcode Logs, Analytics, Settings |
| **Guru** | Halaman sesi kelas: generate/rotasi passcode, jeda/tutup sesi, lihat log kehadiran real-time |
| **Siswa** | Kiosk publik (`/`) tanpa login: cari nama/NIS lalu input passcode 4 digit |

### User flow inti
1. Guru membuka `Sesi Kelas` → sistem generate passcode 4 digit + set masa berlaku (default 5 menit; opsi 3/5/10/15 menit di Settings).
2. Guru menuliskan passcode di papan tulis / menampilkannya di layar.
3. Siswa membuka kiosk (`/`), memilih nama, mengetik passcode.
4. Sistem memvalidasi: jika benar & belum kedaluwarsa → status `hadir`; jika check-in melewati toleransi 15 menit → tetap `hadir` dengan penanda `Terlambat`; jika salah/kedaluwarsa → dicatat ke `passcode_attempts` sebagai *flagged* dan siswa diminta minta kode baru.
5. Guru bisa **Generate Kode Baru** kapan pun (passcode lama otomatis invalid), **Jeda Sesi**, atau **Tutup Sesi** (sisa siswa yang belum check-in otomatis berstatus `alpa`).
6. Admin memonitor semua kelas secara live di Overview, mengaudit passcode di Passcode Logs, dan mengelola data master (siswa/guru/departemen) di halaman terkait.

### Halaman & komponen interaktif
| Halaman | Komponen |
|---|---|
| Overview (`/dashboard`) | 3 stat card, grid live-class card (progress bar), filter tanggal, form export |
| Sesi Kelas (`/sessions/class/{id}`) | 4-digit passcode display, timer countdown (AJAX polling), tombol jeda/tutup/regenerate, tabel log + paginasi |
| Check-In (`/`) | Autocomplete nama/NIS (AJAX), 4 kotak input passcode, toast sukses/error |
| Data Master (`/data-master`) | Tab (All/Students/Teachers/Admin TU), search, tabel CRUD, modal tambah entri |
| Department Management (`/departments`) | Card ledger per departemen, tabel alokasi kelas, modal tambah kelas |
| Passcode Logs (`/passcode-logs`) | 3 stat card, filter (kelas/status/search), tabel audit |
| Settings (`/settings`) | Identitas sekolah, durasi kode presensi, toleransi keterlambatan, rekap email harian |
| Analytics (`/analytics`) | Filter rombel/periode, ringkasan, tren mingguan, rekap siswa, modal riwayat, export Excel/PDF |

---

## 2. Skema Database (ERD ringkas)

```
users ─┬─< school_classes (homeroom_teacher_id)
       ├─< departments (department_head_id)
       └─< class_sessions (teacher_id)

departments ─< school_classes ─< students ─┬─< attendances >─┐
                                            ├─< leave_requests │
                                            └─< passcode_attempts
                                                               │
class_sessions ─< attendances ────────────────────────────────┘
class_sessions ─< passcode_attempts

settings (single-row config table)
```

Semua migration ada di `database/migrations/`, urut sesuai dependency FK.
Detail lengkap kolom/tipe data/index ada di masing-masing file migration
(sudah termasuk `unique`, `constrained()->cascadeOnDelete()`, index komposit
pada kolom yang sering difilter, dan `softDeletes()` pada tabel master).

---

## 3. Struktur Proyek

```
app/
  Models/            User, Department, SchoolClass, Student, ClassSession,
                      Attendance, PasscodeAttempt, LeaveRequest, Setting
  Services/          AttendanceService (logika passcode & check-in),
                      AnalyticsService (agregasi dashboard)
  Http/
    Controllers/      Dashboard, ClassSession, CheckIn, Student, Teacher,
                       Department, PasscodeLog, Setting, Analytics, Api/*
    Requests/          Store/Update*Request per modul (validasi terpisah)
    Middleware/        EnsureUserHasRole (role:admin, role:teacher)
database/
  migrations/, seeders/, factories/
resources/
  views/
    layouts/app.blade.php     (sidebar+topbar, dipakai admin/guru)
    layouts/kiosk.blade.php   (layout polos untuk check-in publik)
    dashboard/, class-sessions/, check-in/, data-master/,
    departments/, passcode-logs/, settings/, analytics/
  css/app.css   (token warna & font Tailwind v4 — cream/hijau tua)
  js/app.js     (countdown timer + polling status sesi)
routes/web.php, routes/api.php
bootstrap/app.php  (registrasi middleware alias `role`)
```

---

## 4. Petunjuk Setup (dari nol)

> Asumsi: PHP 8.3+, Composer, Node 20+, MySQL sudah terpasang.

### A. Buat proyek Laravel 13 baru & pasang dependency
```bash
composer create-project laravel/laravel:^13.0 passhadir
cd passhadir

composer require laravel/breeze --dev
php artisan breeze:install blade
```

### B. Timpa file bawaan dengan file dari paket ini
Salin seluruh isi folder yang saya generate (`app/`, `database/`, `resources/`,
`routes/`, `bootstrap/app.php`, `.env.example`, `package.json`, `vite.config.js`)
ke atas project hasil `laravel new` di atas — timpa file yang sama namanya.

```bash
# contoh jika paket ini diekstrak ke ~/passhadir-source
cp -r ~/passhadir-source/app/*        app/
cp -r ~/passhadir-source/database/*   database/
cp -r ~/passhadir-source/resources/*  resources/
cp -r ~/passhadir-source/routes/*     routes/
cp    ~/passhadir-source/bootstrap/app.php  bootstrap/app.php
cp    ~/passhadir-source/vite.config.js     vite.config.js
cp    ~/passhadir-source/package.json       package.json
```

### C. Install dependency Tailwind v4
```bash
npm install
```

### D. Konfigurasi environment
```bash
cp .env.example .env
php artisan key:generate
```
Pastikan MySQL/MariaDB sudah berjalan (mis. Laragon/XAMPP). Sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env`, lalu buat database:
```bash
mysql -u root -p -e "CREATE DATABASE passhadir CHARACTER SET utf8mb4;"
```

### E. Migrasi & seeding data dummy
```bash
php artisan migrate --seed
```
Ini akan membuat:
- 1 akun admin: `admin@passhadir.test` / `password` (atau `ADM-991` / `password`)
- 5 akun guru (password sama: `password`), login memakai username:
  - `Atik.passhadir`
  - `Riskyputra.passhadir`
  - `Agusprasetyo.passhadir`
  - `Nanda.passhadir`
  - `Putra.passhadir`
- 4 departemen (RPL, TKR, TPM, TITL) dan 4 kelas
- 45 siswa RPL + 28-42 siswa acak untuk masing-masing kelas TKR/TPM/TITL
- 1 sesi kelas aktif di **XII RPL 1** dengan passcode `8492` dan contoh siswa terlambat (untuk demo langsung)
- 1 leave request pending

### F. Jalankan development server
```bash
php artisan serve        # http://localhost:8000  → kiosk check-in
npm run dev               # Vite dev server untuk hot-reload Tailwind/JS
```
Buka dua terminal terpisah untuk kedua perintah di atas.

### G. Login
- Portal admin/guru: `http://localhost:8000/login` → guru login dengan username (mis. `Riskyputra.passhadir`), admin dengan email/employee ID.
- Kiosk siswa: `http://localhost:8000/` (tidak perlu login).

---

## Catatan produksi
- Ganti `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION` ke `redis` untuk beban tinggi (banyak siswa polling bersamaan saat check-in).
- Tambahkan rate limiting (`throttle`) pada route `check-in.store` untuk mencegah brute-force passcode 4 digit.
- Untuk produksi nyata, pertimbangkan Laravel Echo + WebSocket (Pusher/Reverb) menggantikan polling AJAX pada timer sesi kelas, agar update Hadir/Sakit/Alpa real-time tanpa delay 5 detik.
- Spatie Permission dapat ditambahkan bila kelak dibutuhkan role granular lebih dari admin/teacher (mis. Wali Kelas vs Guru Mapel).
