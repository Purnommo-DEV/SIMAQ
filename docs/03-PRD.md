# Product Requirements Document (PRD)

## 1. Background

Banyak Halaqoh masih mengelola identitas, kehadiran, dan catatan belajar
secara manual. Hal ini membuat riwayat sulit ditelusuri saat seseorang
mengikuti lebih dari satu Halaqoh atau berganti Guru.

HAQU mendokumentasikan proses belajar Al-Qur'an secara digital dengan
User sebagai identitas tunggal.

## 2. Product Goal

- Mudah digunakan Guru melalui perangkat mobile.
- Menyimpan seluruh riwayat belajar User.
- Mendukung banyak Halaqoh.
- Menyediakan portal pribadi bagi User.
- Menjadi fondasi TPA dan program berikutnya.

Out of scope saat ini: Portal Orang Tua, native mobile app, Multi Cabang,
penilaian TPA, dan keuangan.

## 3. Target Users

### Super Administrator

Mengelola seluruh sistem.

### Administrator

Mengelola User dan data operasional sesuai permission.

### Guru

Mengelola pertemuan, kehadiran, dan catatan belajar untuk Users yang
menjadi anggota Halaqoh yang diampu.

### User

Mengakses Halaqoh, jadwal, profil, dan riwayat belajar miliknya.

## 4. Scope

### Dashboard

- Ringkasan sesuai role.
- Pertemuan dan akses cepat sesuai assignment.
- Dashboard pribadi User.

### User Management

- CRUD akun Super Administrator, Administrator, Guru, dan User.
- Role, status akun, dan profil kompatibilitas internal.
- Filter role/status dan server-side search.
- Tidak ada master Participant/Peserta.

### Halaqoh

- CRUD Halaqoh.
- Jadwal dan lokasi.
- Assignment Guru.

### Kelola Anggota Halaqoh

- Memilih Users dengan Role User.
- Multi-select assignment.
- Mendukung beberapa Halaqoh aktif.
- Mempertahankan riwayat keanggotaan.

### Pertemuan Dan Kehadiran

- Memuat Users yang di-assign ke Halaqoh.
- Status Hadir, Izin, Sakit, dan Alpha.
- Guided meeting workflow.

### Catatan Dan Riwayat Belajar

- Catatan perkembangan belajar per User.
- Riwayat permanen lintas Halaqoh.
- Guru hanya dapat mengubah catatan miliknya sendiri.

### Laporan

- Rekap kehadiran.
- Data anggota Halaqoh.
- Riwayat catatan belajar.

## 5. Functional Requirements

- FR-001: Login.
- FR-002: Dashboard sesuai role.
- FR-003: CRUD User dan Role akun.
- FR-004: CRUD Halaqoh.
- FR-005: Kelola seluruh orang melalui User Management.
- FR-006: Kelola assignment anggota Halaqoh.
- FR-007: Input kehadiran per pertemuan.
- FR-008: Input catatan belajar.
- FR-009: Lihat riwayat belajar permanen.
- FR-010: Laporan dasar.
- FR-011: Portal pribadi User.

## 6. Non-Functional Requirements

- Mobile first dan responsive.
- AJAX CRUD.
- Server-side DataTables dengan mobile card view.
- Fast loading.
- Policy authorization.
- Service-layer business logic.
- Soft delete sesuai lifecycle.
- Audit-ready.

## 7. Acceptance Criteria

- User menjadi satu-satunya master data orang.
- Tidak ada Participant/Peserta CRUD atau navigasi.
- Guru dapat mengisi kehadiran melalui perangkat mobile.
- Guru dapat membuat dan membaca catatan sesuai assignment.
- Guru tidak dapat mengubah catatan Guru lain.
- User dapat melihat Halaqoh, jadwal, dan riwayat miliknya.
- Riwayat tidak hilang saat membership berubah.
- Sistem siap dikembangkan tanpa menghidupkan master orang kedua.

## 8. Success Metrics

- Waktu input kehadiran kurang dari dua menit per Halaqoh.
- Riwayat belajar tersimpan 100%.
- Tidak ada histori yang hilang saat User berganti membership.
- Tampilan nyaman pada seluruh target viewport.
