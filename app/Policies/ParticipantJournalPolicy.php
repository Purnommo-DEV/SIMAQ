<?php

namespace App\Policies;

use App\Models\ParticipantJournal;
use App\Models\User;
use App\Services\GuruAssignmentService;

class ParticipantJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('jurnal.view');
    }

    public function view(User $user, ParticipantJournal $participantJournal): bool
    {
        if (! $user->can('jurnal.view')) {
            return false;
        }

        return ! $user->isTeacher()
            || $this->teacherCanViewParticipant($user, $participantJournal->participant_id);
    }

    public function create(User $user): bool
    {
        return $user->can('jurnal.create');
    }

    public function update(User $user, ParticipantJournal $participantJournal): bool
    {
        return $user->can('jurnal.update')
            && (! $user->isTeacher() || $this->teacherOwnsJournal($user, $participantJournal));
    }

    public function delete(User $user, ParticipantJournal $participantJournal): bool
    {
        return false;
    }

    public function restore(User $user, ParticipantJournal $participantJournal): bool
    {
        return false;
    }

    public function forceDelete(User $user, ParticipantJournal $participantJournal): bool
    {
        return false;
    }

    private function teacherCanViewParticipant(User $user, int $participantId): bool
    {
        if (! $user->isTeacher()) {
            return false;
        }

        return app(GuruAssignmentService::class)->participantIsAssignedToUser($participantId, $user);
    }

    private function teacherOwnsJournal(User $user, ParticipantJournal $participantJournal): bool
    {
        if ($participantJournal->teacher_user_id) {
            return $participantJournal->teacher_user_id === $user->id;
        }

        return $participantJournal->teacher_id !== null && $user->managesTeacher($participantJournal->teacher_id);
    }
}
