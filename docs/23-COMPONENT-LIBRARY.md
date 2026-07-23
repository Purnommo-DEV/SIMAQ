# 23-COMPONENT-LIBRARY.md

# Component Library

## Purpose

Dokumen ini mendefinisikan komponen UI yang wajib digunakan pada seluruh
modul SIMAQ agar tampilan konsisten, reusable, dan mudah dipelihara.

------------------------------------------------------------------------

# General Principles

-   Mobile First
-   Reusable
-   Accessible
-   Tailwind CSS
-   Emerald Theme
-   Konsisten antar modul

------------------------------------------------------------------------

# Button

## Primary

-   Warna: emerald-600
-   Hover: emerald-700
-   Tinggi minimum: 44px
-   Rounded-xl

Digunakan untuk aksi utama.

## Secondary

-   Background putih
-   Border slate-300

## Danger

-   red-600

## Success

-   green-600

------------------------------------------------------------------------

# Card

Digunakan untuk:

-   Dashboard
-   Form
-   Statistik
-   Detail Data

Standar:

-   rounded-2xl
-   shadow-sm
-   border-slate-200
-   padding konsisten

------------------------------------------------------------------------

# Statistic Card

Berisi:

-   Icon
-   Judul
-   Nilai
-   Keterangan singkat

Contoh: - Total Guru - Total User - Anggota Halaqoh Aktif

------------------------------------------------------------------------

# Form Components

Komponen wajib:

-   Text Input
-   Textarea
-   Select
-   Multi Select
-   Checkbox
-   Radio
-   Date Picker
-   Time Picker

Semua menggunakan style yang sama.

------------------------------------------------------------------------

# Badge

Status:

-   Active
-   Inactive
-   Present
-   Permission
-   Sick
-   Absent

Gunakan warna semantic.

------------------------------------------------------------------------

# Alert

Jenis:

-   Success
-   Warning
-   Error
-   Information

------------------------------------------------------------------------

# Empty State

Wajib memiliki:

-   Icon / ilustrasi
-   Judul
-   Deskripsi
-   Tombol aksi (jika diperlukan)

------------------------------------------------------------------------

# Loading

Gunakan:

-   Skeleton Loading
-   Spinner kecil
-   Disabled Button

Jangan membiarkan halaman kosong saat proses berlangsung.

------------------------------------------------------------------------

# Modal

Desktop: - Center Modal

Mobile: - Full Screen / Bottom Sheet

------------------------------------------------------------------------

# Drawer

Digunakan untuk:

-   Sidebar mobile
-   Filter
-   Detail cepat

------------------------------------------------------------------------

# Timeline

Digunakan pada:

-   Riwayat Pembinaan
-   Aktivitas Belajar User

Urutan kronologis terbaru di atas.

------------------------------------------------------------------------

# Breadcrumb

Format:

Dashboard / Modul / Detail

------------------------------------------------------------------------

# Search & Filter

Gunakan komponen yang sama di seluruh modul.

-   Search Box
-   Filter Panel
-   Reset Filter

------------------------------------------------------------------------

# Icons

Gunakan satu library:

-   Heroicons atau
-   Lucide

------------------------------------------------------------------------

# Color Rules

Primary: Emerald

Status: Success = Green Warning = Amber Danger = Red Info = Sky

------------------------------------------------------------------------

# Reusability Rule

Komponen ditempatkan pada:

resources/views/components/

atau

resources/views/shared/

Tidak membuat komponen yang sama di banyak modul.

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan komponen yang sudah ada. ✓ Jangan membuat variasi tanpa
kebutuhan. ✓ Ikuti Emerald Theme. ✓ Mobile Friendly. ✓ Accessible. ✓
Konsisten di seluruh SIMAQ.
