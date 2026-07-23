# 18-JAVASCRIPT-STANDARD.md

# JavaScript Standard

## Purpose

Dokumen ini menjadi standar implementasi JavaScript pada SIMAQ agar
seluruh modul memiliki pola yang konsisten, modular, dan mudah
dipelihara.

------------------------------------------------------------------------

# Objectives

-   Satu file JavaScript untuk satu modul.
-   Tidak ada inline JavaScript di Blade.
-   Mendukung AJAX CRUD.
-   Mudah digunakan ulang.

------------------------------------------------------------------------

# Folder Structure

resources/ └── js/ ├── app.js ├── bootstrap.js ├── helpers/ │ ├──
ajax.js │ ├── alert.js │ ├── datatable.js │ ├── form.js │ └── loading.js
└── modules/ ├── users.js ├── keanggotaan-halaqoh.js ├── halaqoh.js
├── absensi.js └── jurnal-pembinaan.js

------------------------------------------------------------------------

# Module Pattern

Setiap file modul memiliki fungsi:

-   init()
-   initDataTable()
-   bindEvents()
-   create()
-   edit()
-   update()
-   destroy()
-   resetForm()

init() dipanggil saat halaman dimuat.

------------------------------------------------------------------------

# Event Binding

Gunakan delegated event:

\$(document).on(...)

Agar tetap bekerja setelah reload DataTables.

------------------------------------------------------------------------

# AJAX

Semua request melalui helper AJAX.

Standar response:

{ "success": true, "message": "...", "data": {} }

HTTP 422 digunakan untuk validation error.

------------------------------------------------------------------------

# Loading State

Seluruh proses AJAX wajib menampilkan:

-   Loading button
-   Spinner
-   Disable submit sementara

------------------------------------------------------------------------

# Notifications

Gunakan:

-   SweetAlert2 untuk konfirmasi.
-   Toastr untuk notifikasi sukses/gagal.

Jangan gunakan alert() bawaan browser.

------------------------------------------------------------------------

# DataTables Integration

DataTables diinisialisasi dalam fungsi khusus.

Reload tabel menggunakan:

table.ajax.reload(null, false);

------------------------------------------------------------------------

# Error Handling

-   Tangani HTTP 422.
-   Tangani HTTP 500.
-   Tampilkan pesan yang mudah dipahami pengguna.

------------------------------------------------------------------------

# Mobile First

-   Event harus tetap bekerja pada perangkat sentuh.
-   Hindari hover sebagai satu-satunya interaksi.
-   Pastikan tombol mudah disentuh.

------------------------------------------------------------------------

# Do

✓ Pisahkan helper dan module. ✓ Gunakan reusable function. ✓ Konsisten
dalam penamaan.

------------------------------------------------------------------------

# Don't

✗ Inline JavaScript di Blade. ✗ AJAX berulang tanpa helper. ✗ Hardcode
URL jika route dapat digunakan.

------------------------------------------------------------------------

# AI Checklist

✓ Satu file JS per modul. ✓ Gunakan helper AJAX. ✓ Gunakan SweetAlert2 &
Toastr. ✓ Mendukung DataTables. ✓ Mobile friendly. ✓ Tidak ada business
logic di JavaScript.
