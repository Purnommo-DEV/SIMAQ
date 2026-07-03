# 14-CONTROLLER-STANDARD.md

# Controller Standard

## Purpose

Dokumen ini menetapkan standar implementasi Controller pada SIMAQ agar
seluruh modul memiliki struktur yang konsisten, tipis, dan mudah
dipelihara.

------------------------------------------------------------------------

# Responsibilities

Controller hanya bertugas untuk:

-   Menerima HTTP Request
-   Memanggil Form Request
-   Memanggil Service
-   Mengembalikan View atau JSON Response

Controller **tidak boleh** berisi business logic.

------------------------------------------------------------------------

# Folder Structure

app/ └── Http/ └── Controllers/ ├── Master/ ├── Activity/ ├── Report/
└── Setting/

------------------------------------------------------------------------

# Naming Convention

`<Module>`{=html}Controller

Contoh:

-   GuruController
-   PesertaController
-   HalaqohController
-   AbsensiController

------------------------------------------------------------------------

# Method Order

1.  index()
2.  datatable()
3.  create() (opsional)
4.  store()
5.  show()
6.  edit() (opsional)
7.  update()
8.  destroy()

Method business khusus ditempatkan setelah CRUD standar.

------------------------------------------------------------------------

# Dependency Injection

Gunakan Constructor Injection.

Controller hanya bergantung pada:

-   Service
-   Request

------------------------------------------------------------------------

# Response Standard

View: - return view(...)

AJAX: { "success": true, "message": "...", "data": {} }

Validation Error: HTTP 422

Server Error: HTTP 500

------------------------------------------------------------------------

# Authorization

Gunakan Policy.

Jangan melakukan pengecekan role secara manual di setiap method.

------------------------------------------------------------------------

# Validation

Seluruh validasi menggunakan Form Request.

Controller tidak boleh berisi rules().

------------------------------------------------------------------------

# Do

✓ Maksimal ±150 baris. ✓ Satu tanggung jawab. ✓ Gunakan Route Model
Binding jika sesuai. ✓ Selalu delegasikan business logic ke Service.

------------------------------------------------------------------------

# Don't

✗ Query kompleks. ✗ DB::transaction(). ✗ Validasi bisnis. ✗ Perhitungan
proses bisnis. ✗ Hardcode response yang tidak konsisten.

------------------------------------------------------------------------

# Common Mistakes

-   Controller terlalu panjang.
-   Query langsung ke banyak model.
-   Logika bisnis bercampur dengan response.
-   Validasi ditulis di Controller.

------------------------------------------------------------------------

# AI Checklist

✓ Gunakan Form Request. ✓ Gunakan Service Layer. ✓ Gunakan Policy. ✓
Ikuti Response Standard. ✓ Pastikan Controller tetap tipis dan mudah
dibaca.
