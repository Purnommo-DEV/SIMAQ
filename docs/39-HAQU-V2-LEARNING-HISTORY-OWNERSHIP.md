# HAQU V2 Learning History Ownership

## Status

Implemented and regression-tested on 2026-07-28. The continuity action
clarification is recorded in `40-HAQU-V2-LEARNING-HISTORY-CONTINUITY.md`.

Dokumen ini menjadi kontrak arsitektur terbaru untuk riwayat belajar.

## Ownership Contract

- Satu User memiliki satu riwayat belajar permanen.
- Storage tetap menggunakan `participant_journals.participant_id` sebagai
  foreign key kompatibilitas menuju profil operasional User.
- Guru hanya menambahkan catatan baru untuk User yang sedang diassign pada
  Halaqoh yang dapat diaksesnya.
- History tidak dipisah berdasarkan Guru atau Halaqoh dan tidak diduplikasi
  ketika User berpindah Guru.

## Visibility And Authorization

- Guru dapat membuka seluruh history User yang sedang diassign kepadanya,
  termasuk catatan dari Guru lain.
- Guru hanya dapat mengubah catatan miliknya sendiri melalui Policy dan
  workflow catatan belajar yang sudah ada.
- Catatan Guru lain ditampilkan sebagai `Read Only`.
- User hanya dapat membuka portal miliknya sendiri; portal history bersifat
  read-only.
- Administrator dapat melihat dan mengubah seluruh catatan sesuai permission.
- Penghapusan record mengikuti kontrak continuity terbaru: Guru hanya dapat
  menghapus record miliknya sendiri dengan permission `jurnal.delete`,
  sementara Administrator dapat mengelola seluruh record sesuai permission.

## Timeline Presentation

- Endpoint history mengembalikan record terbaru lebih dahulu.
- Record terbaru diberi `Guru Saat Ini` dan record berikutnya diberi
  `Riwayat Guru Sebelumnya` tanpa menyimpan field presentation ke database.
- Payload history menyertakan `timeline_status`, `timeline_status_label`,
  `is_latest_record`, `can_update`, `can_delete`, dan `is_read_only`.
- Guided Meeting, modal Learning History, dan portal User memakai indikator
  yang sama.
- Edit dari timeline hanya tersedia untuk catatan yang dimiliki Guru yang
  sedang login dan mengarah ke CRUD catatan belajar existing.

## Compatibility

- Tidak ada migration, tabel, kolom, foreign key, route, atau workflow lama
  yang dihapus.
- `next_target` tetap dipertahankan sebagai compatibility data walaupun tidak
  dirender pada UI history aktif.
- Attendance, Guided Meeting, Reports, Dashboard, PWA, dan FAQ tetap memakai
  kontrak yang sama.

## Verification

- Targeted Learning History, Member Portal, dan Jurnal regression: 24 tests,
  151 assertions, passed.
- Full Laravel regression: 148 tests, 862 assertions, passed.
- Vite production build: 1,846 modules transformed, passed.
- Blade cache, PHP syntax, JavaScript syntax, service-worker syntax, dan
  `git diff --check`: passed.
- Responsive and PWA checks remain covered by the previous hotfix contract;
  standalone PWA installation still requires a real installed browser mode.
- Live browser verification on the HTTPS QA origin passed for the history
  page at desktop and 390px mobile viewport without console errors or
  horizontal overflow.
