# 19-DATATABLE-STANDARD.md

# DataTables Standard

## Purpose

Dokumen ini menjadi standar implementasi DataTables pada seluruh modul
SIMAQ agar konsisten, cepat, responsif, dan mudah digunakan pada desktop
maupun mobile.

------------------------------------------------------------------------

# Core Principles

-   Server Side Processing wajib digunakan.
-   Konsisten di seluruh modul.
-   Mobile First.
-   Mudah difilter dan dicari.
-   Siap menangani data dalam jumlah besar.

------------------------------------------------------------------------

# Standard Layout

1.  Header
2.  Action Button
3.  Filter
4.  Search
5.  DataTable
6.  Pagination

------------------------------------------------------------------------

# Standard Columns

Kolom aksi selalu berada di paling kanan.

Kolom pertama dapat digunakan untuk: - Nomor urut - Checkbox (jika
diperlukan)

------------------------------------------------------------------------

# Action Button

Gunakan urutan:

-   Detail
-   Edit
-   Delete

Tampilkan sesuai Policy pengguna.

------------------------------------------------------------------------

# Server Side Rules

-   Pagination dari server.
-   Sorting dari server.
-   Filtering dari server.
-   Searching dari server.

Jangan memuat seluruh data ke browser.

------------------------------------------------------------------------

# Search

-   Global Search
-   Filter khusus per modul
-   Reset Filter

------------------------------------------------------------------------

# Responsive Rules

Desktop: - Table penuh.

Tablet: - Kolom penting diprioritaskan.

Mobile: - Responsive table atau Card View. - Tidak boleh horizontal
scroll berkepanjangan.

------------------------------------------------------------------------

# Empty State

Jika data kosong tampilkan:

-   Ilustrasi sederhana
-   Pesan informatif
-   Tombol tambah data (jika memiliki akses)

------------------------------------------------------------------------

# Loading State

Gunakan loading indicator saat: - Initial load - Reload - Filter -
Search

------------------------------------------------------------------------

# Performance

Target: - \>10.000 data tetap responsif. - Query menggunakan index. -
Hindari N+1 query. - Gunakan eager loading.

------------------------------------------------------------------------

# Security

-   Escape output.
-   Validasi parameter request.
-   Jangan mengirim data sensitif yang tidak digunakan.

------------------------------------------------------------------------

# Accessibility

-   Ukuran tombol mudah disentuh.
-   Fokus keyboard tetap tersedia.
-   Kontras warna memadai.

------------------------------------------------------------------------

# Do

✓ Server Side Processing. ✓ Responsive. ✓ Reusable configuration. ✓
Permission-based actions.

------------------------------------------------------------------------

# Don't

✗ Client-side untuk data besar. ✗ Query berulang. ✗ Tombol aksi tanpa
otorisasi. ✗ Horizontal scroll sebagai solusi utama mobile.

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan Server Side. ✓ Gunakan konfigurasi DataTables yang konsisten.
✓ Mobile friendly. ✓ Optimalkan query. ✓ Ikuti Policy untuk kolom aksi.
