# 04-BUSINESS-REQUIREMENT.md

# Business Requirement

## 1. Tujuan

Mendefinisikan proses bisnis HAQU agar implementasi sesuai kebutuhan
operasional halaqoh.

------------------------------------------------------------------------

# 2. Aktor

## Super Admin

-   Mengelola seluruh sistem.

## Admin

-   Mengelola User, role akun, halaqoh, assignment peserta, dan laporan.

## Guru

-   Melihat peserta pada halaqoh yang diampu.
-   Mengisi absensi.
-   Mengisi jurnal pembinaan.
-   Melihat histori pembinaan peserta yang menjadi anggota halaqohnya.

------------------------------------------------------------------------

# 3. Konsep Inti

## User adalah Master Identitas

Semua Super Administrator, Administrator, Guru, dan Peserta dikelola
melalui User Management.

User Role Peserta hanya dibuat satu kali. Tabel `participants` tetap
dipertahankan sebagai profil operasional internal untuk relasi lama,
absensi, jurnal, timeline, dan laporan; profil tersebut tidak memiliki
CRUD master terpisah.

Peserta dapat menjadi anggota satu atau lebih halaqoh secara bersamaan
dan riwayatnya tidak boleh hilang.

------------------------------------------------------------------------

# 4. Konsep Keanggotaan Halaqoh

Peserta tidak dimiliki oleh halaqoh.

Hubungan peserta dan halaqoh disimpan sebagai keanggotaan.

Setiap keanggotaan memiliki: - tanggal bergabung - status
(Aktif/Nonaktif) - guru pengampu (melalui halaqoh) - histori aktivitas

------------------------------------------------------------------------

# 5. Dashboard

Guru melihat: - Jadwal hari ini - Halaqoh yang diampu - Jumlah peserta -
Shortcut absensi

Admin melihat: - Ringkasan guru - Ringkasan peserta - Ringkasan
halaqoh - Jadwal hari ini

------------------------------------------------------------------------

# 6. Proses Bisnis

## A. Menambah Peserta

1.  Admin membuat User dengan Role Peserta.
2.  Sistem membuat atau menautkan profil operasional peserta secara
    transaksional.
3.  Admin menambahkan User Peserta ke satu atau lebih halaqoh.

------------------------------------------------------------------------

## B. Mengikuti Lebih dari Satu Halaqoh

Contoh:

Ahmad

-   Halaqoh Tahsin
-   Halaqoh Tahfidz

Kedua halaqoh tetap aktif.

------------------------------------------------------------------------

## C. Absensi

Guru membuka halaqoh.

↓

Memilih tanggal pertemuan.

↓

Memberikan status: - Hadir - Izin - Sakit - Alpha

↓

Simpan.

------------------------------------------------------------------------

## D. Jurnal Pembinaan

Setelah pertemuan guru membuat jurnal.

Jurnal berisi: - tanggal - peserta - halaqoh - guru - materi - catatan -
target berikutnya

------------------------------------------------------------------------

## E. Timeline Pembinaan

Saat detail peserta dibuka, sistem menampilkan seluruh histori jurnal
pembinaan secara kronologis.

Timeline mencakup seluruh halaqoh yang diikuti peserta.

------------------------------------------------------------------------

# 7. Hak Akses Catatan

Guru dapat:

✓ Melihat jurnal pembinaan dari guru lain untuk peserta yang sama
apabila peserta tersebut menjadi anggota halaqoh yang diampunya.

✓ Menambah jurnal baru.

✗ Tidak dapat mengubah jurnal milik guru lain.

✗ Tidak dapat menghapus jurnal milik guru lain.

------------------------------------------------------------------------

# 8. Edge Cases

-   Peserta mengikuti dua halaqoh aktif.
-   Guru berganti pada halaqoh.
-   Peserta keluar dari salah satu halaqoh namun tetap aktif di halaqoh
    lain.
-   Jadwal halaqoh berubah.
-   Guru menginput jurnal melalui perangkat mobile.

------------------------------------------------------------------------

# 9. Business Constraints

-   Semua aktivitas menggunakan AJAX.
-   Mobile First.
-   Riwayat tidak boleh dihapus.
-   Soft Delete hanya untuk master data.
-   Audit log disiapkan untuk pengembangan berikutnya.

------------------------------------------------------------------------

# 10. Acceptance Criteria

✓ Peserta dapat bergabung ke beberapa halaqoh.

✓ Guru dapat melihat histori pembinaan lintas halaqoh.

✓ Guru hanya dapat mengedit jurnal miliknya sendiri.

✓ Seluruh proses nyaman digunakan melalui perangkat mobile.

✓ Struktur bisnis tetap kompatibel dengan modul TPA di masa mendatang.
