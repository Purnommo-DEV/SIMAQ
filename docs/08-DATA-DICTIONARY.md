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
`teacher_user_id`, `name`, `audience_gender`, `location`, `day`,
`start_time`, `end_time`, dan `status`.

`audience_gender` menggunakan `L` untuk Ikhwan dan `P` untuk Akhwat.
Nilai null hanya dipertahankan untuk data legacy yang belum dilengkapi.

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

## Table: schedules

| Column | Description |
| --- | --- |
| group_id | Halaqoh |
| schedule_type | `recurring` untuk master mingguan atau `occurrence` untuk tanggal pertemuan |
| source_schedule_id | Master sumber untuk occurrence, nullable |
| schedule_date | Tanggal occurrence; null pada master recurring |
| meeting_days | JSON daftar hari mingguan pada master |
| meeting_time | Waktu pertemuan yang ditampilkan, nullable pada occurrence |
| start_time | Jam teknis kompatibilitas |
| end_time | Jam teknis kompatibilitas |
| location | Lokasi pertemuan |
| topic | Materi pertemuan, terutama pada occurrence |
| notes | Catatan jadwal |
| status | Active / Inactive |

Satu Halaqoh dapat memiliki lebih dari satu master recurring. Guru membuat
occurrence untuk tanggal berjalan saat memulai pertemuan; operasi itu
idempotent untuk setiap pasangan master dan tanggal.

## Table: public_registrations

Intake publik yang menyimpan identitas calon User dan audit keputusan.

| Column | Description |
| --- | --- |
| full_name | Nama calon User |
| username | Username unik lintas User dan intake |
| gender | L / P |
| phone | Nomor kontak |
| address | Alamat opsional |
| birth_date | Tanggal lahir opsional |
| group_id | Halaqoh pilihan |
| notes | Catatan pendaftar |
| status | pending / approved / rejected |
| reviewed_by | User administrator yang memproses |
| reviewed_at | Waktu keputusan |
| user_id | User hasil approval, nullable |
| decision_notes | Catatan keputusan |

Row intake tidak dihapus. User dan membership hanya dibuat atau
diaktifkan ketika administrator menyetujui pendaftaran.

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
`schedule_date`, `source_schedule_id`, status, username, serta kolom
pencarian/filter yang digunakan service.
