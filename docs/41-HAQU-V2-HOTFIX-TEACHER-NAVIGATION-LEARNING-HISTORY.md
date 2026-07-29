# HAQU V2 Teacher Navigation & Learning History Hotfix

## Scope

Hotfix ini memperbaiki konsistensi navigasi Guru dan presentation Guided
Meeting/Learning History. Business workflow, route, policy, migration,
database structure, dan write flow tetap dipertahankan.

## Teacher Navigation

- Desktop sidebar menampilkan Dashboard dan Pertemuan.
- Desktop sidebar juga menyediakan Halaqoh Saya, Jadwal Saya, dan Riwayat
  Belajar melalui section Pembelajaran.
- Mobile bottom navigation memakai Dashboard, Pertemuan, dan Menu.
- Bottom sheet Menu Guru menyediakan Jadwal Saya, Riwayat Belajar, Halaqoh
  Saya, FAQ, Profile & Pengaturan, dan Logout sesuai permission yang ada.
- Layout yang sama dipakai pada browser biasa dan PWA standalone.

## Guided Meeting Labels

- UI Guru memakai `Pertemuan` sebagai label halaman dan browser title.
- Label stepper, focus banner, dashboard copy, dan subtitle guided workflow
  tidak lagi menampilkan `Absensi` sebagai nama halaman.
- Identifier internal seperti route `absensi.*`, data attribute, controller,
  service, dan storage tetap tidak berubah.
- UI Administrator legacy tetap mempertahankan label operasional Absensi.

## Learning History

- Server-side visibility tetap memakai assignment Guru aktif yang sudah ada.
- Daftar Guru menampilkan avatar fallback, nama, username, Halaqoh aktif,
  gender, materi terakhir, tanggal belajar terakhir, dan aksi Riwayat.
- Timeline tetap memuat seluruh history User lintas Guru; record Guru lain
  tetap read-only dan record milik Guru dapat dikelola sesuai Policy.
- Mobile DataTable memakai card renderer existing tanpa horizontal table flow.

## Root Cause & Fix

- Menu Guru sebelumnya hanya berisi Pertemuan, FAQ, dan Profile sehingga
  Riwayat Belajar tidak dapat dijangkau dari navigasi Guru. Menu desktop dan
  bottom sheet sekarang memakai item Guru yang lengkap.
- View guided memakai section title `Absensi` dari view legacy. Title,
  page-title, stepper, focus copy, dan dashboard copy sekarang memakai
  `Pertemuan` pada workflow Guru.
- Kartu peserta belum menerima Halaqoh aktif dan materi terakhir. Presentation
  query menambahkan eager load relasi existing tanpa mengubah write behavior.
- Constrained eager load pada relasi `latestJournal` sempat menyebabkan
  `ambiguous column name: participant_id` pada SQLite. Select constraint
  dihapus dan relasi `ofMany` existing dipakai apa adanya, sehingga query
  aman pada test runtime dan tidak mengubah data.

## Verification

- Targeted Learning History dan Absensi: 20 tests, 130 assertions, passed.
- Full Laravel regression: 150 tests, 894 assertions, passed.
- Production Vite build: 1,846 modules transformed, passed. Existing chunk
  size warning tetap non-blocking.
- PHP syntax, JavaScript syntax, Blade cache, route audit, migration status,
  dan `git diff --check` passed. Seluruh 22 migration berstatus `Ran`.
- Browser QA Guru melalui HTTPS passed pada Dashboard, Guided Meeting,
  Learning History, mobile menu, dan desktop sidebar.
- Responsive QA passed pada 320, 390, 768, 1024, dan 1440 px: sidebar hanya
  tampil pada desktop, bottom navigation/card view hanya pada mobile/tablet,
  tabel desktop tampil penuh, dan tidak ada horizontal overflow.
- Browser console pada halaman yang diuji tidak memiliki error atau warning.

## Status

HOTFIX COMPLETED. Tidak ada remaining issue pada scope milestone ini.
