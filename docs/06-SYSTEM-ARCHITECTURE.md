# System Architecture

## Purpose

Dokumen ini mendefinisikan arsitektur teknis HAQU agar konsisten, mudah
dipelihara, dan future-ready.

## High Level Architecture

```text
Browser
  -> Route / Middleware
  -> Form Request
  -> Controller
  -> Service
  -> Eloquent Model
  -> MySQL
  -> JSON / Blade response
```

## Application Layers

### Presentation Layer

- Blade
- Tailwind CSS
- jQuery
- AJAX
- DataTables
- SweetAlert2
- Toastr

### Application Layer

- Controllers
- Form Requests
- Policies

### Business Layer

- Services
- Helpers
- Enums

### Data Layer

- Eloquent Models
- MySQL

## Responsibilities

Controllers mengatur request dan response, memanggil Service, serta
tidak berisi business logic.

Services memiliki seluruh business logic, dapat digunakan ulang, dapat
diuji, dan tidak mengetahui detail UI.

Models mendefinisikan relasi, cast, scope, serta accessor/mutator
sederhana. Business logic kompleks tidak ditempatkan di Model.

Form Requests memiliki validation. Policies memiliki authorization.

## Identity And Membership Architecture

- `User` adalah satu-satunya model master identitas dan autentikasi.
- Role UI terdiri dari Super Administrator, Administrator, Guru, dan
  User.
- Halaqoh member adalah User dengan assignment aktif pada
  `group_members`.
- Tidak ada Participant/Peserta domain module.
- `MemberProfile` adalah adapter internal ke tabel legacy
  `participants`, bukan master data.
- `MemberAccountLink` dan `MemberTeacherAssignment` memetakan relasi
  kompatibilitas pada `participant_teacher_user`.
- `LearningJournal` memetakan tabel legacy `participant_journals`.
- Services menyelesaikan User ke adapter kompatibilitas sebelum menulis
  foreign key lama.

## Authorization

Policy digunakan untuk view, create, update, dan delete. Guru hanya
dapat mengubah catatan belajar miliknya dan hanya dapat membaca anggota
dalam assignment-nya.

## Frontend Pattern

- Mobile first.
- AJAX untuk CRUD.
- Server-side DataTables pada desktop.
- Card view pada mobile.
- Blade dipisah menjadi reusable partial/component.
- JavaScript dipisah per modul.

## Error Handling And Logging

- Gunakan exception handling.
- Tampilkan pesan yang aman dan ramah.
- Log error dan perubahan operasional penting.
- Jangan mengekspos detail internal atau compatibility identifiers ke
  pengguna.

## Module Strategy

Core modules:

- User Management
- Halaqoh
- Kelola Anggota Halaqoh
- Jadwal
- Pertemuan dan Kehadiran
- Catatan Belajar
- Riwayat Belajar
- Dashboard
- Laporan
- FAQ

Future modules: TPA, Tahfidz, Portal Orang Tua, dan Multi Cabang.

## Design Principles

- Clean architecture.
- Low coupling.
- High cohesion.
- Modular.
- Maintainable.
- Reusable.
- Responsive.
- Future-ready.

## AI Instruction

AI tidak boleh memindahkan business logic ke Controller, menulis
JavaScript panjang di Blade, menghidupkan kembali Participant/Peserta
sebagai master, atau membuat implementasi Halaqoh yang menghambat modul
berikutnya.
