# 30-GIT-WORKFLOW.md

# Git Workflow Standard

## Purpose

Dokumen ini menjadi standar penggunaan Git pada SIMAQ agar kolaborasi,
review, dan release berjalan konsisten.

------------------------------------------------------------------------

# Branch Strategy

main ├── develop ├── feature/* ├── bugfix/* ├── hotfix/* └── release/*

main: Production Ready

develop: Integrasi fitur

feature/\*: Pengembangan fitur baru

bugfix/\*: Perbaikan bug

hotfix/\*: Perbaikan darurat production

release/\*: Persiapan rilis

------------------------------------------------------------------------

# Branch Naming

feature/master-peserta feature/absensi-halaqoh feature/jurnal-pembinaan

bugfix/datatable-search

hotfix/login-error

release/v1.0.0

------------------------------------------------------------------------

# Commit Convention

Gunakan Conventional Commit.

feat: Fitur baru

fix: Perbaikan bug

refactor: Perubahan struktur tanpa mengubah perilaku

perf: Optimasi performa

style: Perubahan format

docs: Perubahan dokumentasi

test: Testing

chore: Konfigurasi / dependency

Contoh:

feat: add participant journal module

fix: resolve attendance validation issue

docs: update security standard

------------------------------------------------------------------------

# Pull Request Checklist

✓ Build berhasil ✓ Migration aman ✓ Testing lulus ✓ Tidak ada conflict ✓
Dokumentasi diperbarui bila diperlukan

------------------------------------------------------------------------

# Code Review Rules

Reviewer memeriksa:

-   Business Rules
-   Security
-   Performance
-   Coding Standard
-   UI Consistency
-   Responsive Design

------------------------------------------------------------------------

# Merge Rules

Merge ke develop:

-   Minimal 1 review
-   Tidak ada error

Merge ke main:

-   Release siap
-   Smoke Test berhasil
-   Deployment Plan tersedia

------------------------------------------------------------------------

# Versioning

Gunakan Semantic Versioning.

v1.0.0 v1.1.0 v1.1.1

Major: Breaking change

Minor: Fitur baru

Patch: Bug fix

------------------------------------------------------------------------

# Tagging

Tag setiap release production.

Contoh:

v1.0.0

------------------------------------------------------------------------

# Forbidden

✗ Commit langsung ke main ✗ Force push ke main ✗ Hardcode credential ✗
Commit file .env ✗ Commit storage/logs ✗ Commit vendor atau node_modules

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan Conventional Commit. ✓ Ikuti Branch Strategy. ✓ Jangan
mengubah main secara langsung. ✓ Pastikan dokumentasi diperbarui jika
arsitektur berubah. ✓ Pastikan perubahan siap direview sebelum merge.
