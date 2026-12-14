# PassHadir — ERD, UML, User Flow, dan Workflow

Dokumen ini mengikuti struktur database dan fitur yang tersedia pada aplikasi saat ini.

## 1. ERD Database

```mermaid
erDiagram
    USERS ||--o{ DEPARTMENTS : "menjadi kepala"
    USERS ||--o{ SCHOOL_CLASSES : "menjadi wali kelas"
    USERS ||--o{ CLASS_SESSIONS : "membuka"
    USERS ||--o{ LEAVE_REQUESTS : "meninjau"

    DEPARTMENTS ||--o{ SCHOOL_CLASSES : memiliki
    SCHOOL_CLASSES ||--o{ STUDENTS : memiliki
    SCHOOL_CLASSES ||--o{ CLASS_SESSIONS : menjalankan

    CLASS_SESSIONS ||--o{ ATTENDANCES : mencatat
    STUDENTS ||--o{ ATTENDANCES : memiliki

    CLASS_SESSIONS ||--o{ PASSCODE_ATTEMPTS : menerima
    STUDENTS ||--o{ PASSCODE_ATTEMPTS : melakukan

    STUDENTS ||--o{ LEAVE_REQUESTS : mengajukan

    USERS {
        bigint id PK
        string employee_id UK
        string name
        string email UK
        string password
        enum role "admin, teacher"
        enum status "active, inactive"
        timestamp email_verified_at
    }

    DEPARTMENTS {
        bigint id PK
        string code UK
        string name
        bigint department_head_id FK
        timestamp deleted_at
    }

    SCHOOL_CLASSES {
        bigint id PK
        string class_code UK
        bigint department_id FK
        tinyint grade_level
        bigint homeroom_teacher_id FK
        timestamp deleted_at
    }

    STUDENTS {
        bigint id PK
        string nis UK
        string name
        bigint school_class_id FK
        enum status "active, inactive"
        timestamp deleted_at
    }

    CLASS_SESSIONS {
        bigint id PK
        uuid uuid UK
        bigint school_class_id FK
        bigint teacher_id FK
        char passcode
        enum status "active, paused, closed, expired"
        smallint passcode_duration_seconds
        timestamp opened_at
        timestamp passcode_expires_at
        timestamp closed_at
    }

    ATTENDANCES {
        bigint id PK
        bigint class_session_id FK
        bigint student_id FK
        enum status "hadir, sakit, izin, alpa"
        boolean is_late
        timestamp checked_in_at
        string note
        UK "class_session_id + student_id"
    }

    PASSCODE_ATTEMPTS {
        bigint id PK
        bigint class_session_id FK
        bigint student_id FK
        char entered_passcode
        boolean is_valid
        string flag_reason
        string ip_address
        timestamp attempted_at
    }

    LEAVE_REQUESTS {
        bigint id PK
        bigint student_id FK
        date leave_date
        enum type "sakit, izin"
        text reason
        string attachment_path
        enum status "pending, approved, rejected"
        bigint reviewed_by FK
        timestamp reviewed_at
    }

    SETTINGS {
        bigint id PK
        string school_name
        time school_start_time
        smallint late_cutoff_minutes
        boolean late_tolerance_enabled
        boolean daily_recap_enabled
        smallint passcode_expiration_seconds
    }
```

Catatan: tabel `sessions`, `cache`, `jobs`, dan `personal_access_tokens` adalah tabel infrastruktur Laravel, sehingga tidak dimasukkan ke ERD bisnis utama.

## 2. UML Class Diagram

```mermaid
classDiagram
    class User {
        +id
        +employee_id
        +name
        +email
        +role
        +isAdmin()
        +isTeacher()
    }

    class Department {
        +id
        +code
        +name
        +department_head_id
    }

    class SchoolClass {
        +id
        +class_code
        +grade_level
        +department_id
        +homeroom_teacher_id
        +activeSession()
    }

    class Student {
        +id
        +nis
        +name
        +school_class_id
        +status
        +attendanceRate()
    }

    class ClassSession {
        +id
        +uuid
        +passcode
        +status
        +opened_at
        +passcode_expires_at
        +isPasscodeExpired()
        +remainingSeconds()
        +countByStatus(status)
    }

    class Attendance {
        +id
        +status
        +checked_in_at
        +note
    }

    class PasscodeAttempt {
        +id
        +entered_passcode
        +is_valid
        +flag_reason
        +ip_address
        +attempted_at
    }

    class LeaveRequest {
        +id
        +leave_date
        +type
        +reason
        +status
        +reviewed_at
    }

    class AttendanceService {
        +openSession(class, teacherId)
        +regeneratePasscode(session)
        +pauseSession(session)
        +closeSession(session)
        +checkIn(session, student, passcode, ip)
    }

    User "1" --> "0..*" ClassSession : membuka
    User "1" --> "0..*" SchoolClass : wali kelas
    User "1" --> "0..*" LeaveRequest : meninjau
    Department "1" --> "0..*" SchoolClass : memiliki
    SchoolClass "1" --> "0..*" Student : memiliki
    SchoolClass "1" --> "0..*" ClassSession : menjalankan
    ClassSession "1" --> "0..*" Attendance : mencatat
    Student "1" --> "0..*" Attendance : memiliki
    ClassSession "1" --> "0..*" PasscodeAttempt : menerima
    Student "1" --> "0..*" PasscodeAttempt : melakukan
    Student "1" --> "0..*" LeaveRequest : mengajukan
    AttendanceService ..> ClassSession : mengelola
    AttendanceService ..> Attendance : menyimpan
    AttendanceService ..> PasscodeAttempt : mengaudit
```

## 3. UML Use Case Diagram

```mermaid
flowchart LR
    Admin([Admin / TU])
    Teacher([Guru])
    Student([Siswa])

    subgraph Portal[Portal PassHadir]
        UC1((Login))
        UC2((Kelola data siswa & guru))
        UC3((Atur konfigurasi sekolah))
        UC4((Buka sesi kelas))
        UC5((Generate / rotasi passcode))
        UC6((Jeda / tutup sesi))
        UC7((Pantau kehadiran live))
        UC8((Check-in dengan passcode))
        UC9((Lihat log passcode))
        UC10((Catat izin / sakit))
        UC11((Setujui / tolak izin))
        UC12((Export laporan))
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC7
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12

    Teacher --> UC1
    Teacher --> UC4
    Teacher --> UC5
    Teacher --> UC6
    Teacher --> UC7
    Teacher --> UC12

    Student --> UC8
    UC8 -. "mencatat percobaan" .-> UC9
    UC11 -. "memperbarui status" .-> UC7
```

## 4. User Flow Utama

### 4.1 Flow Guru membuka sesi presensi

```mermaid
flowchart TD
    A([Guru login]) --> B[Buka Dashboard]
    B --> C[Pilih kelas]
    C --> D{Ada sesi aktif?}
    D -- Ya --> E[Tampilkan sesi aktif]
    D -- Tidak --> F[Buat sesi baru]
    F --> G[Generate passcode 4 digit]
    G --> H[Seed seluruh siswa aktif sebagai alpa]
    H --> I[Tampilkan passcode dan timer]
    E --> I
    I --> J{Aksi guru}
    J --> K[Generate kode baru]
    K --> I
    J --> L[Jeda sesi]
    L --> M[Siswa tidak dapat check-in]
    J --> N[Tutup sesi]
    N --> O[Presensi sesi selesai]
```

### 4.2 Flow siswa melakukan check-in

```mermaid
flowchart TD
    A([Siswa membuka kiosk]) --> B[Cari nama atau NIS]
    B --> C[Pilih identitas siswa]
    C --> D[Masukkan passcode 4 digit]
    D --> E[Cari sesi aktif untuk kelas siswa]
    E --> F{Sesi ditemukan?}
    F -- Tidak --> G[Tampilkan pesan sesi belum dibuka]
    F -- Ya --> H{Sesi masih aktif?}
    H -- Tidak --> I[Catat attempt: session_not_active]
    H -- Ya --> J{Passcode belum kedaluwarsa?}
    J -- Tidak --> K[Catat attempt: expired]
    J -- Ya --> L{Kode benar?}
    L -- Tidak --> M[Catat attempt: wrong_code]
    L -- Ya --> N[Catat attempt valid]
    N --> O[Ubah attendance menjadi hadir]
    O --> P[Tampilkan pesan berhasil]
    G --> Q([Selesai])
    I --> Q
    K --> Q
    M --> Q
    P --> Q
```

### 4.3 Flow izin atau sakit

```mermaid
flowchart TD
    A([Admin membuka Izin & Sakit]) --> B[Isi siswa, tanggal, jenis, keterangan]
    B --> C[Simpan pengajuan]
    C --> D[Status pending]
    D --> E{Admin meninjau}
    E -- Tolak --> F[Status rejected]
    E -- Setujui --> G[Status approved]
    G --> H[Cari attendance siswa pada tanggal tersebut]
    H --> I[Ubah status menjadi izin atau sakit]
    I --> J[Dashboard dan sesi menampilkan status terbaru]
```

## 5. Workflow Sistem Check-in

```mermaid
sequenceDiagram
    actor Siswa
    participant Kiosk as Kiosk Web
    participant Controller as CheckInController
    participant Service as AttendanceService
    participant DB as Database

    Siswa->>Kiosk: Pilih siswa dan masukkan passcode
    Kiosk->>Controller: POST /check-in
    Controller->>DB: Ambil siswa aktif
    Controller->>DB: Cari class session aktif
    Controller->>Service: checkIn(session, student, passcode, IP)
    Service->>Service: Validasi status sesi
    Service->>Service: Validasi masa berlaku kode
    Service->>DB: Simpan passcode_attempt
    alt Passcode salah atau kedaluwarsa
        Service-->>Controller: ValidationException
        Controller-->>Kiosk: Pesan error
    else Passcode benar
        Service->>DB: Update attendance menjadi hadir
        Service-->>Controller: Attendance berhasil
        Controller-->>Kiosk: Redirect dengan pesan sukses
    end
```

## 6. Workflow Review Izin/Sakit

```mermaid
sequenceDiagram
    actor Admin
    participant Portal as Portal Admin
    participant Controller as LeaveRequestController
    participant DB as Database

    Admin->>Portal: Isi pengajuan izin/sakit
    Portal->>Controller: POST /leave-requests
    Controller->>DB: Simpan LeaveRequest status pending
    DB-->>Portal: Pengajuan tersimpan
    Admin->>Portal: Klik Setujui
    Portal->>Controller: PATCH /leave-requests/{id}/approve
    Controller->>DB: Update status approved dan reviewer
    Controller->>DB: Cari attendance pada leave_date
    Controller->>DB: Update attendance menjadi izin/sakit
    DB-->>Portal: Status berhasil diperbarui
```

## 7. Status State Machine Sesi Kelas

```mermaid
stateDiagram-v2
    [*] --> active : buka sesi
    active --> active : generate kode baru
    active --> paused : jeda sesi
    paused --> active : aktifkan kembali / generate kode
    active --> closed : tutup sesi
    paused --> closed : tutup sesi
    active --> expired : kode kedaluwarsa
    expired --> active : generate kode baru
    closed --> [*]
```

## 8. Ringkasan Akses Role

| Fitur | Admin/TU | Guru | Siswa |
|---|---:|---:|---:|
| Login portal | Ya | Ya | Tidak |
| Dashboard | Ya | Ya | Tidak |
| Data siswa/guru | Ya | Tidak | Tidak |
| Buka dan kelola sesi kelas | Ya | Ya | Tidak |
| Check-in | Tidak | Tidak | Ya |
| Log passcode | Ya | Tidak | Tidak |
| Izin/sakit | Ya | Tidak | Tidak |
| Pengaturan sistem | Ya | Tidak | Tidak |
| Export laporan sesi | Ya | Ya | Tidak |
