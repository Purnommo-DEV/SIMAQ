# HAQU V2 Learning History Continuity

## Status

Implemented on 2026-07-28. This document supersedes the presentation and
record-action details in `39-HAQU-V2-LEARNING-HISTORY-OWNERSHIP.md` while
preserving the User ownership and compatibility storage contract.

## Ownership

- One User has one continuous learning timeline.
- `participant_journals.participant_id` remains the compatibility foreign
  key for the User's operational profile.
- Records are never split by Teacher, Halaqoh, or meeting.
- Reassigning a User to another Teacher does not duplicate or migrate old
  records.

## Current Assignment Visibility

- A Teacher can open only Users currently assigned to that Teacher through
  an active, date-valid assignment or active membership in the Teacher's
  Halaqoh.
- Assignment dates and end dates are evaluated against the current local
  date.
- A previous Teacher loses access after the assignment and membership are
  closed.
- The newly assigned Teacher immediately sees the complete timeline,
  including records written by previous Teachers.
- Administrators retain full access according to permission.

## Record Ownership

- A Teacher can create learning records for currently assigned Users.
- A Teacher can edit only records whose `teacher_user_id` belongs to that
  Teacher. Legacy records fall back to the mapped `teacher_id` bridge.
- A Teacher can delete only their own records and must have
  `jurnal.delete` permission.
- An Administrator with the existing journal permission can manage all
  records.
- A record written by another Teacher is always read-only in the UI and is
  rejected by Policy for update and delete.
- Continuity means records survive Teacher reassignment; an explicit delete
  by the record owner or authorized Administrator follows the latest access
  contract.

## Timeline UX

- History is returned newest first.
- The latest record is highlighted as `Progress Terbaru`.
- Every record shows day/date, Teacher, lesson, Teacher notes, and the
  ownership badge/action state.
- Own records expose Edit and Hapus.
- Other Teachers' records expose Read Only.
- The same ownership actions are available from Learning History, Catatan
  Belajar, and Guided Meeting. User Portal history remains read-only.

## Compatibility

- No migration, table, column, route, or existing write workflow changed.
- Existing CRUD endpoints are used through Policy and Service.
- Legacy `participant_*` storage names remain compatibility details and are
  not exposed as a second person master.

## Verification

- Targeted Learning History, Jurnal, and User Portal regression: 26 tests,
  172 assertions, passed.
- Full Laravel regression: 150 tests, 883 assertions, passed.
- Production Vite build: 1,846 modules transformed, passed.
- PHP/JavaScript syntax, Blade cache, route audit, migration status, and
  `git diff --check` passed; all 22 migrations are `Ran`.
- HTTPS browser QA passed on desktop and 390px mobile for the history page,
  timeline modal, ownership actions, no horizontal overflow, and no console
  errors.
