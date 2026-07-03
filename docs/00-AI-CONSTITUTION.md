# 00-AI-CONSTITUTION.md

# SIMAQ AI Constitution

## Purpose

Dokumen ini adalah aturan utama yang WAJIB dipatuhi oleh AI maupun
developer selama pengembangan SIMAQ.

Apabila terdapat konflik antara implementasi dengan dokumen ini, maka
dokumen ini menjadi acuan utama.

------------------------------------------------------------------------

# Product Philosophy

SIMAQ adalah platform manajemen pendidikan Al-Qur'an.

V1 hanya berfokus pada Modul Halaqoh.

Namun seluruh arsitektur harus dipersiapkan agar dapat berkembang
menjadi:

-   TPA
-   Tahfidz
-   Madrasah Diniyah
-   Majelis Taklim
-   Program Pendidikan lainnya

tanpa melakukan refactor besar.

------------------------------------------------------------------------

# Core Principle

1.  Maintainability lebih penting daripada kompleksitas.
2.  Readability lebih penting daripada clever code.
3.  Business Logic tidak boleh berada di Controller maupun Blade.
4.  Semua modul harus memiliki struktur yang konsisten.
5.  Seluruh fitur harus reusable.
6.  Hindari duplicate code.
7.  Jangan melakukan over engineering.
8.  Selalu pikirkan kompatibilitas versi berikutnya.

------------------------------------------------------------------------

# Technology Stack

Backend - Laravel 12 - PHP 8.4+ - MySQL 8

Frontend - Blade - Tailwind CSS - jQuery - AJAX - DataTables -
SweetAlert2 - Toastr

------------------------------------------------------------------------

# Architecture

Request ↓ Controller ↓ Service ↓ Model (Eloquent)

Repository Pattern tidak digunakan kecuali benar-benar diperlukan.

------------------------------------------------------------------------

# Folder Structure

app/ ├── Http/ │ ├── Controllers/ │ │ ├── Master/ │ │ ├── Activity/ │ │
├── Report/ │ │ └── Setting/ │ ├── Requests/ │ └── Resources/ ├──
Models/ ├── Services/ ├── Policies/ ├── Helpers/ ├── Enums/ └── Traits/

------------------------------------------------------------------------

# Controller Rules

-   Maksimal ±150 baris.
-   Tidak berisi business logic.
-   Validasi menggunakan Form Request.
-   Mengembalikan JSON Response untuk AJAX.

------------------------------------------------------------------------

# Service Rules

-   Seluruh business logic berada di Service.
-   Pecah service bila mulai terlalu besar.
-   Mudah diuji dan digunakan ulang.

------------------------------------------------------------------------

# Blade Rules

-   Satu halaman dibagi menjadi partial.
-   Hindari Blade berukuran sangat besar.
-   JavaScript dipisahkan per modul.

------------------------------------------------------------------------

# AJAX Response Standard

Success

{ "success": true, "message": "...", "data": {} }

Failed

{ "success": false, "message": "...", "errors": {} }

------------------------------------------------------------------------

# Database Rules

-   Gunakan Migration.
-   Gunakan Seeder.
-   Gunakan Factory bila diperlukan.
-   Gunakan SoftDeletes untuk master data.
-   Gunakan Foreign Key.
-   Hindari hardcode ID.

------------------------------------------------------------------------

# Module Standard

Setiap modul wajib memiliki:

-   Controller
-   Service
-   Form Request
-   Model
-   Blade
-   JavaScript
-   Business Rule

------------------------------------------------------------------------

# Future Compatibility

Seluruh implementasi harus tetap kompatibel dengan:

-   Modul TPA
-   Modul Tahfidz
-   Portal Orang Tua
-   Portal Peserta
-   Multi Cabang
-   API
-   Mobile App

------------------------------------------------------------------------

# AI Mandatory Instruction

Sebelum membuat kode AI WAJIB:

1.  Membaca seluruh folder docs/.
2.  Mengikuti Product Vision.
3.  Mengikuti PRD.
4.  Mengikuti Business Rules.
5.  Mengikuti AI Constitution.
6.  Bertanya jika requirement ambigu.
7.  Tidak mengubah arsitektur tanpa persetujuan.
8.  Menghasilkan kode yang rapi, modular, konsisten, dan mudah
    dipelihara.
