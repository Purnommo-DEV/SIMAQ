# 02-PRODUCT-ROADMAP.md

# Product Roadmap

## Objective

Roadmap ini menjadi acuan evolusi SIMAQ. Seluruh desain V1 harus
mempertimbangkan roadmap ini agar tidak memerlukan refactor besar.

------------------------------------------------------------------------

# Vision

SIMAQ berkembang dari **Modul Halaqoh** menjadi **Platform Manajemen
Pendidikan Al-Qur'an**.

------------------------------------------------------------------------

# V1 - Halaqoh (MVP)

## Target

Menyediakan sistem operasional yang stabil dan mudah digunakan oleh guru
dan admin.

### Modul

-   Dashboard
-   User Management
-   Halaqoh
-   Keanggotaan Halaqoh
-   Absensi
-   Jurnal Pembinaan
-   Timeline Riwayat Pembinaan
-   Laporan

### Target Pengguna

-   Super Admin
-   Admin
-   Guru
-   User

------------------------------------------------------------------------

# V2 - TPA

## Modul Baru

-   Kelas TPA
-   Progress Iqra
-   Tahsin
-   Tahfidz Dasar
-   Penilaian
-   Kenaikan Kelas

## Target Pengguna

-   Guru TPA
-   Kepala TPA

------------------------------------------------------------------------

# V3 - Portal

## Modul Baru

-   Portal Orang Tua
-   Portal User
-   Pengumuman
-   Notifikasi WhatsApp
-   Kalender Akademik

------------------------------------------------------------------------

# V4 - Enterprise

## Modul Baru

-   Multi Cabang
-   Multi Program
-   REST API
-   Mobile App
-   Dashboard Yayasan
-   Audit Log Lengkap

------------------------------------------------------------------------

# Architectural Principles

Semua versi wajib mempertahankan prinsip berikut:

-   User adalah master identitas dan akun untuk seluruh role.
-   Tidak ada Participant/Peserta sebagai master data terpisah.
-   Riwayat pembinaan tidak boleh hilang.
-   Satu User dapat menjadi anggota lebih dari satu halaqoh/program.
-   Business logic tetap berada di Service Layer.
-   UI Mobile First.

------------------------------------------------------------------------

# Success Criteria

## V1

Guru dapat mengelola halaqoh tanpa menggunakan pencatatan manual.

## V2

TPA dapat berjalan menggunakan fondasi yang sama tanpa perubahan
struktur database inti.

## V3

Orang tua dapat memantau perkembangan anggota didik.

## V4

Satu instalasi SIMAQ dapat digunakan oleh banyak cabang dan berbagai
program pembelajaran.

------------------------------------------------------------------------

# Notes for AI

Saat mengembangkan V1, AI tidak boleh membuat implementasi yang mengunci
sistem hanya untuk Halaqoh. Semua desain harus mempertimbangkan ekspansi
ke TPA, Tahfidz, dan program lain sesuai roadmap ini.
