# HAQU V2 User Portal And User Management

## Status

Implemented on 2026-07-23 and subsequently aligned with the User-only
architecture.

The filename is retained for milestone chronology. The current
architecture is defined by
`36-HAQU-V2-USER-ARCHITECTURE-REFACTOR.md`; any older
Participant/Peserta terminology in milestone history is not an active
domain contract.

## Scope

HAQU provides authenticated access for Users while preserving the
existing teacher workflow, guided meeting workflow, attendance,
learning-note ownership, permanent history, reports, and database
schema.

Supported UI roles:

- Super Administrator
- Administrator
- Guru
- User

## User Portal

Authenticated Users with Role User receive:

- `/dashboard` - personal learning dashboard.
- `/akun-saya/halaqoh` - active Halaqoh assignments and Guru.
- `/akun-saya/jadwal` - schedules from active Halaqoh assignments.
- `/akun-saya/riwayat-belajar` - complete permanent learning history.
- `/profile` - own account profile.

Learning history is read-only, ownership-scoped, newest-first, and
displays date, Guru, learning material, and teacher notes. Score and
next target are not exposed.

Users do not receive permissions for teacher pages, attendance
management, learning-note CRUD, reports, settings, role management, or
User Management.

## Identity And Compatibility

- `users` is the only source of identity, credentials, roles, and
  account status.
- `MemberProfile` maps the existing `participants` table only to satisfy
  historical foreign keys.
- `MemberAccountLink` maps the active User/profile association.
- There is no independently managed profile or Participant master.
- Deactivating an account does not delete Halaqoh membership,
  attendance, learning notes, or history.
- Synchronization and role transitions run in a database transaction.

## Halaqoh Assignment

- Candidates are active Users with Role User.
- New UI requests use `user_id`.
- The membership service resolves the compatibility profile internally
  and preserves the existing `group_members.participant_id` database
  contract.
- Existing history remains visible and is never replaced by a duplicate
  person record.

## Adaptive UI And PWA

- Desktop uses the sticky header and collapsible sidebar.
- Mobile uses the sticky header, bottom navigation, and bottom-sheet
  menu.
- User navigation exposes only Beranda, Halaqoh, Jadwal, Riwayat,
  Profile, and public FAQ.
- Authenticated HTML remains network-only in the PWA strategy so private
  account data is not persisted between sessions.

Verification results are recorded in `DEVELOPMENT_PROGRESS.md`.
