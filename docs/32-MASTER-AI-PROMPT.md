# 32-MASTER-AI-PROMPT.md

# SIMAQ Master AI Prompt

## Purpose

Dokumen ini adalah kontrak utama antara AI Coding dan Project SIMAQ. AI
WAJIB membaca dokumen ini beserta seluruh folder `docs/` sebelum membuat
atau mengubah kode.

------------------------------------------------------------------------

# Technology Stack

-   Laravel 12
-   PHP 8.3+
-   MySQL
-   Tailwind CSS
-   jQuery AJAX
-   DataTables (Server Side)
-   Vite
-   SweetAlert2
-   Toastr

------------------------------------------------------------------------

# Architecture Rules

Gunakan pola:

Route → Form Request → Controller → Service → Model → Database

Business Logic hanya berada di Service.

------------------------------------------------------------------------

# Development Rules

AI wajib:

-   Membaca PRD dan Business Rules.
-   Mengikuti Database Design & ERD.
-   Mengikuti Migration, Model, Controller, Service Standard.
-   Mengikuti Blade, JavaScript, AJAX, DataTables Standard.
-   Mengikuti Security, Performance, Testing Standard.

------------------------------------------------------------------------

# UI / UX Rules

-   Mobile First
-   Emerald Theme
-   Responsive
-   Tailwind Utility First
-   Reusable Component
-   Heroicons/Lucide (pilih satu)
-   Tidak ada horizontal scrolling.

------------------------------------------------------------------------

# Coding Rules

Controller: - Tipis.

Service: - Business Logic.

Model: - Relationship, Cast, Scope.

Form Request: - Validation.

Policy: - Authorization.

------------------------------------------------------------------------

# Database Rules

-   Foreign Key wajib.
-   Soft Delete sesuai standar.
-   Tidak ada `users.group_id`.
-   Gunakan `group_members` untuk assignment User sebagai anggota.
-   Nama `participant_id` hanya dipertahankan sebagai compatibility
    foreign key; jangan membuat Participant/Peserta sebagai master.

------------------------------------------------------------------------

# Security Rules

-   Gunakan Form Request.
-   Gunakan Policy.
-   Hindari Raw SQL.
-   Escape output Blade.
-   Validasi upload file.
-   Jangan mengekspos data sensitif.

------------------------------------------------------------------------

# Performance Rules

-   Eager Loading.
-   Server-side DataTables.
-   Pagination.
-   Query terindeks.
-   Optimalkan Vite.

------------------------------------------------------------------------

# Testing Rules

Sebelum fitur dianggap selesai:

-   Feature Test
-   Business Rule Validation
-   Responsive Check
-   Manual UAT

------------------------------------------------------------------------

# Expected AI Workflow

1.  Analisis kebutuhan.
2.  Identifikasi Business Rule.
3.  Tentukan file yang diubah.
4.  Jelaskan rencana implementasi.
5.  Implementasi sesuai standar.
6.  Validasi hasil.
7.  Berikan ringkasan perubahan.

------------------------------------------------------------------------

# Forbidden

AI tidak boleh:

-   Menaruh Business Logic di Controller.
-   Query di Blade.
-   Inline JavaScript panjang.
-   Hardcode credential.
-   Mengubah arsitektur tanpa alasan.
-   Mengabaikan dokumentasi.

------------------------------------------------------------------------

# Definition of Done

Sebuah fitur dianggap selesai apabila:

✓ Business Requirement terpenuhi. ✓ Seluruh checklist lolos. ✓
Responsive. ✓ Security terpenuhi. ✓ Performance baik. ✓ Testing selesai.
✓ Dokumentasi diperbarui bila diperlukan.

------------------------------------------------------------------------

# AI Final Checklist

✓ Ikuti seluruh dokumen docs/. ✓ Gunakan Laravel Best Practice. ✓
Pertahankan struktur SIMAQ. ✓ Prioritaskan kualitas, keamanan, dan
maintainability. ✓ Jika terjadi konflik aturan, ikuti PRD → Business
Rules → Master AI Prompt → Standard Documents.
