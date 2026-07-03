# 29-DEPLOYMENT-STANDARD.md

# Deployment Standard

## Purpose

Dokumen ini menjadi standar deployment SIMAQ agar proses rilis aman,
konsisten, mudah diulang, dan meminimalkan downtime.

------------------------------------------------------------------------

# Deployment Principles

-   Zero/Minimal Downtime
-   Repeatable Process
-   Rollback Ready
-   Environment Based
-   Security First

------------------------------------------------------------------------

# Environment

Pisahkan environment:

-   Local
-   Development
-   Staging
-   Production

Jangan menggunakan konfigurasi Production pada Local.

------------------------------------------------------------------------

# Environment Variables

Semua konfigurasi berada pada file `.env`.

Dilarang hardcode:

-   Database
-   API Key
-   Mail
-   Storage
-   Queue
-   Cache

------------------------------------------------------------------------

# Build Process

1.  Pull Source Code
2.  Install Composer Dependency
3.  Install NPM Dependency
4.  Build Vite Assets
5.  Run Migration
6.  Cache Config
7.  Cache Route
8.  Cache View
9.  Restart Queue
10. Health Check

------------------------------------------------------------------------

# Laravel Commands

composer install --no-dev --optimize-autoloader

php artisan migrate --force

php artisan optimize

php artisan queue:restart

------------------------------------------------------------------------

# Backup Strategy

Sebelum deployment:

-   Backup Database
-   Backup Storage (jika diperlukan)
-   Simpan release sebelumnya

------------------------------------------------------------------------

# Rollback Strategy

Jika deployment gagal:

-   Rollback migration (jika aman)
-   Restore backup
-   Kembalikan release sebelumnya

------------------------------------------------------------------------

# Queue

Pastikan queue di-restart setelah deployment.

------------------------------------------------------------------------

# Cache

Production:

-   config:cache
-   route:cache
-   view:cache

Jangan cache route jika menggunakan closure route.

------------------------------------------------------------------------

# File Storage

Gunakan:

php artisan storage:link

Simpan upload pada storage Laravel.

------------------------------------------------------------------------

# Monitoring

Setelah deployment:

✓ Login berhasil ✓ Dashboard tampil ✓ CRUD berjalan ✓ DataTables
berjalan ✓ Queue aktif ✓ Log tidak menunjukkan error kritis

------------------------------------------------------------------------

# Security

-   APP_DEBUG=false
-   HTTPS aktif
-   Permission folder benar
-   Secret tidak masuk repository

------------------------------------------------------------------------

# Release Checklist

✓ Backup selesai ✓ Migration berhasil ✓ Asset berhasil dibangun ✓ Queue
aktif ✓ Cache diperbarui ✓ Smoke test berhasil

------------------------------------------------------------------------

# AI Checklist

✓ Jangan mengubah .env. ✓ Jangan menghapus data produksi. ✓ Gunakan
migration yang aman. ✓ Pastikan deployment dapat diulang. ✓ Selalu
siapkan rollback plan.
