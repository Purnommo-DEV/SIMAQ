# HAQU V2 Public Portal

## Status

Implemented on 2026-07-15 and aligned with the User-only architecture
on 2026-07-23.

Authenticated User ownership and Halaqoh member architecture are
authoritatively defined in documents 35 and 36.

## Public Route Contract

- `/` - landing page.
- `/jadwal` - active and upcoming Halaqoh schedules.
- `/pendaftaran` - public registration.
- `/faq` - active FAQ list with live search.

There is no public Halaqoh directory and no public learning-history
lookup. Learning history requires an authenticated User account.

## Public Registration

- Registration creates a User with Role User.
- User identity and credentials are stored only in `users`.
- The User compatibility profile and selected Halaqoh membership are
  synchronized in the same database transaction.
- Only active Halaqoh groups can be selected.
- Duplicate identity is rejected before any data is written.
- Public POST requests use Form Request validation, CSRF protection, a
  honeypot field, and route throttling.
- Existing compatibility tables and foreign keys are preserved; no
  schema change is introduced.

## Learning History Security

- Learning history is never exposed through a public route.
- Ownership is resolved from the authenticated User.
- Permanent-history and Guru note-ownership rules remain authoritative.
- No signed-code or phone-based public lookup route is registered.

## Internal Schedule UX

- Jadwal Halaqoh remains available in desktop and mobile internal
  navigation.
- Selecting a Guru filters available Halaqoh options in the browser.
- The submitted schedule payload and backend schedule behavior remain
  unchanged.

## Adaptive UI And PWA

- Public desktop uses a sticky header and full workspace navigation.
- Public mobile uses a compact sticky header and bottom navigation for
  Home, Schedule, Registration, and FAQ.
- Public pages use the Emerald and Gold HAQU visual language and
  responsive card layouts.
- The landing hero uses `public/images/haqu-hero-halaqah.webp`.
- The PWA starts at the public portal and retains offline/install
  infrastructure.
- Only public navigation responses may enter the HTML cache;
  authenticated responses are network-only.

Current verification results are recorded in
`DEVELOPMENT_PROGRESS.md`.
