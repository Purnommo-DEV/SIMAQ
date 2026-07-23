# 09-ERD.md

# Entity Relationship Design (ERD)

## Purpose

Dokumen ini menjelaskan hubungan antar entitas pada HAQU dan menjadi
acuan pembuatan migration, model Eloquent, serta relasi antar modul.

------------------------------------------------------------------------

# Entity Overview

Programs │ 1 ▼ Groups │ 1 ├──────────────┐ ▼ ▼ Schedules Teachers │ ▼
Group Members │ ▼ Participants │ ├──────────────┐ ▼ ▼ Attendance
Participant Journals

------------------------------------------------------------------------

# Relationship Detail

## Users ↔ Participant Profiles

Cardinality: 1 : 1 aktif untuk User Role Peserta.

Diimplementasikan melalui relasi aktif pada tabel existing
`participant_teacher_user`. User menjadi master identitas, sedangkan
Participant Profile tetap menjadi target foreign key operasional.

------------------------------------------------------------------------

## Programs → Groups

Cardinality: 1 : N

Satu Program memiliki banyak Group.

Contoh: Program Halaqoh - Halaqoh Ikhwan A - Halaqoh Akhwat B

------------------------------------------------------------------------

## Teachers → Groups

Cardinality: 1 : N

Satu guru dapat mengampu beberapa Group.

Setiap Group memiliki satu guru utama (V1).

------------------------------------------------------------------------

## Groups ↔ Participants

Cardinality: N : N

Diimplementasikan melalui tabel:

group_members

Keuntungan: - Peserta dapat mengikuti lebih dari satu halaqoh. - Siap
digunakan untuk TPA dan Tahfidz.

------------------------------------------------------------------------

## Groups → Attendance Sessions

Cardinality: 1 : N

Satu Group memiliki banyak pertemuan.

------------------------------------------------------------------------

## Attendance Sessions → Attendance Details

Cardinality: 1 : N

Satu pertemuan memiliki banyak data kehadiran peserta.

------------------------------------------------------------------------

## Participants → Participant Journals

Cardinality: 1 : N

Satu peserta memiliki banyak jurnal pembinaan.

------------------------------------------------------------------------

## Teachers → Participant Journals

Cardinality: 1 : N

Guru hanya dapat mengubah jurnal miliknya sendiri.

------------------------------------------------------------------------

## Groups → Participant Journals

Cardinality: 1 : N

Jurnal selalu berasal dari sebuah Group.

------------------------------------------------------------------------

# Relationship Rules

ER-001

Peserta tidak memiliki group_id.

ER-002

Keanggotaan menggunakan group_members.

ER-003

Jurnal selalu memiliki: - participant_id - teacher_id - group_id

ER-004

Absensi selalu memiliki: - attendance_session_id - participant_id

ER-005

Timeline peserta mengambil data dari seluruh participant_journals.

ER-006

Assignment baru memilih User Role Peserta dan menyelesaikan
`participant_id` melalui profile link aktif.

------------------------------------------------------------------------

# Cascade Strategy

Programs ↓ Groups

ON DELETE RESTRICT

Groups ↓ Group Members

ON DELETE RESTRICT

Participants

Tidak boleh terhapus apabila masih memiliki histori.

------------------------------------------------------------------------

# Future Extension

Relasi ini tetap digunakan ketika modul:

-   TPA
-   Tahfidz
-   Madrasah Diniyah
-   Multi Cabang

ditambahkan.

Tidak diperlukan perubahan pada relasi inti.

------------------------------------------------------------------------

# AI Notes

Saat membuat migration dan model:

-   Gunakan relationship sesuai dokumen ini.
-   Hindari relasi langsung participant -\> group.
-   Selalu gunakan group_members sebagai penghubung.
-   Seluruh relasi harus menggunakan Eloquent Relationship yang sesuai.
