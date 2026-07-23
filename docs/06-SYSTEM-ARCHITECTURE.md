# 06-SYSTEM-ARCHITECTURE.md

# System Architecture

## Purpose

Dokumen ini mendefinisikan arsitektur teknis SIMAQ agar seluruh
pengembangan memiliki pola yang konsisten, mudah dipelihara, dan siap
dikembangkan.

------------------------------------------------------------------------

# High Level Architecture

Client (Browser / Mobile Browser) │ ▼ Laravel 12 │ ▼ Controller │ ▼
Service Layer │ ▼ Eloquent Model │ ▼ MySQL

------------------------------------------------------------------------

# Application Layers

## Presentation Layer

-   Blade
-   Tailwind CSS
-   jQuery
-   AJAX
-   DataTables
-   SweetAlert2
-   Toastr

## Application Layer

-   Controllers
-   Form Requests
-   Policies

## Business Layer

-   Services
-   Helpers
-   Enums

## Data Layer

-   Eloquent Models
-   MySQL

------------------------------------------------------------------------

# Request Lifecycle

Browser ↓ Route ↓ Middleware ↓ Form Request Validation ↓ Controller ↓
Service ↓ Model ↓ Database ↓ JSON / Blade Response

------------------------------------------------------------------------

# Controller Responsibilities

-   Mengatur alur request.
-   Memanggil Service.
-   Tidak berisi business logic.
-   Maksimal ±150 baris.

------------------------------------------------------------------------

# Service Responsibilities

-   Seluruh business logic.
-   Reusable.
-   Mudah diuji.
-   Tidak mengetahui detail UI.

------------------------------------------------------------------------

# Model Responsibilities

-   Relasi database.
-   Casting.
-   Scope.
-   Accessor/Mutator sederhana.

Business logic kompleks tidak ditempatkan di Model.

------------------------------------------------------------------------

# Authorization

Policy digunakan untuk:

-   View
-   Create
-   Update
-   Delete

Contoh: Guru hanya boleh mengubah jurnal miliknya sendiri.

------------------------------------------------------------------------

# Validation

Semua validasi menggunakan Form Request.

Store dan Update dipisahkan bila aturannya berbeda.

------------------------------------------------------------------------

# Frontend Pattern

-   Mobile First.
-   AJAX untuk seluruh CRUD.
-   Server-side DataTables.
-   Blade dipisah menjadi partial.
-   JavaScript dipisah per modul.

------------------------------------------------------------------------

# Error Handling

-   Gunakan exception handling.
-   Tampilkan pesan ramah kepada pengguna.
-   Log error untuk developer.

------------------------------------------------------------------------

# Logging Strategy

Versi V1: - Laravel Log

Future: - Audit Log - Activity Log - Login History

------------------------------------------------------------------------

# Module Strategy

Core Module: - User Management - Halaqoh - Keanggotaan - Absensi -
Jurnal Pembinaan

`participants` tetap menjadi model domain operasional tanpa halaman
master tersendiri.

Future Module: - TPA - Tahfidz - Portal Orang Tua - Multi Cabang

Semua modul mengikuti pola arsitektur yang sama.

------------------------------------------------------------------------

# Design Principles

-   Clean Architecture
-   Low Coupling
-   High Cohesion
-   Modular
-   Maintainable
-   Reusable
-   Responsive
-   Future Ready

------------------------------------------------------------------------

# AI Instruction

AI tidak boleh: - Memindahkan business logic ke Controller. - Menulis
JavaScript panjang di Blade. - Membuat implementasi khusus Halaqoh yang
menghambat modul berikutnya.

AI wajib mengikuti dokumen Architecture ini sebelum membuat kode.
