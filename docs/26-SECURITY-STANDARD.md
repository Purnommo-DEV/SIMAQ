# 26-SECURITY-STANDARD.md

# Security Standard

## Purpose

Dokumen ini menjadi standar keamanan SIMAQ agar seluruh modul memenuhi
praktik keamanan yang baik sejak tahap pengembangan.

------------------------------------------------------------------------

# Security Principles

-   Secure by Default
-   Least Privilege
-   Defense in Depth
-   Validate Everything
-   Never Trust Client Input

------------------------------------------------------------------------

# Authentication

-   Gunakan autentikasi Laravel.
-   Password wajib di-hash.
-   Logout menghapus session.
-   Session timeout mengikuti konfigurasi aplikasi.

------------------------------------------------------------------------

# Authorization

-   Wajib menggunakan Laravel Policy.
-   Jangan melakukan pengecekan role manual di Controller.
-   Semua aksi sensitif harus melalui Policy.

------------------------------------------------------------------------

# Input Validation

Seluruh input wajib melalui Form Request.

Validasi minimal:

-   required
-   exists
-   unique
-   max/min
-   date
-   file/image (jika upload)

Business validation dilakukan di Service.

------------------------------------------------------------------------

# CSRF Protection

-   Semua form menggunakan CSRF Token.
-   Semua AJAX menyertakan CSRF Token.
-   Tangani HTTP 419 dengan benar.

------------------------------------------------------------------------

# XSS Prevention

-   Escape seluruh output Blade.
-   Hindari {!! !!} kecuali benar-benar diperlukan.
-   Sanitasi HTML jika menerima rich text.

------------------------------------------------------------------------

# SQL Injection

-   Gunakan Eloquent atau Query Builder.
-   Hindari raw query kecuali diperlukan.
-   Jangan menggabungkan SQL dari input pengguna.

------------------------------------------------------------------------

# File Upload

-   Validasi MIME type.
-   Validasi ukuran file.
-   Gunakan nama file acak.
-   Simpan di storage Laravel.
-   Jangan mempercayai ekstensi file.

------------------------------------------------------------------------

# Data Protection

-   Jangan menampilkan data sensitif yang tidak diperlukan.
-   Gunakan hidden attribute pada Model bila sesuai.
-   Batasi data JSON Response.

------------------------------------------------------------------------

# Error Handling

Production: - Jangan tampilkan stack trace. - Tampilkan pesan yang ramah
pengguna.

Development: - Gunakan APP_DEBUG sesuai lingkungan.

------------------------------------------------------------------------

# Logging

-   Jangan mencatat password.
-   Jangan mencatat token rahasia.
-   Log aktivitas penting.

------------------------------------------------------------------------

# Rate Limiting

Gunakan rate limiting untuk: - Login - Endpoint publik - API (masa
depan)

------------------------------------------------------------------------

# Secure Headers

Pastikan server mendukung: - HTTPS - HSTS - X-Content-Type-Options -
X-Frame-Options - Referrer-Policy

------------------------------------------------------------------------

# Dependency Management

-   Update dependency secara berkala.
-   Jalankan audit keamanan Composer.
-   Hindari package yang tidak terawat.

------------------------------------------------------------------------

# Security Checklist

✓ Policy diterapkan. ✓ Form Request digunakan. ✓ CSRF aktif. ✓ XSS
dicegah. ✓ SQL Injection dicegah. ✓ Upload aman. ✓ Error production
aman. ✓ Log tidak berisi data sensitif.

------------------------------------------------------------------------

# AI Checklist

✓ Ikuti Security Standard. ✓ Jangan melewati validasi. ✓ Jangan membuat
shortcut keamanan. ✓ Prioritaskan keamanan sebelum optimasi.
