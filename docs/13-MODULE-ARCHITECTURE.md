# 13-MODULE-ARCHITECTURE.md

# Module Architecture Standard

## Purpose

Dokumen ini menjadi template baku seluruh modul SIMAQ. Setiap modul
wajib mengikuti struktur dan pola implementasi yang sama agar konsisten,
mudah dipelihara, dan mudah dikembangkan.

------------------------------------------------------------------------

# Module Structure

Setiap modul minimal terdiri dari:

-   Migration
-   Model
-   Form Request
-   Service
-   Policy
-   Controller
-   Routes
-   Blade Views
-   JavaScript
-   Documentation

------------------------------------------------------------------------

# Standard Folder

app/ ├── Http/ │ ├── Controllers/ │ │ ├── Master/ │ │ ├── Activity/ │ │
└── Report/ │ ├── Requests/ │ └── Resources/ ├── Models/ ├── Policies/
└── Services/

resources/ ├── views/ │ └── `<module>`{=html}/ │ ├── index.blade.php │
├── partials/ │ │ ├── form.blade.php │ │ ├── create-modal.blade.php │ │
├── edit-modal.blade.php │ │ ├── show-modal.blade.php │ │ └──
scripts.blade.php └── js/ └── modules/ └── `<module>`{=html}.js

------------------------------------------------------------------------

# CRUD Standard

Semua modul mengikuti alur:

Index ↓ DataTables (Server Side) ↓ Create (AJAX) ↓ Edit (AJAX) ↓ Delete
(AJAX) ↓ Show Detail

Tidak boleh ada pola CRUD yang berbeda tanpa alasan bisnis.

------------------------------------------------------------------------

# UI Standard

-   Mobile First
-   Responsive
-   Tailwind CSS
-   DataTables
-   SweetAlert2
-   Toastr

Desktop menggunakan tabel. Mobile menggunakan tampilan yang nyaman
(card/responsive table).

------------------------------------------------------------------------

# Route Standard

Gunakan route group dan penamaan konsisten.

Contoh:

guru.index guru.store guru.update guru.destroy

------------------------------------------------------------------------

# Controller Flow

Route ↓ Form Request ↓ Controller ↓ Service ↓ Response

Controller hanya mengatur alur.

------------------------------------------------------------------------

# Service Flow

Validasi bisnis ↓ Transaction (jika perlu) ↓ Model ↓ Return Result

------------------------------------------------------------------------

# Documentation

Setiap modul minimal memiliki:

-   Business Purpose
-   Business Rules
-   Future Notes

------------------------------------------------------------------------

# Reusable Components

Gunakan ulang:

-   Modal
-   Form
-   Button
-   Badge
-   Alert
-   Empty State
-   Loading State

Hindari duplikasi komponen.

------------------------------------------------------------------------

# Future Compatibility

Template ini wajib digunakan oleh:

-   Guru
-   User Management
-   Kelola Anggota Halaqoh
-   Halaqoh
-   Absensi
-   Jurnal Pembinaan
-   TPA
-   Tahfidz
-   Modul lainnya

------------------------------------------------------------------------

# AI Checklist

✓ Ikuti Module Architecture. ✓ Jangan membuat struktur folder baru tanpa
alasan. ✓ Gunakan pola CRUD yang sama. ✓ Gunakan komponen reusable. ✓
Pastikan seluruh modul mobile friendly. ✓ Pastikan struktur siap
dikembangkan pada versi berikutnya.
