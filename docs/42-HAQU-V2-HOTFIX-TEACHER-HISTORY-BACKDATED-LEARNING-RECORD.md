# HAQU V2 Teacher History Simplification & Backdated Learning Record

## Scope

Hotfix ini menyederhanakan akses Guru ke riwayat belajar dan melengkapi form
catatan belajar dengan tanggal pertemuan historis. Route, database structure,
CRUD Administrator, ownership policy, dan Guided Meeting tetap dipertahankan.

## Teacher Navigation

- `Halaqoh Saya` menjadi satu-satunya pintu navigasi Guru untuk kartu anggota,
  riwayat belajar, dan pencatatan baru.
- Link standalone `Riwayat Belajar` di sidebar dan bottom sheet Guru dihapus.
- Route global `learning-history.*` tetap tersedia untuk Administrator dan
  compatibility; tidak ada route atau controller yang dihapus.

## Backdated Learning Record

- Form catatan menampilkan `Tanggal Pertemuan` di atas `Materi Hari Ini`.
- Nilai default Guru adalah tanggal lokal hari ini.
- Guru dapat memilih hari ini atau tanggal sebelumnya.
- Input browser memiliki batas maksimum hari ini dan helper:
  `Pilih tanggal pertemuan apabila catatan diinput setelah kegiatan berlangsung.`
- Form Request dan Service menolak tanggal masa depan untuk Guru.
- Eligibility membership tetap dihitung berdasarkan tanggal catatan sehingga
  anggota yang memang aktif pada tanggal historis dapat dipilih.

## Meeting Compatibility

Penyimpanan catatan tetap memakai `JurnalPembinaanService` dan tidak membuat
Meeting baru. Meeting/occurrence existing tidak disentuh atau diduplikasi;
relasi operasional tetap mengikuti `group_id` dan `journal_date` yang sudah
digunakan oleh sistem.

## Verification

- Targeted Learning History dan Jurnal: 23 tests, 160 assertions, passed.
- Full Laravel regression: 151 tests, 904 assertions, passed.
- Production Vite build: 1,846 modules transformed, passed. Existing chunk
  size warning tetap non-blocking.
- PHP/JavaScript syntax, Blade cache, route audit, migration status, dan
  `git diff --check` passed. Seluruh 22 migration berstatus `Ran`.
- Browser QA passed pada Halaqoh Saya, form catatan, mobile menu, desktop
  sidebar, serta breakpoint 320, 390, 768, 1024, dan 1440 px.
- Browser console aplikasi tidak memiliki error atau warning; manifest PWA
  tetap tersedia. Standalone display mode tidak diemulasikan oleh tab QA.

## Status

HOTFIX COMPLETED. Tidak ada remaining issue pada scope milestone ini.
