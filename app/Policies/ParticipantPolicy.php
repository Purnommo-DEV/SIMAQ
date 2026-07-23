<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;
use App\Services\GuruAssignmentService;
use App\Services\ParticipantAccountService;

class ParticipantPolicy
{
    public function __construct(
        private readonly ParticipantAccountService $participantAccountService,
    ) {}

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Participant $participant): bool
    {
        if ($user->can('timeline.view') && ($user->isSuperAdmin() || $user->isAdmin())) {
            return true;
        }

        return $user->can('timeline.view') && $this->teacherCanViewParticipant($user, $participant);
    }

    public function viewOwn(User $user, Participant $participant): bool
    {
        return $this->participantAccountService->userOwnsParticipant($user, $participant);
    }

    public function viewTimelineAny(User $user): bool
    {
        return $user->can('timeline.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Participant $participant): bool
    {
        return false;
    }

    public function delete(User $user, Participant $participant): bool
    {
        return false;
    }

    public function restore(User $user, Participant $participant): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Participant $participant): bool
    {
        return false;
    }

    private function teacherCanViewParticipant(User $user, Participant $participant): bool
    {
        if (! $user->isTeacher()) {
            return false;
        }

        return app(GuruAssignmentService::class)->participantIsAssignedToUser($participant->id, $user);
    }
}
