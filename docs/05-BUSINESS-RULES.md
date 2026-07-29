# Business Rules

Dokumen ini berisi aturan bisnis yang wajib dipatuhi pada seluruh
implementasi HAQU.

## BR-001 - User adalah Satu-satunya Master Orang

Semua akun Super Administrator, Administrator, Guru, dan User dikelola
melalui User Management.

Implikasi:

- Tidak ada Participant/Peserta sebagai entitas bisnis atau master data.
- Tidak ada CRUD, route, menu, atau DataTable Participant/Peserta.
- Profil pada tabel `participants` hanya proyeksi kompatibilitas internal
  yang dipetakan oleh `MemberProfile`.
- Identitas tidak boleh diduplikasi untuk memenuhi foreign key lama.

## BR-002 - Keanggotaan Berdasarkan Assignment

User dengan Role User menjadi anggota Halaqoh hanya setelah memiliki
assignment aktif di `group_members`.

Satu User dapat menjadi anggota lebih dari satu Halaqoh secara
bersamaan. Relasi tidak boleh disimpan langsung pada `users`.

## BR-003 - Riwayat Belajar Permanen

Seluruh catatan belajar merupakan histori milik User yang berkelanjutan
lintas perpindahan Guru dan Halaqoh. Record tidak boleh hilang secara
otomatis saat assignment berubah. Penghapusan eksplisit hanya boleh
dilakukan oleh pemilik record atau Administrator melalui Policy.

Riwayat tidak boleh hilang ketika User keluar dari Halaqoh, pindah
Halaqoh, berganti Guru, atau saat akun dinonaktifkan.

## BR-004 - Kepemilikan Catatan

Guru hanya boleh mengubah catatan yang dibuatnya sendiri.

- Lihat catatan sendiri: Ya.
- Lihat catatan Guru lain untuk anggota yang di-assign: Ya.
- Ubah catatan Guru lain: Tidak.
- Hapus catatan Guru lain: Tidak.
- Hapus catatan sendiri dengan permission: Ya.

## BR-005 - Kehadiran

Kehadiran dicatat per pertemuan untuk Users yang memiliki assignment
aktif pada Halaqoh tersebut.

Status: Hadir, Izin, Sakit, dan Alpha.

## BR-006 - Hak Akses Berbasis Role

- Administrator melihat data sesuai permission administrasinya.
- Guru hanya melihat Halaqoh dan anggota dalam assignment-nya.
- User hanya melihat Halaqoh, jadwal, profil, dan riwayat miliknya.

## BR-007 - Responsive

Seluruh halaman wajib mobile first dan tidak boleh memiliki horizontal
scrolling pada 320px, 360px, 375px, 390px, 414px, 768px, 1024px, dan
1440px.

## BR-008 - AJAX

Semua CRUD menggunakan AJAX dengan response konsisten:

```json
{"success": true, "message": "", "data": {}}
```

```json
{"success": false, "message": "", "errors": {}}
```

## BR-009 - Data Lifecycle

Master data menggunakan soft delete sesuai kebutuhan. Kehadiran,
keanggotaan historis, dan catatan belajar tidak boleh dihapus
sembarangan; catatan belajar hanya dapat dihapus oleh owner atau
Administrator sesuai Policy dan permission.

## BR-010 - Audit Ready

Seluruh perubahan penting harus mudah ditambahkan ke Audit Log pada
versi berikutnya.

## BR-011 - Future Compatibility

Implementasi Halaqoh tidak boleh menghambat modul TPA, Tahfidz, Portal
Orang Tua, atau Multi Cabang.

## BR-012 - Development Rule

Setiap fitur harus mengikuti AI Constitution, coding standard, business
rules, Form Request validation, Policy authorization, Service layer,
mobile-first UI, dan testing standard.
