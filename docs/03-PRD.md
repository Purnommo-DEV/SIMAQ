# 03-PRD.md

# Product Requirements Document (PRD)

## 1. Background

Banyak halaqoh masih mengelola data peserta, absensi, dan catatan
pembinaan secara manual menggunakan buku atau spreadsheet. Hal ini
menyebabkan histori pembinaan sulit ditelusuri ketika peserta mengikuti
lebih dari satu halaqoh atau berganti pengajar.

SIMAQ hadir sebagai platform untuk mendokumentasikan proses pembinaan
secara digital.

------------------------------------------------------------------------

# 2. Product Goal

## Goal

Menyediakan sistem yang:

-   Mudah digunakan oleh guru melalui perangkat mobile.
-   Menyimpan seluruh riwayat pembinaan peserta.
-   Mendukung banyak halaqoh.
-   Menjadi fondasi pengembangan TPA dan program lainnya.

## Non Goal (V1)

-   Portal Orang Tua
-   Portal Peserta
-   Mobile App Native
-   Multi Cabang
-   Penilaian TPA
-   Keuangan

------------------------------------------------------------------------

# 3. Target Users

## Super Admin

Mengelola seluruh sistem.

## Admin

Mengelola data operasional.

## Guru

Mengelola peserta, absensi, dan jurnal pembinaan.

## Peserta

Mengakses halaqah, jadwal, profil, dan riwayat belajar miliknya sendiri.

------------------------------------------------------------------------

# 4. Scope V1

## Dashboard

-   Ringkasan data
-   Jadwal halaqoh
-   Statistik sederhana

## User Management

-   CRUD akun Super Administrator, Administrator, Guru, dan Peserta
-   Role, status akun, dan profil operasional terkait

## Halaqoh

-   CRUD Halaqoh
-   Jadwal
-   Lokasi

## Keanggotaan Halaqoh

-   Menambahkan User Role Peserta ke halaqoh
-   Mendukung lebih dari satu halaqoh aktif
-   Riwayat keanggotaan

## Absensi

-   Input per pertemuan
-   Hadir / Izin / Sakit / Alpha
-   Catatan singkat
-   Tanda tangan pengajar

## Jurnal Pembinaan

-   Catatan perkembangan peserta
-   Timeline pembinaan lintas halaqoh

## Laporan

-   Rekap absensi
-   Data peserta
-   Riwayat pembinaan

------------------------------------------------------------------------

# 5. Functional Requirements

FR-001 Login.

FR-002 Dashboard sesuai role.

FR-003 CRUD User dan Role akun.

FR-004 CRUD Halaqoh.

FR-005 Kelola Peserta melalui User Management.

FR-006 Kelola keanggotaan halaqoh.

FR-007 Input absensi.

FR-008 Input jurnal pembinaan.

FR-009 Lihat timeline pembinaan peserta.

FR-010 Laporan dasar.

------------------------------------------------------------------------

# 6. Non Functional Requirements

-   Mobile First.
-   Responsive.
-   AJAX CRUD.
-   Server-side DataTables.
-   Fast loading.
-   Clean UI.
-   Soft Delete untuk master data.
-   Audit log ready.

------------------------------------------------------------------------

# 7. Acceptance Criteria

-   Guru dapat mengisi absensi melalui HP.
-   Guru dapat membuat jurnal pembinaan.
-   Guru dapat melihat histori pembinaan peserta dari halaqoh lain.
-   Admin dapat mengelola data master.
-   Sistem siap dikembangkan ke modul TPA tanpa refactor besar.

------------------------------------------------------------------------

# 8. Out of Scope

-   TPA
-   Tahfidz
-   Portal Orang Tua
-   Multi Cabang
-   REST API
-   Mobile App

------------------------------------------------------------------------

# 9. Success Metrics

-   Waktu input absensi \< 2 menit per halaqoh.
-   Riwayat pembinaan tersimpan 100%.
-   Tidak ada data peserta yang hilang saat bergabung ke halaqoh lain.
-   Tampilan nyaman digunakan di perangkat mobile.

------------------------------------------------------------------------

# 10. Notes for AI

Implementasi wajib mengikuti: - AI Constitution - Project Manifest -
Product Vision - Product Roadmap - Business Rules (dokumen berikutnya)

Jika terdapat konflik requirement, hentikan implementasi dan minta
klarifikasi.
