# 12-SERVICE-STANDARD.md

# Service Layer Standard

## Purpose

Dokumen ini menjadi standar implementasi Service Layer pada SIMAQ.
Seluruh business logic wajib berada di Service sehingga Controller tetap
tipis, mudah dipelihara, dan mudah diuji.

------------------------------------------------------------------------

# Responsibilities

Service bertanggung jawab untuk:

-   Business Logic
-   Validasi bisnis lanjutan
-   Database Transaction
-   Integrasi antar Model
-   Logging (bila diperlukan)

Service **tidak** bertanggung jawab terhadap tampilan (Blade/UI).

------------------------------------------------------------------------

# Standard Folder

app/ └── Services/ ├── UserManagementService.php ├──
MemberProfileService.php ├── HalaqohService.php ├── AbsensiService.php
└── JurnalPembinaanService.php

------------------------------------------------------------------------

# Naming Convention

`<Module>`{=html}Service

Contoh: - UserManagementService - GroupService - MemberPortalService

------------------------------------------------------------------------

# Standard Methods

-   datatable()
-   index()
-   store()
-   update()
-   destroy()
-   show()

Tambahkan method lain bila memang merupakan business process.

------------------------------------------------------------------------

# Transaction Rule

Gunakan DB::transaction() untuk proses yang:

-   Mengubah lebih dari satu tabel.
-   Memerlukan rollback apabila gagal.

Jangan gunakan transaction untuk operasi sederhana yang hanya menyimpan
satu tabel.

------------------------------------------------------------------------

# Return Standard

Service mengembalikan:

-   Model
-   Collection
-   Array
-   Boolean

Controller bertanggung jawab membentuk JSON Response atau View.

------------------------------------------------------------------------

# Error Handling

-   Gunakan Exception.
-   Jangan menyembunyikan error.
-   Berikan pesan yang mudah dipahami pengguna.
-   Log error untuk developer.

------------------------------------------------------------------------

# Dependency Rule

Service boleh menggunakan:

-   Eloquent Model
-   Helper
-   Enum

Hindari ketergantungan antar Service yang berlebihan.

------------------------------------------------------------------------

# Business Rule

Seluruh Business Rules pada folder docs wajib diimplementasikan di
Service.

Controller tidak boleh mengulang business logic.

------------------------------------------------------------------------

# Do

✓ Gunakan method kecil dan fokus. ✓ Gunakan nama method yang jelas. ✓
Gunakan transaction bila diperlukan. ✓ Tulis kode yang reusable.

------------------------------------------------------------------------

# Don't

✗ Query besar di Controller. ✗ Business Logic di Blade. ✗ Hardcode
value. ✗ Service dengan satu method yang menangani terlalu banyak
proses.

------------------------------------------------------------------------

# Common Mistakes

-   Method terlalu panjang.
-   Tidak menggunakan transaction.
-   Query berulang.
-   Validasi bisnis dilakukan di Controller.

------------------------------------------------------------------------

# AI Checklist

Sebelum membuat Service:

✓ Ikuti Business Rules. ✓ Ikuti System Architecture. ✓ Ikuti Model
Standard. ✓ Gunakan DB Transaction bila diperlukan. ✓ Pisahkan setiap
business process ke method yang jelas. ✓ Pastikan mudah digunakan ulang
oleh modul TPA, Tahfidz, dan modul berikutnya.
