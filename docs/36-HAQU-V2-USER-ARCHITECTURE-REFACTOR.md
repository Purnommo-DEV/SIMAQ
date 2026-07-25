# HAQU V2 User Architecture Cleanup & Halaqoh Member Refactor

## Status

Implemented and regression-tested on 2026-07-23.

This document is the authoritative contract for person identity, User
Management, Halaqoh membership, attendance identity, learning history,
authenticated User access, and the approval side of public
registration. It supersedes the corresponding architecture sections in
documents 34 and 35.

## Architecture Contract

- `users` is the only master data for people in HAQU.
- The UI exposes four roles: Super Administrator, Administrator, Guru,
  and User.
- The stored role code `participant` remains a compatibility value only;
  it is always presented as User.
- A User becomes a Halaqoh member through an active `group_members`
  assignment, not by creating another person record.
- There is no Participant/Peserta domain entity, master module, CRUD,
  controller, service, policy, DataTable, route, filter, view, menu, or
  navigation item.
- `/admin/users` is the only administrative surface for managing people.
- No `/master/peserta` route or compatibility redirect is registered.

## Database Compatibility

Existing data and foreign keys are preserved without a migration:

- `participants` is a compatibility profile table reached through the
  `MemberProfile` model.
- `participant_teacher_user` is mapped through `MemberAccountLink` and
  `MemberTeacherAssignment`.
- `participant_journals` is mapped through `LearningJournal`.
- Existing `participant_id` columns remain the storage contract for
  membership, attendance, learning notes, reports, and permanent
  history.
- Legacy payload aliases may be accepted internally where an already
  deployed client requires them, but new UI workflows use `user_id`.

Compatibility table names are never exposed as a second person master.
They may not be deleted or renamed until a separate, data-safe migration
plan preserves every historical record.

## User Management

- User Management supports all four roles in one responsive,
  server-side DataTable.
- Role chips, role/status filters, and search work together through
  AJAX without a page reload.
- Search covers name, username, email, and profile phone.
- Role badges use the labels Super Administrator, Administrator, Guru,
  and User.
- Creating or updating a User with Role User synchronizes its
  compatibility profile transactionally.
- One active compatibility profile cannot be linked to two User
  accounts.
- Account status is independent from Halaqoh membership and historical
  learning data.

## Kelola Anggota Halaqoh

- Assignment candidates are active Users with Role User and an active
  compatibility profile.
- The UI selects Users directly with multi-select cards.
- Existing active assignments are checked when a Halaqoh is opened.
- Checking or unchecking Users uses the existing membership lifecycle
  and preserves old membership rows.
- New requests send `user_id`; the service resolves the internal
  `participant_id` required by the existing schema.
- Member cards display canonical User identity, username, gender,
  latest learning material, and active Halaqoh data.

## Attendance And Learning Notes

- A meeting loads Users assigned to its Halaqoh.
- Attendance and learning-note screens present User identity.
- Services resolve each assigned User to the compatibility profile
  required by existing attendance and journal foreign keys.
- Learning history remains permanent and belongs to the User.
- An assigned Guru may read the complete history of that User.
- A Guru may update only learning notes that the same Guru owns.
- Existing meeting, attendance, guided workflow, report, and dashboard
  behavior is unchanged.

## Authenticated User Portal

Users with Role User can log in. The authenticated portal routes are:

- `/dashboard`
- `/akun-saya/halaqoh`
- `/akun-saya/jadwal`
- `/akun-saya/riwayat-belajar`
- `/profile`

The portal is ownership-protected and read-only for Halaqoh, schedule,
and learning history. A User without an active Halaqoh assignment sees
the valid empty state and is not considered an active Halaqoh member.
Admin, Guru, report, role, attendance-management, and User Management
surfaces remain unauthorized.

## Public Portal

Public routes remain limited to Home, Schedule, Registration, and FAQ.
Learning history is never public.

Public registration first creates a `pending` row in
`public_registrations`. It does not create a User or membership during
the public request. An authorized administrator approval transaction
creates or reactivates the User with Role User, synchronizes its
compatibility profile, creates the selected Halaqoh assignment, and
records the reviewer audit. Rejection preserves the intake row and
records decision notes.

The public username is unique across Users and intake rows. Halaqoh
choices are filtered by Ikhwan/Akhwat audience and are revalidated in
the service. The existing duplicate guard, validation, CSRF, honeypot,
throttling, and membership rules remain active.

## Regression Contract

Future changes must preserve:

- `users` as the only person master.
- No Participant/Peserta master architecture or route.
- User-based Halaqoh assignment.
- Permanent membership, attendance, learning-note, and report history.
- Existing database table names and foreign keys until a dedicated
  migration is approved.
- Guru assignment visibility and note-ownership authorization.
- User portal ownership and private learning history.
- Existing public portal, authentication, PWA, FAQ, dashboard, and
  report behavior.
- Pending public registration intake and administrator approval audit.
