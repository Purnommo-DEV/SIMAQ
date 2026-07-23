# 05-BUSINESS-RULES.md

# Business Rules

Dokumen ini berisi aturan bisnis yang wajib dipatuhi pada seluruh
implementasi SIMAQ.

------------------------------------------------------------------------

# BR-001 - User adalah Master Identitas

**Deskripsi** Seluruh akun Super Administrator, Administrator, Guru, dan
Peserta dikelola satu kali melalui User Management.

**Implikasi** - Tidak boleh membuat akun peserta ganda. - Tidak ada CRUD
Master Peserta terpisah. - Profil `participants` hanya menjadi proyeksi
operasional internal yang disinkronkan dari User. - Gunakan pencarian
User sebelum menambah akun.

**Future** Berlaku untuk Halaqoh, TPA, Tahfidz, dan program lain.

------------------------------------------------------------------------

# BR-002 - Multi Keanggotaan

**Deskripsi** Peserta dapat menjadi anggota lebih dari satu halaqoh
secara bersamaan.

**Implikasi** - Relasi many-to-many. - Tidak menyimpan `halaqoh_id`
langsung pada tabel peserta.

------------------------------------------------------------------------

# BR-003 - Riwayat Pembinaan

**Deskripsi** Seluruh jurnal pembinaan merupakan histori permanen.

**Implikasi** - Tidak boleh hilang ketika peserta keluar dari halaqoh. -
Selalu tampil pada Timeline Pembinaan.

------------------------------------------------------------------------

# BR-004 - Kepemilikan Jurnal

**Deskripsi** Guru hanya boleh mengubah jurnal yang dibuatnya sendiri.

**Hak Akses** - Lihat jurnal sendiri: Ya - Lihat jurnal guru lain (untuk
peserta yang sama): Ya - Edit jurnal guru lain: Tidak - Hapus jurnal
guru lain: Tidak

------------------------------------------------------------------------

# BR-005 - Absensi

**Deskripsi** Absensi dicatat per pertemuan.

**Status** - Hadir - Izin - Sakit - Alpha

------------------------------------------------------------------------

# BR-006 - Dashboard

Admin melihat seluruh data.

Guru hanya melihat halaqoh yang diampu.

------------------------------------------------------------------------

# BR-007 - Responsive

Seluruh halaman wajib Mobile First.

Target minimal: - 360px - 390px - 768px - 1024px - 1440px

Tidak boleh ada horizontal scrolling.

------------------------------------------------------------------------

# BR-008 - AJAX

Semua CRUD menggunakan AJAX.

Response wajib konsisten:

Success { "success": true, "message": "","data": {} }

Failed { "success": false, "message": "","errors": {} }

------------------------------------------------------------------------

# BR-009 - Soft Delete

Master data menggunakan Soft Delete.

Data transaksi (absensi & jurnal) tidak boleh dihapus sembarangan.

------------------------------------------------------------------------

# BR-010 - Audit Ready

Seluruh perubahan penting harus mudah ditambahkan ke Audit Log pada
versi berikutnya.

------------------------------------------------------------------------

# BR-011 - Future Compatibility

Implementasi V1 tidak boleh menghambat: - Modul TPA - Modul Tahfidz -
Portal Orang Tua - Multi Cabang

------------------------------------------------------------------------

# BR-012 - Development Rule

Setiap fitur baru harus: - Mengikuti AI Constitution. - Mengikuti Coding
Standard. - Mengikuti Business Rules. - Menyertakan validasi. -
Mendukung Mobile First. - Siap dikembangkan pada versi berikutnya tanpa
refactor besar.
