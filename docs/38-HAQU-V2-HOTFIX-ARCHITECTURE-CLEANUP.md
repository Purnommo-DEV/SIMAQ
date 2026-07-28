# HAQU V2 Hotfix & Architecture Cleanup

## Status

Dokumen ini menggantikan kontrak kutipan sementara pada dokumen 37 dan menjadi sumber kebenaran terbaru untuk hotfix recurring schedule, Daily Quote, serta arsitektur User.

Implementasi dan regression runtime diverifikasi pada 26-27 Juli 2026.
Origin HTTPS Cloudflare sempat aktif dan memungkinkan visual QA Guru serta
portal publik. QA menemukan URL form login masih memakai HTTP di belakang
reverse proxy; trusted proxy kemudian dikonfigurasi dan login HTTPS berhasil.
Origin ngrok pengganti kemudian tersedia dan seluruh halaman Administrator,
User, serta portal publik dapat diuji melalui tab aktif setelah safety
interstitial dilewati oleh User.

## Dedicated Islamic Quote

FAQ dan Kutipan Islami adalah dua domain berbeda.

- FAQ tetap menyimpan pertanyaan dan jawaban publik.
- Kutipan Islami dikelola melalui `Master > Kutipan Islami`.
- Storage khusus adalah `islamic_quotes` dan `islamic_quote_settings`.
- Kategori yang valid: `Al-Qur'an`, `Hadith`, `Atsar`, `Ulama`, dan `Hikmah`.
- Status yang valid: `Aktif` dan `Nonaktif`.
- Mode tampilan yang valid: `random` dan `display_order`.
- Hanya kutipan aktif dengan `published_at` kosong atau sudah lewat yang dapat dipilih.
- Satu kutipan tampil pada dashboard Guru dan dashboard User.
- Landing page dan FAQ publik tidak menampilkan kutipan.
- Fallback wajib adalah `Belum ada kutipan yang tersedia.`
- Data kutipan sementara pada FAQ dipindahkan ke tabel khusus. Row FAQ lama di-soft-delete, bukan dihapus permanen.

CRUD Kutipan Islami memakai Policy, Form Request, Service, route model binding, AJAX, server-side DataTable, soft delete, audit User, search, filter kategori/status, preview, toggle status, dan pengaturan mode.

## Recurring Schedule

Jadwal Halaqoh adalah pola mingguan.

- Administrator memilih Halaqoh, hari pertemuan, waktu pertemuan, dan status.
- Administrator tidak menginput tanggal kalender pada master jadwal.
- Dashboard menentukan pertemuan hari ini dari hari lokal dan master recurring aktif.
- Tombol `Mulai Pertemuan` membuat atau memakai ulang occurrence untuk tanggal hari ini.
- Attendance, learning notes, permanent history, dan report tetap memakai occurrence yang sudah berjalan.

Semua kolom query `schedules` yang dapat masuk ke join, eager-load `ofMany`, atau subquery wajib berkualifikasi, termasuk:

- `schedules.id`;
- `schedules.group_id`;
- `schedules.status`;
- `schedules.schedule_type`;
- `schedules.schedule_date`;
- `schedules.start_time`.

Root cause SQLSTATE `group_id is ambiguous` adalah eager-load `Group::recurringSchedule()` berbasis `ofMany()` yang menggabungkan tabel `schedules` dengan aggregate subquery sementara select dan scope masih memakai nama kolom tanpa prefix. Scope model, relation constraint, eager-load select, filter, subquery, dan ordering kini memakai kolom berkualifikasi.

## User Architecture

`users` adalah satu-satunya active person master.

- Tidak ada Master Peserta, DataTable Peserta, CRUD Peserta, atau menu Peserta aktif.
- Guru adalah User dengan Role Guru.
- Anggota Halaqoh adalah User dengan Role User yang di-assign ke Halaqoh.
- `MemberProfile`, `MemberAccountLink`, `MemberTeacherAssignment`, dan `LearningJournal` adalah adapter storage kompatibilitas.
- Model/table `Teacher` dan route legacy Guru tetap dipertahankan sebagai
  compatibility bridge untuk data operasional lama; surface aktif untuk
  identitas Guru tetap User Management dan assignment selalu memvalidasi
  User dengan Role Guru.
- Tabel `participants`, `participant_teacher_user`, `participant_journals`, dan foreign key `participant_id` tidak diubah atau dihapus.
- Payload kompatibilitas lama dapat tetap membawa alias `participant`, tetapi payload baru mengutamakan `member`.
- UI, message validasi, dan workflow aktif memakai istilah `User` atau `Anggota`.

## Security & Boundaries

- CRUD Kutipan Islami hanya tersedia bagi User dengan permission `quote.*`.
- Guru dan User tidak memerlukan permission CRUD untuk membaca kutipan dashboard.
- FAQ publik hanya membaca data FAQ aktif.
- Landing page tidak menerima data Kutipan Islami.
- Query visibility Guru, attendance, learning history, registration, PWA, dan assignment tidak diubah.
- Forwarded proxy headers hanya dipercaya ketika `TRUSTED_PROXIES`
  dikonfigurasi oleh environment. Default aplikasi tetap tidak mempercayai
  proxy yang tidak dideklarasikan.

## HTTPS Proxy

- Konfigurasi proxy berada di `config/trustedproxy.php`.
- `TRUSTED_PROXIES` menerima daftar IP/CIDR dipisahkan koma atau `*` ketika
  deployment edge memang menjadi satu-satunya jalur masuk.
- Environment QA lokal memakai `127.0.0.1,::1` karena Cloudflare Tunnel
  meneruskan request melalui loopback.
- Konfigurasi ini membuat route, form action, asset URL, redirect, dan cookie
  memakai skema HTTPS yang dikirim reverse proxy tanpa memaksa HTTPS pada
  request lokal biasa.

## Verification Contract

Hotfix selesai hanya setelah:

- migration fresh dan migration existing berhasil;
- route list dan Blade compile berhasil;
- targeted recurring schedule, dashboard, quote, FAQ, registration, guided meeting, attendance, learning history, User, Halaqoh, assignment, report, dan PWA tests lulus;
- full regression lulus;
- Vite production build dan JavaScript syntax check lulus;
- browser QA desktop, tablet, mobile, dan PWA standalone tidak menghasilkan SQL, PHP, JavaScript, console, overflow, atau navigation error.

## Verification Run

- PHP AST parse: 192 file, 0 syntax error.
- JavaScript syntax check: 26 file, 0 syntax error.
- Vite production build: 1.846 module transformed, berhasil.
- Full PHPUnit regression: 148 test, 853 assertion, 0 failure.
- Targeted hotfix regression: 45 test, 309 assertion, 0 failure.
- Authentication dan trusted proxy regression: 6 test, 22 assertion,
  0 failure.
- Migration `2026_07_26_000021` dan `2026_07_26_000022` sudah berjalan pada
  MySQL runtime batch 3.
- Route audit: 99 route; route Master Peserta dan CRUD legacy-nya tidak
  terdaftar.
- Migration status: seluruh 22 migration berstatus `Ran`.
- HTTP smoke authenticated/public: public portal, FAQ, jadwal,
  pendaftaran, login, dashboard, absensi, jadwal operasional, jurnal,
  riwayat, dan boundary 403 terverifikasi.
- Setelah perbaikan terakhir tidak ada error baru pada `laravel.log`.
- Permission runtime di-backfill melalui `PermissionSeeder`; role Super Admin
  terverifikasi memiliki 47 permission termasuk seluruh `quote.*`.
- `git diff --check`: berhasil setelah pencatatan hasil QA.
- Blade cache dan syntax `public/sw.js`: berhasil.
- In-app browser QA Guru berhasil pada Dashboard, Absensi, Catatan Belajar,
  Riwayat Belajar, FAQ, serta portal publik `/`, `/jadwal`, `/pendaftaran`,
  dan `/faq`.
- Responsive matrix pada `320x800`, `360x800`, `390x844`, `414x896`,
  `768x1024`, `1024x768`, dan `1440x900` tidak menemukan horizontal
  overflow atau console error.
- Mobile memakai header dan bottom navigation tanpa desktop sidebar/toggle.
  Bottom sheet Menu dan Aksi Cepat berhasil dibuka, dikunci dari body scroll,
  serta ditutup melalui tombol, backdrop, dan ESC.
- Desktop sidebar collapse/expand stabil pada 288px/88px dan offset header
  selalu mengikuti lebar sidebar.
- Dashboard Guru menampilkan fallback kutipan yang benar; landing, jadwal,
  pendaftaran, dan FAQ publik tidak menampilkan Kutipan Islami.
- PWA manifest tersedia dan offline fallback `HAQU Offline` berhasil
  dirender pada 390px tanpa overflow atau console error; tombol `Coba Lagi`
  melakukan reload sesuai kondisi jaringan.
- In-app browser QA Administrator lulus pada User, Registration, Halaqoh,
  Membership, Kutipan Islami, Jadwal, Laporan, Role, dan FAQ pada desktop
  serta mobile. Halaman Kutipan Islami juga lulus uji filter, DataTable, dan
  modal tambah tanpa menyimpan data.
- In-app browser QA User lulus pada Dashboard, Halaqoh Saya, Jadwal Saya,
  Riwayat Belajar, dan Profile pada desktop serta mobile. User juga tetap
  menerima boundary `403` saat membuka User Management.

## Remaining Verification

- PWA display mode standalone belum dapat diemulasikan oleh in-app browser.
  Manifest, `display: standalone`, start URL, scope, icon, dan offline
  fallback sudah terverifikasi; `matchMedia('(display-mode: standalone)')`
  bernilai false karena QA berjalan di tab browser biasa. Verifikasi terakhir
  memerlukan instalasi PWA pada browser/device yang mendukung standalone.
- Origin ngrok `https://cabdriver-rake-preaching.ngrok-free.dev` lulus HTTP
  200, cookie Secure, PHP 8.3, form action HTTPS, dan browser QA setelah User
  menerima safety interstitial secara manual.
