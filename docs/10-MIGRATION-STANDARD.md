# 10-MIGRATION-STANDARD.md

# Migration Standard

## Purpose

Dokumen ini menjadi standar pembuatan migration Laravel untuk seluruh
modul SIMAQ agar konsisten, mudah dipelihara, dan siap dikembangkan.

------------------------------------------------------------------------

# General Rules

-   Laravel 12 Migration.
-   Satu file migration untuk satu tabel.
-   Gunakan nama tabel jamak (plural).
-   Gunakan snake_case.
-   Hindari perubahan langsung pada migration lama setelah production.

------------------------------------------------------------------------

# Naming Convention

Create: create_participants_table

Alter: add_phone_to_participants_table

Drop: drop_participants_table

------------------------------------------------------------------------

# Primary Key

Gunakan:

\$table-\>id();

Seluruh foreign key menggunakan:

\$table-\>foreignId('participant_id')-\>constrained();

------------------------------------------------------------------------

# Foreign Key Rules

Selalu gunakan foreign key.

Contoh:

participant_id

teacher_id

group_id

program_id

attendance_session_id

------------------------------------------------------------------------

# Timestamp Rules

Semua master data wajib memiliki:

\$table-\>timestamps();

Master data menggunakan:

\$table-\>softDeletes();

------------------------------------------------------------------------

# Nullable Rules

Gunakan nullable hanya apabila memang diperbolehkan oleh Business Rule.

Jangan menggunakan nullable tanpa alasan.

------------------------------------------------------------------------

# Enum Rules

Enum hanya digunakan untuk data yang benar-benar stabil.

Contoh:

status

gender

attendance_status

Selain itu gunakan tabel referensi bila memungkinkan.

------------------------------------------------------------------------

# Index Rules

Tambahkan index pada:

-   seluruh foreign key
-   kolom pencarian
-   kolom tanggal
-   status

------------------------------------------------------------------------

# Data Integrity

-   Tidak boleh menyimpan relasi tanpa foreign key.
-   Hindari duplicate column.
-   Hindari penyimpanan data yang dapat dihitung.

------------------------------------------------------------------------

# Rollback

Migration wajib dapat di-rollback tanpa error.

------------------------------------------------------------------------

# Example Structure

Schema::create('participants', function (Blueprint \$table) {
\$table-\>id(); \$table-\>string('full_name',150);
\$table-\>timestamps(); \$table-\>softDeletes(); });

------------------------------------------------------------------------

# AI Checklist

Sebelum membuat migration AI wajib memastikan:

✓ Mengikuti Data Dictionary.

✓ Mengikuti ERD.

✓ Mengikuti Database Design.

✓ Menambahkan foreign key.

✓ Menambahkan index.

✓ Menggunakan soft delete sesuai standar.

✓ Migration dapat rollback.

✓ Tidak membuat tabel yang mengunci sistem hanya untuk Halaqoh.
