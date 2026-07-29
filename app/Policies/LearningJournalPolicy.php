<?php

namespace App\Policies;

use App\Models\LearningJournal;
use App\Models\User;
use App\Services\GuruAssignmentService;

class LearningJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('jurnal.view');
    }

    public function view(User $user, LearningJournal $learningJournal): bool
    {
        if (! $user->can('jurnal.view')) {
            return false;
        }

        return ! $user->isTeacher()
            || $this->teacherCanViewMember($user, $learningJournal->participant_id);
    }

    public function create(User $user): bool
    {
        return $user->can('jurnal.create');
    }

    public function update(User $user, LearningJournal $learningJournal): bool
    {
        if (! $user->can('jurnal.update')) {
            return false;
        }

        if (! $user->isTeacher()) {
            return true;
        }

        return $this->teacherCanViewMember($user, $learningJournal->participant_id)
            && $this->teacherOwnsJournal($user, $learningJournal);
    }

    public function delete(User $user, LearningJournal $learningJournal): bool
    {
        if (! $user->can('jurnal.delete')) {
            return false;
        }

        if (! $user->isTeacher()) {
            return true;
        }

        return $this->teacherCanViewMember($user, $learningJournal->participant_id)
            && $this->teacherOwnsJournal($user, $learningJournal);
    }

    public function restore(User $user, LearningJournal $learningJournal): bool
    {
        return false;
    }

    public function forceDelete(User $user, LearningJournal $learningJournal): bool
    {
        return false;
    }

    private function teacherCanViewMember(User $user, int $memberProfileId): bool
    {
        if (! $user->isTeacher()) {
            return false;
        }

        return app(GuruAssignmentService::class)->memberProfileIsAssignedToUser($memberProfileId, $user);
    }

    private function teacherOwnsJournal(User $user, LearningJournal $learningJournal): bool
    {
        if ($learningJournal->teacher_user_id) {
            return $learningJournal->teacher_user_id === $user->id;
        }

        return $learningJournal->teacher_id !== null && $user->managesTeacher($learningJournal->teacher_id);
    }
}
