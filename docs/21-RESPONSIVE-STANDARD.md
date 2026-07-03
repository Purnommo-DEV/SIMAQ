# 21-RESPONSIVE-STANDARD.md

# Responsive & Mobile First Standard

## Purpose

Dokumen ini menjadi standar wajib seluruh tampilan SIMAQ agar nyaman
digunakan pada perangkat mobile, tablet, maupun desktop.

------------------------------------------------------------------------

# Core Principle

**Mobile First, Desktop Enhanced**

Seluruh halaman dirancang terlebih dahulu untuk layar kecil, kemudian
ditingkatkan untuk tablet dan desktop.

------------------------------------------------------------------------

# Target Devices

  Device         Width
  ---------- ---------
  Mobile S       360px
  Mobile M       390px
  Mobile L       414px
  Tablet         768px
  Laptop        1024px
  Desktop      1440px+

------------------------------------------------------------------------

# Design Language

Tema visual SIMAQ menggunakan nuansa Islami yang modern.

## Primary Color

Tailwind Emerald

-   emerald-50
-   emerald-100
-   emerald-600
-   emerald-700
-   emerald-800

## Secondary

-   teal-600

## Neutral

-   slate-50
-   slate-100
-   slate-200
-   slate-700
-   slate-900

## Semantic

Success : green-600 Warning : amber-500 Danger : red-600 Info : sky-500

------------------------------------------------------------------------

# Layout Rules

-   Tidak boleh horizontal scrolling.
-   Container responsif.
-   Card sebagai komponen utama.
-   White space cukup.
-   Sidebar berubah menjadi Drawer pada mobile.

------------------------------------------------------------------------

# Form Standard

Mobile: - Satu kolom. - Label di atas input. - Jarak antar field
konsisten. - Tombol full width bila sesuai.

Desktop: - Maksimal dua kolom untuk form umum.

------------------------------------------------------------------------

# Button Standard

-   Tinggi minimum 44px.
-   Mudah disentuh.
-   Radius rounded-xl.
-   Primary menggunakan emerald-600.

------------------------------------------------------------------------

# DataTable

Desktop: - Table penuh.

Mobile: - Responsive table atau Card View. - Kolom penting
diprioritaskan. - Aksi mudah dijangkau.

------------------------------------------------------------------------

# Modal

Desktop: - Center Modal.

Mobile: - Full Screen Modal atau Bottom Sheet.

------------------------------------------------------------------------

# Dashboard

Urutan mobile:

1.  Greeting
2.  Statistik
3.  Jadwal Hari Ini
4.  Shortcut
5.  Aktivitas Terbaru

------------------------------------------------------------------------

# Typography

Font: - Inter atau Geist

Judul: - font-semibold

Body: - font-normal

------------------------------------------------------------------------

# Icons

Gunakan satu library:

-   Heroicons ATAU
-   Lucide

Jangan mencampur library icon.

------------------------------------------------------------------------

# Accessibility

-   Kontras warna memadai.
-   Focus state terlihat.
-   Label pada seluruh input.
-   Ikon tidak menjadi satu-satunya indikator.

------------------------------------------------------------------------

# Performance

-   Lazy load bila diperlukan.
-   Hindari gambar besar.
-   Optimalkan JavaScript.

------------------------------------------------------------------------

# Do

✓ Mobile First ✓ Emerald Theme ✓ Responsive ✓ Touch Friendly ✓
Consistent Components

------------------------------------------------------------------------

# Don't

✗ Horizontal scroll ✗ Tombol kecil ✗ Font terlalu kecil ✗ Layout berbeda
tiap modul ✗ Warna primary selain Emerald tanpa alasan desain

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan Mobile First. ✓ Gunakan tema Emerald. ✓ Ikuti Design Language
SIMAQ. ✓ Pastikan nyaman digunakan di Android dan iPhone. ✓ Seluruh
halaman wajib responsif sebelum dianggap selesai.
