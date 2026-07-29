# HAQU V2 Teacher Experience Simplification

## Scope

Milestone ini menyederhanakan pengalaman Guru pada workflow pertemuan Halaqoh. Perubahan berada pada orchestration UI, endpoint AJAX, dan presentation data yang sudah tersedia. Tidak ada tabel, kolom, model domain, atau history permanen yang dihapus.

## Dashboard Guru

Dashboard Guru menampilkan:

- greeting Islami;
- jadwal pertemuan hari ini yang memang terlihat oleh User Guru;
- Halaqoh, hari, waktu, Guru, materi/judul, jumlah anggota, status, dan progress;
- tombol `Mulai Pertemuan`;
- empty state yang ramah ketika tidak ada jadwal;
- satu kutipan Islami aktif dari master data khusus.

Status pertemuan dihitung dari catatan sesi hari itu:

- `Belum dimulai`: belum ada anggota yang selesai;
- `Berlangsung`: sebagian anggota selesai;
- `Selesai`: seluruh anggota yang di-assign selesai;
- `Belum ada anggota`: tidak ada anggota aktif yang terlihat Guru.

Progress tidak disimpan sebagai status baru. Nilai total, selesai, tersisa, dan persentase dihitung ulang dari assignment aktif, detail absensi, dan catatan Guru pada tanggal pertemuan.

Query progress memakai assignment Guru aktif dan fallback kepemilikan Halaqoh legacy yang sama dengan visibility workspace. Angka dashboard dan daftar anggota karena itu memakai cakupan anggota yang konsisten.

## Guided Meeting Workspace

Guru membuka satu workspace dari jadwal hari ini. Workspace menyediakan:

1. daftar anggota yang terlihat Guru;
2. detail satu anggota;
3. status `Hadir`, `Izin`, `Sakit`, atau `Alpha`;
4. `Materi Hari Ini` dan `Catatan Guru` untuk anggota hadir;
5. `Alasan Tidak Hadir` untuk anggota selain hadir;
6. riwayat belajar read-only di bawah form.

Satu aksi simpan memanggil service orchestration yang memakai `AbsensiService` dan `JurnalPembinaanService` di dalam transaksi. Anggota yang belum diproses tidak ditulis sebagai hadir secara otomatis. Setelah berhasil, UI memilih anggota berikutnya; anggota terakhir menampilkan `Selesaikan Pertemuan`.

Catatan belajar Guru yang sudah ada pada tanggal dan anggota yang sama dapat diperbarui oleh Guru pemiliknya sesuai policy yang sudah berjalan. Field historis yang tidak ditampilkan, termasuk `next_target`, tetap dipertahankan. Catatan Guru lain tetap read-only. Penghapusan hanya tersedia untuk record milik Guru yang sedang login dan permission yang sesuai; history tidak dihapus saat assignment berubah.

View Guru tidak merender DataTable, filter, dan modal CRUD absensi lama. Seluruh komponen tersebut tetap tersedia pada view Administrator agar kontrak operasional dan audit lama tidak berubah.

Saat sesi absensi lama diperbarui melalui guided workspace, detail legacy yang tidak lagi mempunyai akun User aktif tetap diteruskan tanpa perubahan. Facade tidak menghapus row kehadiran historis yang tidak sedang diedit.

## Riwayat Belajar

Riwayat dimuat melalui endpoint history yang sudah memiliki policy assignment. UI guided mengurutkan terbaru lebih dulu dan mengelompokkan catatan berdasarkan Guru. Setiap catatan hanya menampilkan:

- hari dan tanggal;
- Guru;
- materi;
- catatan Guru.

Payload menambahkan tanggal ISO untuk kebutuhan presentasi tanggal lokal tanpa mengubah payload lama yang masih dipakai modul lain.

## Kutipan Islami

Kutipan tidak memakai FAQ. Master `Kutipan Islami` memiliki model, service, policy, Form Request, controller, AJAX CRUD, server-side DataTable, dan storage khusus:

- `islamic_quotes` menyimpan judul opsional, teks kutipan, referensi, kategori, status, urutan, waktu publikasi, audit User, dan soft delete;
- `islamic_quote_settings` menyimpan mode pemilihan `random` atau `display_order`;
- Administrator dapat menambah, melihat preview, mengubah, menghapus, mengaktifkan, menonaktifkan, mencari, dan memfilter kutipan;
- Guru dan User hanya membaca satu kutipan aktif pada dashboard;
- landing page dan FAQ publik tidak memuat kutipan;
- jika tidak ada kutipan aktif, dashboard menampilkan `Belum ada kutipan yang tersedia.`;
- data sementara kategori `Kutipan Harian` dipindahkan secara aman ke storage khusus dan row FAQ lamanya hanya di-soft-delete.

## Compatibility Contract

- Route, controller, service, model, policy, migration, dan CRUD operasional lama tetap dipertahankan.
- Endpoint guided hanya menjadi facade UX untuk service absensi dan catatan yang sudah ada.
- Guided request hanya menerima Halaqoh aktif dan tetap tunduk pada permission serta assignment Guru.
- `participant_journals`, `attendance_sessions`, `attendance_details`, assignment, dan laporan tetap memakai kontrak database yang sama.
- Identifier `participant_id` tetap menjadi nama foreign key kompatibilitas; UI dan kode aktif memakai istilah User/Anggota.
- Migration Kutipan Islami hanya menambah storage khusus dan tidak mengubah tabel operasional Halaqoh.
- Admin tetap memiliki view DataTable dan CRUD operasional.
- Registry Lucide mencakup seluruh ikon yang dipakai app shell dan guided workspace sehingga tidak ada placeholder ikon kosong.
- Modul di luar Halaqoh tidak dikembangkan dalam milestone ini.

## Verification

Wajib dijalankan pada runtime PHP 8.3+:

- `php artisan migrate --force`;
- `php artisan view:cache`;
- `php artisan route:list --except-vendor`;
- targeted Guided Meeting, Dashboard, Kutipan Islami, FAQ, Attendance, Learning History, Public Portal, dan authorization tests;
- full regression suite;
- Vite production build dan JavaScript syntax check;
- browser QA pada desktop, tablet, dan mobile tanpa horizontal overflow.
