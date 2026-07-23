# Data Dictionary

## Purpose

Dokumen ini mendefinisikan entitas, relasi, dan aturan penggunaan
database HAQU. Istilah `participant` di bawah hanya nama penyimpanan
legacy, bukan entitas bisnis aktif.

## Table: users

Satu-satunya master identitas dan autentikasi untuk Super
Administrator, Administrator, Guru, dan User.

Kolom utama: `id`, `role_id`, `name`, `username`, `email`, `password`,
`status`, timestamps, dan soft delete.

## Table: participants

Profil kompatibilitas internal milik User Role User. Dipetakan melalui
model `MemberProfile`.

| Column | Type | Required | Description |
| --- | --- | --- | --- |
| id | bigint | Yes | Primary key kompatibilitas |
| full_name | string(150) | Yes | Salinan nama User untuk relasi lama |
| gender | enum | Yes | L / P |
| phone | string(20) | No | Nomor telepon |
| address | text | No | Alamat |
| joined_at | date | Yes | Tanggal profil dibuat |
| status | enum | Yes | Active / Inactive |
| created_at | timestamp | Yes | Audit |
| updated_at | timestamp | Yes | Audit |
| deleted_at | timestamp | No | Soft delete |

Business rules:

- Profil bukan master data dan tidak memiliki CRUD sendiri.
- Identitas diubah melalui User Management.
- Satu profil aktif hanya dapat ditautkan ke satu akun User aktif.

## Table: participant_teacher_user

Relasi kompatibilitas User ke `MemberProfile`.

Dipetakan oleh:

- `MemberAccountLink` untuk kepemilikan akun User.
- `MemberTeacherAssignment` untuk assignment Guru.

Kolom legacy tidak boleh ditafsirkan sebagai alasan menghidupkan kembali
Participant/Peserta sebagai domain entity.

## Table: teachers

Profil kompatibilitas Guru untuk foreign key lama. Identitas Guru aktif
bersumber dari User Role Guru.

## Table: programs

Master jenis program. Contoh: Halaqoh, TPA, dan Tahfidz.

## Table: groups

Kelompok belajar.

Kolom utama: `program_id`, compatibility `teacher_id`,
`teacher_user_id`, `name`, `location`, `day`, `start_time`, `end_time`,
dan `status`.

## Table: group_members

Assignment User sebagai anggota Group.

| Column | Description |
| --- | --- |
| participant_id | FK profil kompatibilitas User |
| group_id | Group/Halaqoh |
| joined_at | Tanggal bergabung |
| left_at | Tanggal keluar, nullable |
| status | Active / Inactive |

Satu User dapat memiliki lebih dari satu membership aktif.

## Table: attendance_sessions

Header kehadiran dengan `group_id`, compatibility `teacher_id`,
`teacher_user_id`, `meeting_date`, `topic`, dan `notes`.

## Table: attendance_details

Detail kehadiran assigned User.

Kolom: `attendance_session_id`, compatibility `participant_id`,
`status`, dan `remark`.

## Table: participant_journals

Penyimpanan legacy catatan belajar permanen yang dipetakan oleh
`LearningJournal`.

Kolom: compatibility `participant_id`, `group_id`, compatibility
`teacher_id`, `teacher_user_id`, `journal_date`, `topic`, `note`, dan
field lama lain yang tetap disimpan untuk kompatibilitas.

Business rules:

- Guru lain tidak boleh mengubah catatan.
- Catatan tetap tampil pada riwayat belajar User.
- Deaktivasi akun atau membership tidak menghapus catatan.

## Common Enum

- User status: Active / Inactive.
- Attendance status: Present / Permission / Sick / Absent.

## Index Recommendation

Berikan index pada foreign key, `journal_date`, `meeting_date`,
`schedule_date`, serta kolom pencarian/filter yang digunakan service.
