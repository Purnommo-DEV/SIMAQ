# 24-ROUTING-STANDARD.md

# Routing Standard

## Purpose

Standar penulisan route Laravel pada SIMAQ agar konsisten, aman, dan
mudah dipelihara.

------------------------------------------------------------------------

# Principles

-   RESTful bila memungkinkan.
-   Nama route konsisten.
-   Gunakan Route Model Binding.
-   Kelompokkan berdasarkan modul.
-   Lindungi dengan middleware yang sesuai.

------------------------------------------------------------------------

# Folder

routes/ - web.php - auth.php

Jika jumlah route besar, pecah menjadi:

routes/ ├── master.php ├── activity.php ├── report.php └── setting.php

Kemudian load dari web.php.

------------------------------------------------------------------------

# Naming Convention

Format:

module.action

Contoh:

guru.index guru.store guru.update guru.destroy

peserta.index halaqoh.index absensi.store

------------------------------------------------------------------------

# Route Groups

Gunakan prefix dan name.

Contoh:

admin/ guru/ laporan/

------------------------------------------------------------------------

# Middleware

Gunakan:

-   auth
-   verified (jika digunakan)
-   role/permission (melalui Policy/Gate)

Jangan mengandalkan pengecekan di Blade.

------------------------------------------------------------------------

# Resource Route

Gunakan Route::resource() bila sesuai.

Jika menggunakan AJAX penuh, tetap gunakan penamaan resource agar
konsisten.

------------------------------------------------------------------------

# Route Model Binding

Prioritaskan Route Model Binding dibanding mengambil model manual dari
ID.

------------------------------------------------------------------------

# URL Rules

-   Gunakan slug bila diperlukan untuk halaman publik.
-   Modul internal menggunakan ID.

------------------------------------------------------------------------

# Versioning

API di masa depan:

/api/v1/

Web tidak memerlukan versioning.

------------------------------------------------------------------------

# Do

✓ Route ringkas. ✓ Nama konsisten. ✓ Kelompokkan per modul. ✓ Gunakan
Policy.

------------------------------------------------------------------------

# Don't

✗ URL acak. ✗ Nama route tidak konsisten. ✗ Logika bisnis di route. ✗
Closure route untuk modul utama.

------------------------------------------------------------------------

# AI Checklist

✓ Ikuti RESTful. ✓ Gunakan Route Model Binding. ✓ Gunakan middleware. ✓
Ikuti penamaan module.action. ✓ Siapkan struktur yang mudah
dikembangkan.
