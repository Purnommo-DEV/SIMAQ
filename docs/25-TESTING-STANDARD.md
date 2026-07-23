# 25-TESTING-STANDARD.md

# Testing Standard

## Purpose

Dokumen ini menjadi standar pengujian SIMAQ agar setiap fitur yang
dirilis stabil, aman, dan memenuhi Business Requirement.

------------------------------------------------------------------------

# Objectives

-   Mencegah bug pada production.
-   Menjamin business rules berjalan.
-   Mempermudah refactoring.
-   Menjaga kualitas setiap release.

------------------------------------------------------------------------

# Testing Pyramid

1.  Unit Test
2.  Feature Test
3.  Manual UAT

Feature Test menjadi prioritas utama pada V1.

------------------------------------------------------------------------

# Unit Test

Digunakan untuk:

-   Service dengan business logic kompleks
-   Helper
-   Perhitungan
-   Custom Rule
-   Enum behavior

------------------------------------------------------------------------

# Feature Test

Setiap modul minimal memiliki skenario:

-   Index
-   Create
-   Update
-   Delete
-   Authorization
-   Validation
-   Search
-   Filter
-   AJAX Response

------------------------------------------------------------------------

# Business Rule Test

Wajib menguji:

-   User dapat menjadi anggota lebih dari satu Halaqoh.
-   Guru tidak dapat mengubah jurnal guru lain.
-   Riwayat belajar menampilkan seluruh histori User.
-   Soft Delete berjalan sesuai aturan.

------------------------------------------------------------------------

# Authorization Test

Pastikan:

-   Super Admin memiliki akses penuh.
-   Admin sesuai kewenangan.
-   Guru hanya mengakses data yang diizinkan.

------------------------------------------------------------------------

# Validation Test

Uji:

-   Required
-   Unique
-   Exists
-   Date
-   Custom Rule

------------------------------------------------------------------------

# AJAX Test

Pastikan response:

HTTP 200 HTTP 422 HTTP 403 HTTP 404 HTTP 500

sesuai standar AJAX SIMAQ.

------------------------------------------------------------------------

# Database Test

-   Migration berhasil.
-   Rollback berhasil.
-   Foreign Key valid.
-   Soft Delete berfungsi.

------------------------------------------------------------------------

# Performance Checklist

-   Tidak ada N+1 Query.
-   Gunakan eager loading.
-   DataTables tetap cepat pada data besar.
-   Query menggunakan index.

------------------------------------------------------------------------

# UI Manual Checklist

Desktop: ✓ Layout benar

Mobile: ✓ Tidak ada horizontal scroll ✓ Tombol mudah disentuh ✓ Modal
tampil baik ✓ Form nyaman digunakan

------------------------------------------------------------------------

# Release Checklist

Sebelum merge:

✓ Semua test lulus. ✓ Tidak ada error log. ✓ Business Rules terpenuhi. ✓
Responsive telah dicek. ✓ AI Checklist terpenuhi.

------------------------------------------------------------------------

# AI Checklist

✓ Buat Feature Test untuk setiap modul. ✓ Buat Unit Test bila terdapat
business logic kompleks. ✓ Uji Policy. ✓ Uji Form Request. ✓ Uji AJAX
Response. ✓ Pastikan fitur lolos checklist sebelum dianggap selesai.
