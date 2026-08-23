# Database Design

## Purpose

Dokumen ini menjadi acuan desain database HAQU agar modular, konsisten,
dan dapat berkembang tanpa menghilangkan data historis.

## Design Principles

- `users` adalah master identitas.
- Keanggotaan Halaqoh tidak disimpan langsung pada `users`.
- Tabel legacy dipertahankan untuk kompatibilitas foreign key dan
  histori, bukan sebagai arsitektur master kedua.
- Relasi menggunakan foreign key.
- Hindari duplikasi data.
- Gunakan soft delete sesuai lifecycle data.
- Siap mendukung program berikutnya.

## Core Entities

### users

Akun login sekaligus satu-satunya master identitas seluruh role.

### roles

Role dan hak akses User. Kode legacy `participant` dipresentasikan
sebagai Role User.

### teachers

Tabel kompatibilitas Guru untuk foreign key lama. Identitas Guru aktif
bersumber dari User dengan Role Guru.

### participants

Tabel kompatibilitas profil anggota. Aplikasi memetakannya melalui
`MemberProfile` untuk kebutuhan `participant_id` pada membership,
kehadiran, catatan belajar, dan laporan. Tabel ini tidak memiliki CRUD
master.

### participant_teacher_user

Tabel relasi kompatibilitas yang dipetakan melalui `MemberAccountLink`
dan `MemberTeacherAssignment`.

### programs

Jenis program seperti Halaqoh, TPA, atau Tahfidz.

### groups

Kelompok belajar di dalam program.

`audience_gender` menyimpan kategori Ikhwan atau Akhwat untuk
penyaringan pendaftaran publik. Data lama boleh bernilai null dan
menggunakan fallback nama sampai administrator melengkapinya.

### group_members

Assignment User sebagai anggota Group. Kolom `participant_id` menunjuk
profil kompatibilitas milik User.

### schedules

Jadwal Group. Satu row `schedule_type=recurring` adalah master mingguan
tanpa tanggal kalender dan menyimpan `meeting_days` serta
`meeting_time`. Guru menghasilkan row `schedule_type=occurrence` dengan
`schedule_date` ketika memulai pertemuan. `source_schedule_id`
menghubungkan occurrence ke master.

Row jadwal legacy diperlakukan sebagai occurrence agar attendance,
laporan, dan histori tetap terbaca.

### public_registrations

Intake pendaftaran publik dan audit keputusan administrator. Row
berstatus `pending` tidak membuat akun. Approval membuat atau
mengaktifkan User Role User, menyinkronkan profil kompatibilitas, dan
membuat membership dalam satu transaksi. Row intake tidak dihapus
setelah diproses.

### attendance_sessions

Header kehadiran per pertemuan.

### attendance_details

Status kehadiran tiap assigned User, disimpan melalui compatibility FK
`participant_id`.

### participant_journals

Catatan belajar permanen. Aplikasi memetakannya melalui
`LearningJournal`.

## Conceptual Relationship

```text
User (Role User)
  -> MemberProfile compatibility adapter
  -> GroupMember
  -> Group
      -> Schedule
      -> AttendanceSession
          -> AttendanceDetail
      -> LearningJournal

User (Role Guru)
  -> assigned Group
  -> owned LearningJournal
```

## Database Rules

- DR-001: `users` tidak memiliki `group_id`.
- DR-002: Keanggotaan menggunakan `group_members`.
- DR-003: Satu User dapat aktif pada lebih dari satu Group.
- DR-004: Learning journal selalu terkait dengan `participant_id`,
  `group_id`, `teacher_id`, dan tanggal.
- DR-005: Attendance detail selalu terkait dengan
  `attendance_session_id` dan `participant_id`.
- DR-006: Nama tabel dan FK legacy tidak boleh diubah tanpa migration
  plan yang membuktikan seluruh histori tetap utuh.
- DR-007: Satu Halaqoh dapat memiliki lebih dari satu master jadwal
  mingguan aktif. Setiap master recurring menyimpan konfigurasi hari dan
  waktu sendiri.
- DR-008: Pendaftaran publik selalu melewati status intake sebelum
  User dan membership diaktifkan.

## Naming And Index Convention

Tabel dan kolom menggunakan plural `snake_case`.

Compatibility foreign keys:

- `participant_id`
- `group_id`
- `teacher_id`
- `program_id`
- `attendance_session_id`
- `source_schedule_id`

Index wajib tersedia pada foreign key dan kolom tanggal/filter yang
sering digunakan.

## Soft Delete Strategy

Soft delete dapat digunakan pada `users`, `teachers`, `participants`,
dan `groups`. Data kehadiran dan catatan belajar tidak boleh dihapus
sebagai efek deaktivasi akun atau membership.

## Migration Rules

- Satu migration untuk satu perubahan terarah.
- Selalu gunakan foreign key.
- Gunakan cascade/restrict sesuai lifecycle data.
- Jangan hardcode ID.
- Jangan mengubah tabel kompatibilitas hanya untuk mengganti istilah
  presentasi.
