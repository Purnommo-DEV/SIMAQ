# 27-LOGGING-AUDIT-STANDARD.md

# Logging & Audit Standard

## Purpose

Dokumen ini menjadi standar pencatatan log dan audit trail pada SIMAQ
agar aktivitas penting dapat ditelusuri untuk debugging, keamanan, dan
kebutuhan operasional.

------------------------------------------------------------------------

# Objectives

-   Mempermudah investigasi masalah.
-   Menyediakan jejak perubahan data.
-   Mendukung audit di masa depan.
-   Menjadi dasar Activity Log V2.

------------------------------------------------------------------------

# Logging Principles

-   Log hanya informasi yang berguna.
-   Hindari data sensitif.
-   Gunakan level log yang tepat.
-   Konsisten di seluruh modul.

------------------------------------------------------------------------

# Log Levels

-   emergency
-   alert
-   critical
-   error
-   warning
-   notice
-   info
-   debug (development only)

------------------------------------------------------------------------

# What Should Be Logged

## Authentication

-   Login berhasil
-   Login gagal
-   Logout

## Master Data

-   Tambah Guru
-   Ubah Guru
-   Tambah User
-   Ubah User
-   Ubah Keanggotaan Halaqoh
-   Soft Delete

## Activity

-   Input Absensi
-   Edit Absensi
-   Tambah Jurnal
-   Edit Jurnal

## System

-   Exception
-   Failed Job
-   Queue Error

------------------------------------------------------------------------

# Audit Trail (Future Ready)

Siapkan struktur untuk:

-   user_id
-   module
-   action
-   entity_type
-   entity_id
-   old_values
-   new_values
-   ip_address
-   user_agent
-   created_at

------------------------------------------------------------------------

# Do Not Log

-   Password
-   Token
-   Session ID
-   Rahasia aplikasi
-   Data pribadi yang tidak diperlukan

------------------------------------------------------------------------

# Error Logging

Production: - Simpan ke log. - Tampilkan pesan ramah pengguna.

Development: - Detail error diperbolehkan.

------------------------------------------------------------------------

# Performance

-   Jangan logging berlebihan.
-   Gunakan asynchronous logging bila diperlukan di masa depan.

------------------------------------------------------------------------

# Monitoring

Masa depan mendukung: - Laravel Telescope - Sentry - Activity Log
Package

------------------------------------------------------------------------

# Retention

-   Tentukan kebijakan rotasi log.
-   Arsipkan log lama sesuai kebutuhan operasional.

------------------------------------------------------------------------

# AI Checklist

✓ Jangan mencatat data sensitif. ✓ Log aktivitas penting. ✓ Gunakan
level log yang benar. ✓ Siapkan implementasi agar kompatibel dengan
audit trail versi berikutnya.
