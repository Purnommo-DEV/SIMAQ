# 31-CODE-REVIEW-CHECKLIST.md

# Code Review Checklist

## Purpose

Dokumen ini menjadi checklist wajib sebelum Pull Request di-merge ke
branch `develop` maupun `main`.

------------------------------------------------------------------------

# Review Principles

-   Business Requirement terpenuhi.
-   Kode mudah dibaca.
-   Aman.
-   Performa baik.
-   Konsisten dengan standar SIMAQ.

------------------------------------------------------------------------

# Architecture

-   [ ] Mengikuti System Architecture.
-   [ ] Controller tipis.
-   [ ] Business Logic di Service.
-   [ ] Model hanya berisi relasi, cast, scope, accessor sederhana.
-   [ ] Tidak ada duplikasi kode.

------------------------------------------------------------------------

# Database

-   [ ] Migration aman dijalankan.
-   [ ] Foreign key benar.
-   [ ] Index sesuai kebutuhan.
-   [ ] Soft Delete sesuai standar.
-   [ ] Tidak ada perubahan skema yang merusak data.

------------------------------------------------------------------------

# Backend

-   [ ] Menggunakan Form Request.
-   [ ] Menggunakan Policy.
-   [ ] Menggunakan Route Model Binding.
-   [ ] Response AJAX mengikuti standar.
-   [ ] Exception ditangani dengan baik.

------------------------------------------------------------------------

# Frontend

-   [ ] Blade mengikuti Design System.
-   [ ] Mobile First.
-   [ ] Emerald Theme.
-   [ ] Komponen reusable.
-   [ ] Tidak ada inline CSS atau JavaScript panjang.

------------------------------------------------------------------------

# Security

-   [ ] Validasi input lengkap.
-   [ ] Tidak ada query raw yang tidak aman.
-   [ ] Upload file tervalidasi.
-   [ ] Tidak mengekspos data sensitif.
-   [ ] Authorization sudah diuji.

------------------------------------------------------------------------

# Performance

-   [ ] Tidak ada N+1 Query.
-   [ ] Menggunakan eager loading.
-   [ ] DataTables server-side.
-   [ ] Query efisien.
-   [ ] Asset tidak berlebihan.

------------------------------------------------------------------------

# Testing

-   [ ] Feature Test lulus.
-   [ ] Unit Test (jika diperlukan).
-   [ ] Manual UAT selesai.
-   [ ] Business Rule tervalidasi.

------------------------------------------------------------------------

# Responsive

-   [ ] Android nyaman digunakan.
-   [ ] iPhone nyaman digunakan.
-   [ ] Tablet tampil baik.
-   [ ] Tidak ada horizontal scrolling.
-   [ ] Touch target minimal 44px.

------------------------------------------------------------------------

# Accessibility

-   [ ] Label pada input.
-   [ ] Kontras warna baik.
-   [ ] Focus state terlihat.
-   [ ] Ikon tidak menjadi satu-satunya indikator.

------------------------------------------------------------------------

# Documentation

-   [ ] Dokumentasi diperbarui bila ada perubahan.
-   [ ] PRD tetap relevan.
-   [ ] Business Rule baru dicatat.

------------------------------------------------------------------------

# Release Readiness

-   [ ] Tidak ada error log.
-   [ ] Tidak ada TODO yang tertinggal.
-   [ ] Commit mengikuti Conventional Commit.
-   [ ] Siap di-deploy.

------------------------------------------------------------------------

# Final Approval

Seluruh checklist wajib terpenuhi sebelum merge ke branch utama.

------------------------------------------------------------------------

# AI Checklist

✓ Jangan menganggap fitur selesai sebelum seluruh checklist terpenuhi. ✓
Prioritaskan kualitas daripada kecepatan implementasi. ✓ Tolak
implementasi yang melanggar standar SIMAQ.
