# 28-PERFORMANCE-STANDARD.md

# Performance Standard

## Purpose

Dokumen ini menjadi standar optimasi performa SIMAQ agar tetap cepat,
responsif, dan stabil ketika jumlah data maupun pengguna bertambah.

------------------------------------------------------------------------

# Objectives

-   Respon aplikasi cepat.
-   Skalabilitas jangka panjang.
-   Mengurangi beban database.
-   Memberikan pengalaman pengguna yang baik di desktop maupun mobile.

------------------------------------------------------------------------

# Performance Targets

-   Initial page load \< 2 detik (jaringan normal).
-   AJAX CRUD terasa responsif.
-   DataTables tetap nyaman pada puluhan ribu data.
-   Query seminimal mungkin.

------------------------------------------------------------------------

# Database

## Rules

-   Selalu gunakan index pada foreign key.
-   Hindari SELECT \* jika tidak diperlukan.
-   Gunakan pagination.
-   Gunakan eager loading.

------------------------------------------------------------------------

# Eloquent

## Wajib

-   with()
-   withCount()
-   exists()

## Hindari

-   N+1 Query
-   Query di dalam loop
-   Lazy loading yang tidak diperlukan

------------------------------------------------------------------------

# DataTables

-   Server-side processing wajib.
-   Filtering di database.
-   Sorting di database.
-   Pagination di database.

------------------------------------------------------------------------

# Caching

Tahap awal (V1):

-   Cache konfigurasi
-   Cache route
-   Cache view

Tahap berikutnya:

-   Cache statistik dashboard
-   Cache data referensi

------------------------------------------------------------------------

# Asset Optimization

-   Gunakan Vite.
-   Minify asset saat production.
-   Lazy load gambar jika diperlukan.

------------------------------------------------------------------------

# Image Rules

-   Kompres gambar.
-   Batasi ukuran upload.
-   Simpan di storage Laravel.
-   Hindari gambar berukuran besar.

------------------------------------------------------------------------

# Queue (Future Ready)

Gunakan Queue untuk proses:

-   Notifikasi
-   Import
-   Export
-   Sinkronisasi data

------------------------------------------------------------------------

# Monitoring

Pantau:

-   Slow Query
-   Error Rate
-   Memory Usage
-   Response Time

------------------------------------------------------------------------

# Mobile Performance

-   Hindari JavaScript berlebihan.
-   Optimalkan ukuran aset.
-   Kurangi request yang tidak perlu.

------------------------------------------------------------------------

# Performance Checklist

✓ Tidak ada N+1 Query. ✓ Menggunakan eager loading. ✓ Query telah
di-index. ✓ DataTables server-side. ✓ Asset production sudah
dioptimalkan. ✓ Halaman nyaman di perangkat mobile.

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan eager loading. ✓ Gunakan pagination. ✓ Hindari query berulang.
✓ Optimalkan DataTables. ✓ Pertimbangkan cache jika proses berat. ✓
Jangan mengorbankan keamanan demi performa.
