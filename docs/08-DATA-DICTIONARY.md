# 08-DATA-DICTIONARY.md

# Data Dictionary

## Purpose

Dokumen ini mendefinisikan setiap entitas, kolom, relasi, dan aturan
penggunaan database SIMAQ.

------------------------------------------------------------------------

# Table: participants

## Purpose

Menyimpan profil operasional peserta yang ditautkan dari User Management
untuk kebutuhan foreign key membership, absensi, jurnal, timeline, dan
laporan. Tabel ini tidak memiliki CRUD master terpisah.

  Column       Type          Required   Description
  ------------ ------------- ---------- ----------------------
  id           bigint        Yes        Primary Key
  full_name    string(150)   Yes        Nama lengkap peserta
  gender       enum          Yes        L / P
  phone        string(20)    No         Nomor HP
  address      text          No         Alamat
  joined_at    date          Yes        Tanggal bergabung
  status       enum          Yes        Active / Inactive
  created_at   timestamp     Yes        Audit
  updated_at   timestamp     Yes        Audit
  deleted_at   timestamp     No         Soft Delete

Business Rule: - Satu User Role Peserta hanya boleh memiliki satu profil
operasional aktif. - Perubahan identitas dilakukan melalui User
Management.

------------------------------------------------------------------------

# Table: teachers

## Purpose

Master data guru.

Kolom utama: - id - full_name - phone - email - status - timestamps -
softDeletes

------------------------------------------------------------------------

# Table: programs

## Purpose

Master jenis program.

Contoh: - Halaqoh - TPA - Tahfidz

Kolom: - id - code - name - description - status

------------------------------------------------------------------------

# Table: groups

## Purpose

Kelompok belajar.

Contoh: - Halaqoh Ikhwan A - Halaqoh Akhwat B - Iqra 1 - Tahfidz A

Kolom utama: - program_id - teacher_id - name - location - day -
start_time - end_time - status

------------------------------------------------------------------------

# Table: group_members

## Purpose

Relasi many-to-many antara peserta dan kelompok.

  Column           Description
  ---------------- ---------------------------
  participant_id   Peserta
  group_id         Kelompok
  joined_at        Tanggal bergabung
  left_at          Tanggal keluar (nullable)
  status           Active / Inactive

Business Rule: - Peserta dapat memiliki lebih dari satu membership
aktif.

------------------------------------------------------------------------

# Table: attendance_sessions

Header absensi.

Kolom: - group_id - teacher_id - meeting_date - topic - notes

------------------------------------------------------------------------

# Table: attendance_details

Detail kehadiran.

Kolom: - attendance_session_id - participant_id - status - remark

Status: - Present - Permission - Sick - Absent

------------------------------------------------------------------------

# Table: participant_journals

Jurnal pembinaan peserta.

Kolom: - participant_id - group_id - teacher_id - journal_date - topic -
note - next_target

Business Rule: - Tidak boleh diubah oleh guru lain. - Tetap tampil pada
timeline peserta.

------------------------------------------------------------------------

# Common Enum

## Status

Active Inactive

## Attendance Status

Present Permission Sick Absent

------------------------------------------------------------------------

# Foreign Key Convention

-   participant_id
-   teacher_id
-   program_id
-   group_id
-   attendance_session_id

------------------------------------------------------------------------

# Index Recommendation

Berikan index pada:

-   participant_id
-   group_id
-   teacher_id
-   journal_date
-   meeting_date

------------------------------------------------------------------------

# AI Notes

Saat membuat migration:

-   Ikuti dokumen Database Design.
-   Ikuti Data Dictionary.
-   Jangan menambah kolom tanpa alasan bisnis yang jelas.
-   Seluruh perubahan harus kompatibel dengan roadmap SIMAQ.
