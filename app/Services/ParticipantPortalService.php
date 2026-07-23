<?php

namespace App\Services;

use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantJournal;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ParticipantPortalService
{
    public function __construct(
        private readonly ParticipantAccountService $participantAccountService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(User $user, ?Participant $participant = null): array
    {
        $participant ??= $this->profileFor($user);
        $memberships = $this->activeMemberships($participant);
        $groupIds = $memberships->pluck('group_id')->all();

        return [
            'user' => $user->loadMissing('role'),
            'participant' => $participant,
            'memberships' => $memberships,
            'todaySchedules' => $this->scheduleQuery($groupIds)
                ->whereDate('schedule_date', today()->toDateString())
                ->orderBy('start_time')
                ->get(),
            'recentHistory' => $this->historyQuery($participant)
                ->limit(5)
                ->get(),
            'historyCount' => $this->historyQuery($participant)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function halaqohData(User $user, ?Participant $participant = null): array
    {
        $participant ??= $this->profileFor($user);

        return [
            'participant' => $participant,
            'memberships' => $this->activeMemberships($participant),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduleData(User $user, ?Participant $participant = null): array
    {
        $participant ??= $this->profileFor($user);
        $memberships = $this->activeMemberships($participant);

        return [
            'participant' => $participant,
            'memberships' => $memberships,
            'schedules' => $this->scheduleQuery($memberships->pluck('group_id')->all())
                ->orderByDesc('schedule_date')
                ->orderBy('start_time')
                ->get(),
        ];
    }

    /**
     * @return array{participant:Participant,history:LengthAwarePaginator<ParticipantJournal>}
     */
    public function historyData(User $user, ?Participant $participant = null): array
    {
        $participant ??= $this->profileFor($user);

        return [
            'participant' => $participant,
            'history' => $this->historyQuery($participant)->paginate(20),
        ];
    }

    public function profileFor(User $user): Participant
    {
        $participant = $this->participantAccountService->profileFor($user);

        if ($participant) {
            return $participant;
        }

        throw (new ModelNotFoundException)->setModel(Participant::class);
    }

    /**
     * @return Collection<int, GroupMember>
     */
    private function activeMemberships(Participant $participant): Collection
    {
        return GroupMember::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name,day,start_time,end_time,location,status',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->active()
            ->where('participant_id', $participant->id)
            ->whereHas('group', fn (Builder $query) => $query->active())
            ->latest('joined_at')
            ->get();
    }

    /**
     * @param  array<int, int>  $groupIds
     * @return Builder<Schedule>
     */
    private function scheduleQuery(array $groupIds): Builder
    {
        return Schedule::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name,location',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->active()
            ->whereIn('group_id', $groupIds === [] ? [0] : $groupIds);
    }

    /**
     * @return Builder<ParticipantJournal>
     */
    private function historyQuery(Participant $participant): Builder
    {
        return ParticipantJournal::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->where('participant_id', $participant->id)
            ->orderByDesc('journal_date')
            ->orderByDesc('id');
    }
}
