# HAQU V2 User Architecture Refactor

## Status

Implemented and regression-tested on 2026-07-23.

This document is authoritative for User and Participant master-data management. It extends and supersedes the administrative management portions of `35-HAQU-V2-PARTICIPANT-PORTAL.md`.

## Architecture Contract

- `users` is the single source of truth for identity, account name, credentials, role, and account status.
- Super Administrator, Administrator, Guru, and Peserta are managed from `/admin/users`.
- There is no standalone Master Peserta page, DataTable, or CRUD surface.
- The existing `participants` table is retained only as an operational compatibility profile for `group_members`, attendance, journals, timeline, reports, and public-registration intake.
- A Participant profile is not an independently managed master record. User Management creates or synchronizes it transactionally through `ParticipantAccountService`.
- No migration, database-column change, or data deletion is introduced.
- Existing journals, attendance, membership history, reports, and teacher ownership rules remain unchanged.

## Master Peserta Retirement

- The desktop sidebar, mobile bottom navigation, bottom-sheet menu, global search, and quick actions contain no Master Peserta entry.
- `/master/peserta` is a compatibility redirect to `/admin/users?role=participant`.
- The old Master Peserta DataTable and create/show/update/delete endpoints are no longer registered.
- The old `PesertaController`, CRUD Form Requests, CRUD Blade views, and JavaScript module are removed after all active dependencies were migrated.
- `Participant`, `PesertaService`, `ParticipantPolicy`, and the shared Participant status badge remain because operational modules still require them.
- Reports and Timeline Peserta remain available and are not part of the retired master CRUD.

## User Management

- User Management supports all four system roles from one responsive server-side DataTable.
- Each role has a distinct badge.
- Quick role filters, role/status selectors, and search by name, username, email, and phone work together without a page reload.
- Filters and search remain visible while scrolling.
- The compatibility redirect activates the Peserta role filter from the `role=participant` query string.
- Administrator receives User Management permissions but does not receive Role Management permissions.
- A Peserta User may link an unclaimed historical Participant profile or create a synchronized operational profile.
- One active Participant profile cannot be linked to two Peserta accounts.

## Halaqah Assignment

- New Halaqah assignments are selected from active Users with Role Peserta.
- The existing `group_members.participant_id` payload and database relationship remain unchanged.
- The User-to-Participant link resolves the required operational profile internally.
- Existing active legacy memberships without a Peserta User remain visible so history can be closed safely.
- A legacy profile cannot be assigned to another Halaqah until it is linked through User Management.
- Membership cards render User identity, username, gender, latest learning material, and active Halaqah data directly from the service.
- Membership cards no longer depend on the retired Master Peserta DataTable or per-card timeline AJAX requests.

## Public Registration Compatibility

Public registration keeps its existing workflow and database contract. It creates an intake Participant profile and Halaqah membership without creating credentials. An Administrator later claims that history by creating a User with Role Peserta and selecting the existing profile.

## Regression Contract

Future changes must preserve:

- User Management as the only administrative identity master.
- No standalone Master Peserta CRUD or navigation.
- One active Peserta account per Participant operational profile.
- Account status independent from Participant domain status.
- Permanent attendance, journals, timeline, membership history, and reports.
- Guru ownership rules for learning-note updates.
- Existing Participant login and portal ownership.
- Existing public registration workflow.
- No database structure change for this refactor.
