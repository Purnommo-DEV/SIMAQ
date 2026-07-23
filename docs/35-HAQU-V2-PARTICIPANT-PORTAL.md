# HAQU V2 Participant Portal And User Management

## Status

Implemented and regression-tested on 2026-07-23. This document supersedes the public learning-history and public Halaqah directory portions of `34-HAQU-V2-PUBLIC-PORTAL.md`.

The administrative User master, retired Master Peserta surface, and User-based Halaqah assignment are superseded by `36-HAQU-V2-USER-ARCHITECTURE-REFACTOR.md`.

## Scope

HAQU V2 adds authenticated Participant access and extends User Management without changing the database structure, existing teacher workflow, guided meeting workflow, attendance, journal ownership, permanent learning history, reports, or existing CRUD contracts.

Supported account roles:

- Super Administrator
- Administrator
- Guru
- Peserta

## Account Architecture

- `users` is the single source of truth for identity, login accounts, credentials, roles, and account status.
- `participants` remains an internal operational compatibility profile used by Halaqah membership, attendance, journals, timeline, and reports; it has no standalone master UI.
- A Peserta account is linked to one Participant profile through the existing `participant_teacher_user` table.
- `ParticipantAccountLink` provides a semantic model for the account link without introducing a migration or another authentication table.
- Active Peserta account links are distinguished by the linked User's Peserta role and the pivot's active status.
- Existing Guru assignment rows remain available to the Guru assignment architecture and are never deleted during a role transition.
- Account activation or deactivation affects login access only. It does not deactivate the Participant domain profile, Halaqah membership, journals, or history.
- A Participant profile cannot have more than one active Peserta account.
- Account/profile creation and role transitions run in a database transaction.

## User Management

User Management remains under `/admin/users` and provides:

- Avatar or name initial.
- User name and account identity.
- Unique role badge colors for Super Administrator, Administrator, Guru, and Peserta.
- User status.
- Guru or Peserta phone number.
- Created date.
- Existing policy-aware actions.
- Quick AJAX role filters.
- Combined server-side search by name, username, email, role, and account phone.
- Sticky filter and search controls.

For Role Peserta, the form can link an active Participant profile that does not yet have an account, or create a new Participant profile from the account data. Duplicate account links are rejected server-side and the entire transaction is rolled back.

The previous Master Peserta CRUD is retired. `/master/peserta` redirects to the Peserta-filtered User Management page for bookmark compatibility.

## Participant Access

Participant routes require authentication and ownership authorization:

- `/dashboard` - participant dashboard.
- `/peserta/halaqah-saya` - active Halaqah membership and assigned Guru.
- `/peserta/jadwal-saya` - schedules from the participant's active Halaqah.
- `/peserta/riwayat-belajar` - all permanent learning history belonging to the participant.
- `/profile` - own account profile.

Participant learning history:

- Is read-only.
- Is filtered by the authenticated Participant profile.
- Includes records from every Guru.
- Is ordered newest first.
- Displays day and full date, Guru, lesson material, and teacher notes.
- Does not expose score or next target.

Participants do not receive permissions for teacher pages, attendance management, journal CRUD, reports, settings, role management, or user management.

## Halaqah Assignment

The existing Halaqah membership CRUD and `group_members` relationship remain authoritative.

- New assignment candidates are active Users with Role Peserta; the linked Participant profile is resolved internally for the existing `group_members.participant_id` contract.
- Existing active legacy memberships remain visible so administrators can manage or close them without losing history.
- Assignment still uses the existing membership service, policy, AJAX endpoints, and transaction behavior.

## Public Portal

The current public portal contains only:

- `/` - Home.
- `/jadwal` - public schedule.
- `/pendaftaran` - public registration.
- `/faq` - public FAQ.

The public Halaqah directory and public learning-history lookup are retired. Learning history is available only after Participant authentication.

Public registration remains an intake workflow using the existing Participant and Halaqah membership services. An administrator can later link that Participant profile when creating the Peserta User account.

## Adaptive UI And PWA

- Desktop uses the existing sticky header and collapsible sidebar.
- Mobile uses the existing sticky header, bottom navigation, and bottom-sheet menu.
- Participant navigation exposes only Beranda, Halaqah, Jadwal, Riwayat, Profile, and public FAQ.
- Participant pages use responsive card layouts and do not render desktop data tables.
- The existing manifest, service worker, offline handling, and install experience remain active.
- Only public navigation responses are stored in the PWA HTML cache. Authenticated Participant, Guru, and Administrator pages are network-only with the offline fallback.

## Regression Contract

Any future change must preserve:

- One active Peserta account per Participant profile.
- Account status independent from Participant domain status.
- Permanent journals and complete Participant history.
- Guru ownership rules for journal editing.
- Existing Admin and Guru permissions and workflows.
- Existing reports, attendance, FAQ, PWA, and authentication behavior.
- No public learning-history route.

Verification results are recorded in `DEVELOPMENT_PROGRESS.md`.
