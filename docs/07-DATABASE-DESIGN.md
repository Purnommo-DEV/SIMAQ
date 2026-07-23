# 07-DATABASE-DESIGN.md

# Database Design

## Purpose

Dokumen ini menjadi acuan desain database SIMAQ agar modular, konsisten,
dan siap dikembangkan tanpa refactor besar.

------------------------------------------------------------------------

# Design Principles

-   Database tidak boleh dikunci hanya untuk Halaqoh.
-   User adalah master identitas.
-   Participant adalah profil operasional kompatibilitas.
-   Relasi menggunakan foreign key.
-   Hindari duplikasi data.
-   Soft Delete untuk master data.
-   Siap mendukung TPA, Tahfidz, dan program lainnya.

------------------------------------------------------------------------

# Core Entities

## users

Akun login sekaligus master identitas seluruh role.

## roles

Hak akses pengguna.

## teachers

Data guru/pengajar.

## participants

Profil operasional peserta untuk kompatibilitas membership, absensi,
jurnal, timeline, dan laporan. Data ini disinkronkan melalui User
Management dan tidak memiliki CRUD master terpisah.

## programs

Jenis program (Halaqoh, TPA, Tahfidz, dst).

## groups

Kelompok belajar di dalam suatu program.

## group_members

Relasi many-to-many antara peserta dan kelompok.

## schedules

Jadwal kelompok.

## attendance_sessions

Header absensi setiap pertemuan.

## attendance_details

Detail status kehadiran setiap peserta.

## participant_journals

Jurnal pembinaan peserta.

------------------------------------------------------------------------

# Conceptual Relationship

Program └── Groups ├── Schedule ├── Teacher └── Group Members │ ▼
Participants │ ├── Attendance └── Journals

------------------------------------------------------------------------

# Database Rules

DR-001 Peserta tidak memiliki kolom group_id.

DR-002 Keanggotaan menggunakan tabel group_members.

DR-003 Peserta dapat aktif di lebih dari satu group.

DR-004 Jurnal selalu terkait: - Peserta - Group - Guru - Tanggal

DR-005 Absensi selalu terkait: - Session - Peserta - Group

------------------------------------------------------------------------

# Naming Convention

Tabel: - snake_case - plural

Kolom: - snake_case

Foreign Key: - participant_id - group_id - teacher_id - program_id

Timestamp: - created_at - updated_at - deleted_at

------------------------------------------------------------------------

# Index Strategy

Berikan index pada:

-   participant_id
-   group_id
-   teacher_id
-   program_id
-   schedule_date
-   attendance_date

------------------------------------------------------------------------

# Soft Delete Strategy

Gunakan SoftDeletes pada:

-   users
-   teachers
-   participants
-   groups

Tidak digunakan pada:

-   attendance_details
-   participant_journals (kecuali ada kebutuhan bisnis di masa depan)

------------------------------------------------------------------------

# Future Compatibility

Desain ini harus dapat mendukung:

-   TPA
-   Tahfidz
-   Madrasah Diniyah
-   Majelis Taklim
-   Multi Cabang

tanpa mengubah struktur inti.

------------------------------------------------------------------------

# Migration Rules

-   Satu migration untuk satu tabel.
-   Selalu gunakan foreign key.
-   Gunakan cascading sesuai kebutuhan.
-   Jangan hardcode ID.

------------------------------------------------------------------------

# AI Instruction

AI wajib mengikuti desain database ini. Jika membutuhkan tabel baru,
pastikan: 1. Tidak merusak relasi inti. 2. Tetap mengikuti naming
convention. 3. Tetap kompatibel dengan roadmap SIMAQ.
