# 17-BLADE-STANDARD.md

# Blade View Standard

## Purpose

Dokumen ini menjadi standar pengembangan Blade View pada SIMAQ agar
seluruh tampilan konsisten, mudah dipelihara, dan mobile-first.

------------------------------------------------------------------------

# Objectives

-   Konsisten di seluruh modul.
-   Mudah dipahami developer.
-   Mudah digunakan ulang.
-   Mengurangi duplikasi kode.

------------------------------------------------------------------------

# Directory Structure

resources/ └── views/ └── guru/ ├── index.blade.php ├── partials/ │ ├──
form.blade.php │ ├── create-modal.blade.php │ ├── edit-modal.blade.php │
├── show-modal.blade.php │ ├── filter.blade.php │ └── scripts.blade.php
└── components/

------------------------------------------------------------------------

# Layout Standard

Semua halaman menggunakan:

-   layouts.app
-   Section title
-   Breadcrumb
-   Content
-   Scripts

------------------------------------------------------------------------

# Standard Page Structure

1.  Page Header
2.  Action Button
3.  Filter (opsional)
4.  DataTable / Card List
5.  Modal
6.  JavaScript

------------------------------------------------------------------------

# Partial Rules

Pisahkan:

-   Form
-   Modal
-   Filter
-   Script

Hindari file Blade lebih dari ±500 baris.

------------------------------------------------------------------------

# Tailwind Standard

Gunakan utilitas Tailwind.

Hindari inline style.

Gunakan spacing yang konsisten.

------------------------------------------------------------------------

# Components

Gunakan komponen reusable untuk:

-   Button
-   Badge
-   Alert
-   Empty State
-   Loading
-   Card
-   Modal Header

------------------------------------------------------------------------

# Mobile First

-   Semua form satu kolom pada layar kecil.
-   Tombol minimal 44px tinggi.
-   Tidak ada horizontal scrolling.
-   DataTable memiliki alternatif tampilan mobile bila diperlukan.

------------------------------------------------------------------------

# JavaScript

Seluruh JavaScript ditempatkan pada:

resources/js/modules/

Blade hanya memanggil file JS.

------------------------------------------------------------------------

# Accessibility

-   Label untuk setiap input.
-   Focus state jelas.
-   Warna memiliki kontras yang cukup.
-   Tombol memiliki ikon dan teks bila diperlukan.

------------------------------------------------------------------------

# Do

✓ Blade sederhana. ✓ Gunakan partial. ✓ Gunakan component. ✓ Responsive.

------------------------------------------------------------------------

# Don't

✗ Business Logic di Blade. ✗ Query database di Blade. ✗ JavaScript
panjang di Blade. ✗ CSS inline.

------------------------------------------------------------------------

# AI Checklist

✓ Ikuti Layout Standard. ✓ Gunakan partial. ✓ Mobile First. ✓
Responsive. ✓ Komponen reusable. ✓ Blade tetap ringkas dan mudah
dipelihara.
