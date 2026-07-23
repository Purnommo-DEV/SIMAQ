# 16-POLICY-STANDARD.md

# Policy Standard

## Purpose

Dokumen ini menjadi standar Authorization pada SIMAQ menggunakan Laravel
Policy.

------------------------------------------------------------------------

# Objectives

-   Memisahkan otorisasi dari Controller.
-   Menjaga keamanan akses data.
-   Menerapkan Business Rules secara konsisten.

------------------------------------------------------------------------

# General Rules

-   Semua otorisasi menggunakan Policy.
-   Jangan melakukan pengecekan role langsung di Controller.
-   Gunakan Gate hanya untuk kebutuhan global.

------------------------------------------------------------------------

# Standard Policy Methods

-   viewAny()
-   view()
-   create()
-   update()
-   delete()
-   restore() (jika diperlukan)
-   forceDelete() (jika diperlukan)

------------------------------------------------------------------------

# Ownership Rules

## Jurnal Pembinaan

Guru dapat melihat catatan belajar User yang menjadi anggota Halaqoh
yang diampunya, melihat catatan Guru lain untuk User yang sama, dan
membuat catatan baru.

Guru tidak dapat: ✗ Mengubah jurnal milik guru lain. ✗ Menghapus jurnal
milik guru lain.

------------------------------------------------------------------------

# Master Data Rules

## Super Admin

-   Full Access

## Admin

-   CRUD Master Data
-   Laporan
-   Dashboard

## Guru

-   Dashboard sendiri
-   Absensi
-   Jurnal Pembinaan
-   Detail anggota pada Halaqoh yang diampu

------------------------------------------------------------------------

# Controller Rule

Controller menggunakan:

\$this-\>authorize(...)

atau

authorizeResource()

Jangan membuat IF role manual.

------------------------------------------------------------------------

# Service Rule

Service mengasumsikan authorization telah dilakukan oleh
Controller/Policy.

Jangan mengulang pengecekan yang sama kecuali ada kebutuhan bisnis
khusus.

------------------------------------------------------------------------

# Future Compatibility

Policy harus tetap berlaku untuk:

-   Halaqoh
-   TPA
-   Tahfidz
-   Portal Orang Tua

------------------------------------------------------------------------

# Do

✓ Gunakan Policy untuk semua modul. ✓ Gunakan Route Model Binding. ✓
Ikuti Business Rules.

------------------------------------------------------------------------

# Don't

✗ Hardcode role di Controller. ✗ Menaruh authorization di Blade sebagai
satu-satunya pengaman. ✗ Menggabungkan business logic dan authorization.

------------------------------------------------------------------------

# Common Mistakes

-   Pengecekan role berulang.
-   Tidak menggunakan Policy.
-   Hak akses berbeda antar modul tanpa alasan.

------------------------------------------------------------------------

# AI Checklist

✓ Buat Policy untuk setiap modul yang membutuhkan otorisasi. ✓
Controller memanggil authorize(). ✓ Hak akses mengikuti Business Rules.
✓ Guru hanya dapat mengubah data yang menjadi haknya. ✓ Implementasi
siap diperluas untuk modul berikutnya.
