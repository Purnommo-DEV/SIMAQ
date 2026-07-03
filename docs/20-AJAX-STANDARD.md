# 20-AJAX-STANDARD.md

# AJAX Standard

## Purpose

Dokumen ini menjadi standar implementasi AJAX pada seluruh modul SIMAQ
agar perilaku CRUD, validasi, dan penanganan error selalu konsisten.

------------------------------------------------------------------------

# Objectives

-   Tanpa reload halaman.
-   Response konsisten.
-   Mudah digunakan ulang.
-   UX cepat di desktop maupun mobile.

------------------------------------------------------------------------

# Technology

-   jQuery AJAX
-   Laravel 12
-   JSON Response
-   SweetAlert2
-   Toastr

------------------------------------------------------------------------

# Standard Response

## Success

HTTP 200

{ "success": true, "message": "Data berhasil disimpan.", "data": {} }

## Validation Error

HTTP 422

{ "success": false, "message": "Validation failed.", "errors": {} }

## Server Error

HTTP 500

{ "success": false, "message": "Terjadi kesalahan pada server." }

------------------------------------------------------------------------

# AJAX Lifecycle

1.  Validasi client (opsional)
2.  Disable tombol submit
3.  Tampilkan loading
4.  Kirim request
5.  Tangani response
6.  Reload DataTable (jika diperlukan)
7.  Reset form
8.  Tutup modal
9.  Tampilkan notifikasi

------------------------------------------------------------------------

# CSRF

Semua request wajib menggunakan CSRF Token Laravel.

------------------------------------------------------------------------

# Error Handling

Tangani minimal:

-   401 Unauthorized
-   403 Forbidden
-   404 Not Found
-   419 CSRF Expired
-   422 Validation Error
-   500 Internal Server Error

Gunakan pesan yang ramah pengguna.

------------------------------------------------------------------------

# Form Handling

-   Submit hanya sekali.
-   Tombol kembali aktif setelah request selesai.
-   Error field ditampilkan di bawah input.

------------------------------------------------------------------------

# Notification Standard

Success: - Toastr Success

Warning: - Toastr Warning

Error: - Toastr Error

Delete Confirmation: - SweetAlert2

------------------------------------------------------------------------

# Reload Strategy

Setelah Create / Update / Delete:

-   Reload DataTable tanpa reset pagination.
-   Jangan reload seluruh halaman kecuali diperlukan.

------------------------------------------------------------------------

# Security

-   Jangan mempercayai validasi JavaScript.
-   Seluruh validasi tetap dilakukan di server.
-   Jangan mengekspos data sensitif.

------------------------------------------------------------------------

# Performance

-   Hindari request berulang.
-   Gunakan debounce untuk pencarian.
-   Gunakan loading indicator untuk proses \>300 ms.

------------------------------------------------------------------------

# Do

✓ Helper AJAX bersama. ✓ Response konsisten. ✓ Error handling lengkap. ✓
Mobile friendly.

------------------------------------------------------------------------

# Don't

✗ location.reload() untuk CRUD biasa. ✗ alert() bawaan browser. ✗ Inline
AJAX di Blade. ✗ Format response berbeda antar modul.

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan helper AJAX. ✓ Ikuti Response Standard. ✓ Reload DataTable. ✓
Tampilkan loading & notifikasi. ✓ Tangani seluruh HTTP status penting. ✓
Tidak melakukan reload halaman tanpa alasan bisnis.
