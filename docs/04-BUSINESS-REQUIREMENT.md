# Business Requirement

## 1. Tujuan

Mendefinisikan proses bisnis HAQU agar implementasi sesuai kebutuhan
operasional Halaqoh.

## 2. Aktor

### Super Administrator

- Mengelola seluruh sistem.

### Administrator

- Mengelola User, role akun, Halaqoh, assignment anggota, dan laporan.

### Guru

- Melihat User yang menjadi anggota Halaqoh yang diampu.
- Mengisi kehadiran per pertemuan.
- Mengisi catatan belajar.
- Melihat riwayat belajar anggota yang berada dalam assignment-nya.
- Mengubah hanya catatan belajar miliknya sendiri.

### User

- Masuk menggunakan akun User.
- Melihat Halaqoh, jadwal, dan riwayat belajar miliknya sendiri.

## 3. Konsep Inti

### User adalah Master Identitas

Semua Super Administrator, Administrator, Guru, dan User dikelola
melalui User Management. Tidak ada master Participant/Peserta terpisah.

Role User tidak otomatis menjadikan akun sebagai anggota Halaqoh.
Keanggotaan dimulai setelah User mendapat assignment aktif pada sebuah
Halaqoh.

Tabel legacy `participants` tetap dipertahankan sebagai penyimpanan
profil kompatibilitas untuk foreign key lama. Aplikasi mengaksesnya
melalui `MemberProfile`; tabel ini bukan entitas bisnis atau master data.

### Riwayat Milik User

Kehadiran dan catatan belajar mengikuti User sepanjang seluruh
keanggotaan Halaqoh. Riwayat tidak boleh hilang saat User berpindah,
menambah, atau mengakhiri keanggotaan.

## 4. Konsep Keanggotaan Halaqoh

User tidak dimiliki oleh Halaqoh. Hubungan User dan Halaqoh disimpan
sebagai keanggotaan.

Setiap keanggotaan memiliki:

- Tanggal bergabung.
- Status aktif/nonaktif.
- Guru pengampu melalui Halaqoh.
- Histori aktivitas.

Satu User dapat memiliki lebih dari satu keanggotaan aktif.

## 5. Dashboard

Guru melihat Halaqoh yang diampu, pertemuan hari ini, jumlah anggota,
dan akses cepat ke alur pertemuan.

Administrator melihat ringkasan User, Guru, Halaqoh, dan data
operasional.

User melihat Halaqoh, jadwal, dan riwayat belajar miliknya.

## 6. Proses Bisnis

### A. Menambah User Halaqoh

1. Administrator membuat User dengan Role User.
2. Sistem menyinkronkan profil kompatibilitas secara transaksional.
3. Administrator memilih User pada Kelola Anggota Halaqoh.
4. Setelah assignment aktif tersimpan, User menjadi anggota Halaqoh.

### B. Mengikuti Lebih dari Satu Halaqoh

User dapat aktif pada beberapa Halaqoh. Setiap keanggotaan dicatat
terpisah dan seluruh riwayat tetap terhubung ke User yang sama.

### C. Kehadiran

1. Guru membuka pertemuan Halaqoh.
2. Sistem memuat User yang memiliki assignment aktif.
3. Guru memberikan status Hadir, Izin, Sakit, atau Alpha.
4. Guru menyimpan kehadiran.

### D. Catatan Belajar

Setelah pertemuan, Guru mencatat tanggal, User, Halaqoh, Guru, materi,
dan catatan belajar. Field kompatibilitas lama boleh tetap disimpan,
tetapi tidak wajib ditampilkan di UI.

### E. Riwayat Belajar

Detail User menampilkan seluruh catatan belajar secara kronologis dari
semua Halaqoh yang pernah diikuti. Riwayat bersifat permanen.

## 7. Hak Akses Catatan

Guru dapat:

- Melihat catatan milik Guru lain untuk User yang berada dalam
  assignment-nya.
- Menambah catatan baru.
- Mengubah catatan miliknya sendiri.

Guru tidak dapat mengubah atau menghapus catatan milik Guru lain.

## 8. Edge Cases

- User mengikuti dua Halaqoh aktif.
- Guru pengampu Halaqoh berubah.
- User keluar dari satu Halaqoh tetapi masih aktif di Halaqoh lain.
- User memiliki Role User tetapi belum mendapat assignment.
- Jadwal Halaqoh berubah.
- Guru menginput catatan melalui perangkat mobile.

## 9. Business Constraints

- CRUD menggunakan AJAX.
- UI mobile first.
- Riwayat tidak boleh dihapus.
- Soft delete hanya digunakan sesuai aturan master dan kompatibilitas.
- Perubahan penting harus audit-ready.

## 10. Acceptance Criteria

- Users menjadi satu-satunya master data orang.
- Tidak ada CRUD atau navigasi Participant/Peserta.
- Anggota Halaqoh dipilih langsung dari Users.
- User dapat bergabung ke beberapa Halaqoh.
- Guru dapat melihat riwayat anggota yang di-assign kepadanya.
- Guru hanya dapat mengubah catatan miliknya sendiri.
- User dapat masuk dan melihat data miliknya.
- Seluruh proses nyaman digunakan melalui perangkat mobile.
