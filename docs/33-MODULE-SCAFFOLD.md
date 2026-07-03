# 33-MODULE-SCAFFOLD.md

# Module Scaffold Standard

## Purpose

Dokumen ini menjadi template resmi pembuatan modul baru pada SIMAQ agar
seluruh modul memiliki struktur, kualitas, dan pola implementasi yang
sama.

------------------------------------------------------------------------

# Module Lifecycle

1.  Business Requirement
2.  Database Design
3.  Migration
4.  Model
5.  Policy
6.  Form Request
7.  Service
8.  Controller
9.  Route
10. Blade View
11. JavaScript
12. Feature Test
13. Documentation
14. Code Review

------------------------------------------------------------------------

# Standard Folder Structure

app/ ├── Http/ │ ├── Controllers/ │ ├── Requests/ │ └── Resources/ ├──
Models/ ├── Policies/ └── Services/

resources/ ├── views/`<module>`{=html}/ │ ├── index.blade.php │ ├──
partials/ │ └── components/ └── js/modules/`<module>`{=html}.js

tests/ └── Feature/

------------------------------------------------------------------------

# Required Files

-   Migration
-   Model
-   Policy
-   StoreRequest
-   UpdateRequest
-   Service
-   Controller
-   Routes
-   Blade Views
-   JavaScript Module
-   Feature Test

Optional: - Factory - Seeder - Unit Test

------------------------------------------------------------------------

# CRUD Standard

Semua modul minimal memiliki:

-   Index
-   Detail
-   Create
-   Update
-   Delete
-   Search
-   Filter
-   DataTables Server-side

------------------------------------------------------------------------

# UI Standard

-   Mobile First
-   Emerald Theme
-   Tailwind CSS
-   Responsive
-   Reusable Components

------------------------------------------------------------------------

# Backend Standard

-   Form Request
-   Policy
-   Service Layer
-   Route Model Binding
-   JSON Response Standard

------------------------------------------------------------------------

# Database Standard

-   Foreign Key
-   Soft Delete (bila sesuai)
-   Index
-   Eloquent Relationship
-   Migration Rollback Ready

------------------------------------------------------------------------

# Quality Checklist

Architecture - Controller tipis - Business Logic di Service - Tidak ada
duplikasi

Security - Form Request - Policy - CSRF - XSS Protection

Performance - Eager Loading - Server-side DataTables - Indexed Query

Responsive - Android - iPhone - Tablet

Testing - Feature Test - Business Rule Validation

------------------------------------------------------------------------

# Module Definition of Done

Sebuah modul dinyatakan selesai apabila:

✓ Business Requirement terpenuhi ✓ UI mengikuti Design System ✓
Responsive ✓ Security memenuhi standar ✓ Performance memenuhi standar ✓
Testing lulus ✓ Dokumentasi diperbarui ✓ Code Review disetujui

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan scaffold ini untuk seluruh modul. ✓ Jangan membuat struktur
berbeda tanpa alasan yang jelas. ✓ Ikuti seluruh dokumen standar SIMAQ.
✓ Pastikan modul siap dikembangkan pada versi berikutnya.
