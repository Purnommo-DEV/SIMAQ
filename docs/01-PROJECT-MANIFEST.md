# 01-PROJECT-MANIFEST.md

# SIMAQ - Project Manifest

> Dokumen ini merupakan ringkasan identitas proyek. Seluruh AI dan
> developer WAJIB membaca dokumen ini sebelum membaca dokumentasi
> lainnya.

------------------------------------------------------------------------

# Project Information

  Item              Value
  ----------------- --------------------------------------
  Project           SIMAQ
  Full Name         Sistem Informasi Manajemen Al-Qur'an
  Current Version   V1 (MVP)
  Current Module    Halaqoh
  Status            Development

------------------------------------------------------------------------

# Product Philosophy

**Satu Peserta, Satu Riwayat Pembinaan**

SIMAQ berfokus pada perjalanan pembinaan peserta, bukan sekadar absensi.

------------------------------------------------------------------------

# Technology Stack

## Backend

-   Laravel 12
-   PHP 8.4+
-   MySQL 8

## Frontend

-   Blade
-   Tailwind CSS
-   jQuery
-   AJAX
-   DataTables
-   SweetAlert2
-   Toastr

------------------------------------------------------------------------

# Architecture

-   MVC
-   Service Layer
-   Eloquent ORM
-   Form Request Validation
-   Policy Authorization
-   Mobile First
-   Responsive Design

------------------------------------------------------------------------

# Core Modules (V1)

-   Dashboard
-   User Management (Super Administrator, Administrator, Guru, Peserta)
-   Halaqoh
-   Keanggotaan Halaqoh
-   Absensi
-   Jurnal Pembinaan
-   Laporan

------------------------------------------------------------------------

# Future Modules

V2 - TPA - Progress Iqra - Tahfidz

V3 - Portal Orang Tua - Portal Peserta - Notifikasi

V4 - Multi Cabang - REST API - Mobile Application

------------------------------------------------------------------------

# Development Principles

-   Clean Code
-   Modular
-   Maintainable
-   Reusable
-   Responsive
-   Low Coupling
-   High Cohesion

------------------------------------------------------------------------

# Coding Principles

-   Controller hanya mengatur alur.
-   Business Logic berada di Service.
-   Validasi menggunakan Form Request.
-   Semua CRUD menggunakan AJAX.
-   Semua tabel menggunakan DataTables Server Side.
-   UI wajib Mobile First.

------------------------------------------------------------------------

# AI Instructions

Sebelum menghasilkan kode:

1.  Baca 00-AI-CONSTITUTION.md
2.  Baca Project Manifest ini.
3.  Baca Product Vision.
4.  Baca PRD.
5.  Baca Business Rules.
6.  Jangan mengubah arsitektur tanpa persetujuan.
7.  Jika requirement ambigu, ajukan klarifikasi terlebih dahulu.

------------------------------------------------------------------------

# Long-Term Goal

Menjadikan SIMAQ sebagai platform manajemen pendidikan Al-Qur'an yang
dapat digunakan untuk Halaqoh, TPA, Tahfidz, Madrasah Diniyah, Majelis
Taklim, dan program pendidikan Islam lainnya tanpa perubahan besar pada
fondasi sistem.
