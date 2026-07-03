# 15-FORM-REQUEST-STANDARD.md

# Form Request Standard

## Purpose

Dokumen ini menjadi standar penggunaan Laravel Form Request pada seluruh
modul SIMAQ.

------------------------------------------------------------------------

# Objectives

-   Memisahkan validasi dari Controller.
-   Menjaga konsistensi validasi.
-   Memudahkan maintenance.
-   Mendukung AJAX Validation.

------------------------------------------------------------------------

# File Naming

StoreGuruRequest UpdateGuruRequest

StorePesertaRequest UpdatePesertaRequest

Gunakan pemisahan Store dan Update apabila aturan berbeda.

------------------------------------------------------------------------

# Folder

app/ └── Http/ └── Requests/

------------------------------------------------------------------------

# Standard Structure

Setiap Form Request wajib memiliki:

-   authorize()
-   rules()
-   messages()
-   attributes()

------------------------------------------------------------------------

# Authorize

Gunakan Policy bila diperlukan.

Jangan hardcode pengecekan role.

Contoh:

return true;

atau

return \$this-\>user()-\>can(...);

------------------------------------------------------------------------

# Rules

Gunakan aturan Laravel Validation.

Contoh:

required nullable string integer boolean exists unique date max min

Hindari validasi business process di Form Request.

------------------------------------------------------------------------

# Messages

Gunakan pesan yang ramah pengguna.

Contoh:

Nama peserta wajib diisi.

Nomor HP tidak valid.

------------------------------------------------------------------------

# Attributes

Gunakan nama field yang mudah dipahami.

Contoh:

full_name =\> "Nama Lengkap"

phone =\> "Nomor HP"

------------------------------------------------------------------------

# AJAX Validation

Validation Error wajib mengembalikan HTTP 422.

Frontend menampilkan error tanpa reload halaman.

------------------------------------------------------------------------

# Business Rule

Validasi struktur data berada di Form Request.

Validasi proses bisnis berada di Service.

------------------------------------------------------------------------

# Do

✓ Gunakan Store & Update Request terpisah. ✓ Gunakan custom message. ✓
Gunakan custom attribute. ✓ Gunakan Rule class bila kompleks.

------------------------------------------------------------------------

# Don't

✗ Menaruh query bisnis. ✗ Menaruh DB transaction. ✗ Menaruh business
logic. ✗ Validasi langsung di Controller.

------------------------------------------------------------------------

# Common Mistakes

-   Semua validasi ditaruh di Controller.
-   Tidak menggunakan custom message.
-   Rule terlalu kompleks tanpa dipisah.

------------------------------------------------------------------------

# AI Checklist

✓ Semua endpoint Create/Update menggunakan Form Request. ✓ Controller
tidak memiliki rules(). ✓ Business validation berada di Service. ✓
Response kompatibel dengan AJAX.
