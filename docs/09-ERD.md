# Entity Relationship Design (ERD)

## Purpose

Dokumen ini menjelaskan relasi aktif HAQU dan pemetaan compatibility
foreign key yang harus dipertahankan.

## Entity Overview

```text
Role 1 ---- N User
User 1 ---- 0..1 MemberProfile (compatibility)
User N ---- N Group through GroupMember + MemberProfile adapter
Group 1 ---- N Schedule
Schedule recurring master 1 ---- N generated occurrence
Group 1 ---- N AttendanceSession
AttendanceSession 1 ---- N AttendanceDetail
User 1 ---- N LearningJournal through MemberProfile adapter
Guru User 1 ---- N Group / LearningJournal
PublicRegistration N ---- 1 Group
PublicRegistration 0..1 ---- 1 User after approval
```

## Relationship Detail

### User to MemberProfile

Cardinality: one User Role User to at most one active compatibility
profile.

The active link is stored in `participant_teacher_user` and mapped by
`MemberAccountLink`. User remains the identity master;
`MemberProfile` is only the target required by legacy foreign keys.

### User to Groups

Business cardinality: many-to-many.

Storage path:

```text
users
  -> participant_teacher_user
  -> participants
  -> group_members
  -> groups
```

New assignments select a User and resolve compatibility
`participant_id` internally.

### Guru User to Groups

One Guru can teach multiple Groups. V1 keeps one primary Guru per Group.
`teacher_user_id` is the active User reference; legacy `teacher_id`
remains for compatibility.

### Groups to Attendance Sessions

One Group has many meeting sessions.

### Recurring Schedule To Occurrence

A recurring Schedule is a weekly master with one or more meeting days.
When the assigned Guru starts a meeting, the service creates one
occurrence for the current date and stores the master id in
`source_schedule_id`. The unique source/date contract makes the action
idempotent and preserves old occurrence rows.

### Public Registration To User

Public registration is an intake record, not a person master. A
pending row points to its selected Group and has no User. Administrator
approval creates or reactivates one User Role User and records `user_id`
along with reviewer and decision timestamps. Rejection keeps the row
for audit.

### Attendance Sessions to Attendance Details

One meeting has many attendance rows, each representing an assigned
User through compatibility `participant_id`.

### User to Learning Journals

One User can own many permanent learning notes through its
`MemberProfile`.

### Guru User to Learning Journals

One Guru can own many learning notes. A Guru may update only notes
owned by that same Guru.

## Relationship Rules

- ER-001: User has no direct `group_id`.
- ER-002: Membership uses `group_members`.
- ER-003: A journal retains compatibility `participant_id`,
  `teacher_id`, `group_id`, and active `teacher_user_id`.
- ER-004: Attendance retains `attendance_session_id` and compatibility
  `participant_id`.
- ER-005: User learning history aggregates all matching
  `participant_journals`.
- ER-006: New assignments select User Role User and resolve
  `participant_id` through the active account link.
- ER-007: No Participant/Peserta master entity may be introduced over
  compatibility tables.
- ER-008: Public registration must reach User and membership only
  through the administrator approval transaction.

## Delete Strategy

- Programs and Groups use restrictive deletion while referenced.
- Users, compatibility profiles, memberships, attendance, and learning
  history must not be hard-deleted when historical dependencies exist.
- Deactivation closes access or lifecycle state without erasing
  history.

## Future Extension

The User, Group, membership, attendance, and learning-history relations
remain reusable for TPA, Tahfidz, Madrasah Diniyah, and Multi Cabang.
