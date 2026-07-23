<?php

namespace App\Services;

use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\LearningJournal;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MemberPortalService
{
    public function __construct(
        private readonly MemberAccountService $memberAccountService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(User $user, ?MemberProfile $memberProfile = null): array
    {
        $memberProfile ??= $this->profileFor($user);
        $memberships = $this->activeMemberships($memberProfile);
        $groupIds = $memberships->pluck('group_id')->all();

        return [
            'user' => $user->loadMissing('role'),
            'memberProfile' => $memberProfile,
            'memberships' => $memberships,
            'todaySchedules' => $this->scheduleQuery($groupIds)
                ->whereDate('schedule_date', today()->toDateString())
                ->orderBy('start_time')
                ->get(),
            'recentHistory' => $this->historyQuery($memberProfile)
                ->limit(5)
                ->get(),
            'historyCount' => $this->historyQuery($memberProfile)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function halaqohData(User $user, ?MemberProfile $memberProfile = null): array
    {
        $memberProfile ??= $this->profileFor($user);

        return [
            'memberProfile' => $memberProfile,
            'memberships' => $this->activeMemberships($memberProfile),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduleData(User $user, ?MemberProfile $memberProfile = null): array
    {
        $memberProfile ??= $this->profileFor($user);
        $memberships = $this->activeMemberships($memberProfile);

        return [
            'memberProfile' => $memberProfile,
            'memberships' => $memberships,
            'schedules' => $this->scheduleQuery($memberships->pluck('group_id')->all())
                ->orderByDesc('schedule_date')
                ->orderBy('start_time')
                ->get(),
        ];
    }

    /**
     * @return array{memberProfile:MemberProfile,history:LengthAwarePaginator<LearningJournal>}
     */
    public function historyData(User $user, ?MemberProfile $memberProfile = null): array
    {
        $memberProfile ??= $this->profileFor($user);

        return [
            'memberProfile' => $memberProfile,
            'history' => $this->historyQuery($memberProfile)->paginate(20),
        ];
    }

    public function profileFor(User $user): MemberProfile
    {
        $memberProfile = $this->memberAccountService->profileFor($user);

        if ($memberProfile) {
            return $memberProfile;
        }

        throw (new ModelNotFoundException)->setModel(MemberProfile::class);
    }

    /**
     * @return Collection<int, GroupMember>
     */
    private function activeMemberships(MemberProfile $memberProfile): Collection
    {
        return GroupMember::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name,day,start_time,end_time,location,status',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->active()
            ->where('participant_id', $memberProfile->id)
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
     * @return Builder<LearningJournal>
     */
    private function historyQuery(MemberProfile $memberProfile): Builder
    {
        return LearningJournal::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->where('participant_id', $memberProfile->id)
            ->orderByDesc('journal_date')
            ->orderByDesc('id');
    }
}
