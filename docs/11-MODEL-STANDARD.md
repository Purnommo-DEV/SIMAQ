# 11-MODEL-STANDARD.md

# Model Standard

## Purpose

Dokumen ini menjadi standar penulisan Eloquent Model pada SIMAQ agar
seluruh model konsisten, mudah dipelihara, dan siap dikembangkan.

------------------------------------------------------------------------

# General Rules

-   Satu model untuk satu tabel.
-   Nama model menggunakan PascalCase.
-   Nama tabel mengikuti konvensi Laravel bila memungkinkan.
-   Business logic kompleks tidak ditempatkan di Model.

------------------------------------------------------------------------

# Standard Structure

Setiap model minimal memiliki:

-   namespace
-   use statements
-   fillable / guarded
-   casts
-   relationships
-   scopes (bila diperlukan)

------------------------------------------------------------------------

# Fillable Rules

Gunakan:

protected \$fillable = \[ // daftar kolom yang boleh diisi\];

Hindari penggunaan \$guarded = \[\] kecuali ada alasan yang jelas.

------------------------------------------------------------------------

# Casting Rules

Gunakan cast untuk:

-   boolean
-   date
-   datetime
-   json
-   decimal

Jangan melakukan konversi manual jika Eloquent dapat melakukannya.

------------------------------------------------------------------------

# Relationship Rules

Gunakan relationship Eloquent.

Contoh:

belongsTo()

hasMany()

belongsToMany()

hasOne()

Semua relationship diberi nama yang jelas.

------------------------------------------------------------------------

# Scope Rules

Gunakan Local Scope untuk query yang sering dipakai.

Contoh:

-   active()
-   inactive()
-   byProgram()
-   byTeacher()

------------------------------------------------------------------------

# Accessor & Mutator

Gunakan hanya untuk transformasi sederhana.

Contoh: - format nama - URL foto - nilai default

Jangan menaruh business process.

------------------------------------------------------------------------

# Business Logic

Business logic berada di:

Services/

Bukan di Model.

------------------------------------------------------------------------

# Soft Delete

Master data menggunakan SoftDeletes.

Pastikan relationship tetap mempertimbangkan data yang telah di-soft
delete bila dibutuhkan.

------------------------------------------------------------------------

# Do

✓ Gunakan type casting. ✓ Gunakan relationship. ✓ Gunakan scope. ✓
Gunakan nama method yang konsisten.

------------------------------------------------------------------------

# Don't

✗ Query database di accessor. ✗ Business logic kompleks. ✗ Method dengan
banyak tanggung jawab. ✗ Hardcode value.

------------------------------------------------------------------------

# Common Mistakes

-   Relationship salah arah.
-   Fillable tidak diperbarui.
-   Tidak menggunakan cast.
-   Query berulang (N+1).

Gunakan eager loading bila diperlukan.

------------------------------------------------------------------------

# AI Checklist

Sebelum membuat Model:

✓ Ikuti ERD. ✓ Ikuti Data Dictionary. ✓ Tambahkan relationship. ✓
Tambahkan casts. ✓ Tambahkan SoftDeletes jika diperlukan. ✓ Jangan
menaruh business logic di Model. ✓ Siapkan model agar reusable untuk
modul TPA, Tahfidz, dan modul berikutnya.
