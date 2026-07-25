# HAQU V2 Public Portal, Recurring Schedule, And Registration

## Status

Implemented on 2026-07-25. This document is the current contract for
the public website, recurring Halaqoh schedule, PWA install experience,
and public registration intake.

Authenticated identity and membership rules remain authoritative in
documents 35 and 36.

## Scope

This milestone covers only:

- recurring weekly Halaqoh schedules;
- official public landing page;
- PWA installation and offline shell;
- public registration intake;
- preparation for User login after administrator approval.

TPA, Tahfidz, portal orang tua, mobile-specific backend, API, raport,
penilaian, and multi-cabang remain outside the V1 scope.

## Public Route Contract

- `/` - official HAQU landing page.
- `/jadwal` - all active Halaqoh cards.
- `/pendaftaran` - public registration form.
- `/faq` - active FAQ vertical list with live search.

Public routes never expose internal dashboard, statistics, attendance,
learning history, or administrative data. The landing hero contains one
primary `Daftar Sekarang` action and no internal login action.

## Recurring Master Schedule

The administrator creates one recurring master per Halaqoh with:

- Halaqoh;
- User with Role Guru;
- one or more `meeting_days`;
- free-text `meeting_time`;
- status.

The administrator does not enter a calendar date for a recurring
master. A teacher starts a scheduled meeting from the dashboard. The
service then creates or reuses one occurrence for the current local
date. Occurrences are idempotent and retain the source master through
`source_schedule_id`.

The legacy schedule contract remains readable:

- old rows become `schedule_type=occurrence`;
- `schedule_date`, `start_time`, `end_time`, location, topic, notes,
  and status remain available to attendance and reporting;
- groups without a recurring master remain visible through the legacy
  occurrence fallback.

Migration `2026_07_25_000018_add_recurring_fields_to_schedules_table`
adds `schedule_type`, `source_schedule_id`, `meeting_days`, and
`meeting_time`, and makes `schedule_date` nullable for masters.

## Public Landing Page

The official landing page contains:

- HAQU hero;
- `Platform Pembelajaran Al-Qur'an`;
- Masjid Ummuh identity;
- About HAQU;
- every active Halaqoh exactly once;
- active FAQ list;
- registration CTA.

Each Halaqoh card displays its name, assigned Guru, all meeting days
inside the same card, meeting time, and status. Multiple days never
create duplicate cards.

Only active Halaqoh records in the Halaqoh program are public. Public
learning history, internal statistics, internal dashboard content, and
the old program section are not public.

## Public Registration

The form accepts:

- full name;
- username;
- gender;
- phone;
- optional address;
- optional birth date;
- Halaqoh;
- optional notes;
- consent to operational data processing.

Username is normalized to lowercase, restricted to safe ASCII
characters, checked against both Users and intake records, and checked
again during submission. The browser provides debounced availability
feedback, but the server remains authoritative.

The Halaqoh selector is empty until gender is selected. Male users see
only Ikhwan Halaqoh; female users see only Akhwat Halaqoh. The service
revalidates this relation and the Halaqoh program before writing.

### Intake And Approval

Public submission creates one immutable-audit row in
`public_registrations` with status `pending`. It does not create a
login account or membership immediately.

An authorized administrator reviews the intake. Approval runs one
transaction that:

1. creates or reactivates a User with Role User;
2. synchronizes the compatibility profile required by legacy foreign
   keys;
3. assigns the User to the selected Halaqoh;
4. records reviewer, review time, and User id;
5. changes intake status to `approved`.

Rejection changes only the intake status and decision audit fields.
The intake row is never deleted. A processed intake cannot be approved
or rejected a second time.

The administrative queue uses `user.view`, `user.create`,
`user.activate`, and `user.update` permissions through
`PublicRegistrationPolicy`. Existing User Management remains the
single person-management surface.

Migration `2026_07_25_000020_create_public_registrations_table` stores
the intake and review audit. Migration
`2026_07_25_000019_add_audience_gender_to_groups_table` stores the
explicit Halaqoh audience category while retaining name-based fallback
for older data.

## Privacy And Security

- Public history lookup is not registered.
- CSRF, Form Request validation, honeypot rejection, and route
  throttling remain active.
- Duplicate username and duplicate identity checks happen server-side
  inside the relevant transaction.
- Public payloads contain only active Halaqoh presentation data.
- Approval and rejection are policy-protected and audit logged.

## PWA And Offline Experience

The public shell provides:

- manifest with standalone display and safe-area metadata;
- native `beforeinstallprompt` handling where supported;
- a visible install entry point;
- Android and iPhone fallback instructions;
- installed/standalone detection that hides the install control;
- service-worker registration;
- public navigation cache and offline fallback;
- network-only behavior for authenticated HTML.

The cache version is refreshed whenever the public release contract
changes. PWA installation never changes application business logic.

## Responsive Contract

Public desktop uses a sticky header and horizontal navigation. Public
mobile uses a compact sticky header, bottom navigation, touch-friendly
controls, safe-area padding, and stacked Halaqoh cards. No public table
or internal dashboard markup is rendered on the landing page.

## Regression Contract

Future changes must preserve:

- recurring master plus generated occurrence semantics;
- one public card per active Halaqoh;
- gender-filtered Halaqoh choices;
- pending intake before administrator approval;
- Users as the only active identity master;
- private permanent learning history;
- existing attendance, meeting, report, and membership behavior;
- backward compatibility for legacy schedule rows and foreign keys.
