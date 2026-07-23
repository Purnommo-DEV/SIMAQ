# HAQU V2 Public Portal

## Status

Implemented and regression-tested on 2026-07-15, then updated by the authenticated Participant Portal contract on 2026-07-23.

The current public route contract is authoritative below. Participant account architecture and authenticated learning history are defined in `35-HAQU-V2-PARTICIPANT-PORTAL.md`.

## Scope

HAQU V2 extends the existing Halaqoh application with a public portal. The internal HAQU application, authorization model, CRUD contracts, services, relationships, and database schema remain unchanged.

Public portal routes:

- `/` - landing page.
- `/jadwal` - active and upcoming Halaqoh schedules grouped by teacher.
- `/pendaftaran` - public participant registration.
- `/faq` - active FAQ list with live search.

The previous public `/halaqah` directory and `/riwayat-belajar` lookup are retired. Learning history now requires an authenticated User with Role Peserta.

## Public Registration

- Registration uses the existing `participants` and `group_members` architecture.
- Only active Halaqoh groups can be selected.
- Duplicate active participant master data is rejected through the existing participant service.
- Participant creation and membership assignment run in one database transaction.
- Public POST requests use Form Request validation, CSRF protection, a honeypot field, and route throttling.
- No migration or database-column change is introduced.

## Learning History Security

- Learning history is not exposed through a public route.
- A Participant must use an authenticated User account with Role Peserta.
- Ownership authorization maps the authenticated account to exactly one Participant profile.
- Existing permanent-history and teacher-ownership rules remain authoritative.
- The earlier signed-code implementation remains unreachable for backward code preservation and is not part of the public route contract.

## Internal Schedule UX

- Jadwal Halaqoh is available again in desktop and mobile internal navigation.
- The schedule form presents a teacher selector derived from existing Halaqoh assignments.
- Selecting a teacher filters the Halaqoh options in the browser.
- The submitted schedule payload and all backend schedule behavior remain unchanged.

## Adaptive UI And PWA

- Public desktop uses a sticky header and full workspace navigation.
- Public mobile uses a compact sticky header and bottom navigation containing Home, Schedule, Registration, and FAQ.
- All public pages use the Emerald and Gold HAQU visual language and responsive card layouts.
- The landing hero uses `public/images/haqu-hero-halaqah.webp`.
- The PWA starts at the public portal and retains the existing offline/install infrastructure.

## Original Verification Baseline

The following results describe the 2026-07-15 public-portal milestone before the authenticated Participant Portal update:

- Production assets build successfully with Vite.
- All Blade views compile and all 89 application routes register successfully.
- All migrations are applied; no new migration is required.
- Full regression suite: 125 tests, 642 assertions.
- Browser QA: 320, 360, 375, 390, 414, 768, 1024, and 1440 pixels with no horizontal overflow or console errors.

Current verification results are recorded under the HAQU V2 Participant Portal section in `DEVELOPMENT_PROGRESS.md`.
