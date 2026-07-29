<?php

namespace App\Services;

use App\Models\MemberProfile;
use App\Models\LearningJournal;
use App\Models\User;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LearningHistoryService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
        private readonly MemberAccountService $memberAccountService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,User>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = User::query()
            ->active()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->where('participant_teacher_user.status', UserStatus::Active->value)
                ->where('participants.status', UserStatus::Active->value))
            ->with([
                'role:id,name,code',
                'memberProfiles' => function ($profileQuery) {
                    $today = Carbon::today()->toDateString();

                    $profileQuery
                        ->wherePivot('status', UserStatus::Active->value)
                        ->where('participants.status', UserStatus::Active->value)
                        ->withCount('journals')
                        ->withMax('journals', 'journal_date')
                        ->with([
                            'latestJournal',
                            'memberships' => function ($membershipQuery) use ($today) {
                                $membershipQuery
                                    ->active()
                                    ->whereDate('joined_at', '<=', $today)
                                    ->where(function ($query) use ($today) {
                                        $query->whereNull('left_at')
                                            ->orWhereDate('left_at', '>=', $today);
                                    })
                                    ->whereHas('group', fn ($groupQuery) => $groupQuery->active())
                                    ->with(['group:id,teacher_id,teacher_user_id,name']);
                            },
                        ]);
                },
            ])
            ->select(['id', 'role_id', 'name', 'username', 'email', 'status', 'created_at']);

        $this->applyVisibility($query, $user);

        $recordsTotal = (clone $query)->count();

        $this->applyFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyOrder($query, $payload);

        $length = max(1, min((int) ($payload['length'] ?? 10), 100));
        $start = max(0, (int) ($payload['start'] ?? 0));

        return [
            'draw' => (int) ($payload['draw'] ?? 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $query->skip($start)->take($length)->get(),
        ];
    }

    /**
     * @return Collection<int, LearningJournal>
     */
    public function journalsForMember(User $member): Collection
    {
        $journals = $this->profileFor($member)->journals()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacherUser:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();

        return $this->annotateTimeline($journals);
    }

    /**
     * Annotate an already sorted history collection without persisting any
     * presentation state to the permanent learning record.
     *
     * @param  Collection<int, LearningJournal>  $journals
     * @return Collection<int, LearningJournal>
     */
    public function annotateTimeline(Collection $journals): Collection
    {
        return $journals->values()->map(function (LearningJournal $journal, int $index): LearningJournal {
            $isLatestRecord = $index === 0;

            $journal->setAttribute('timeline_status', $isLatestRecord ? 'current' : 'previous');
            $journal->setAttribute('timeline_status_label', $isLatestRecord ? 'Guru Saat Ini' : 'Riwayat Guru Sebelumnya');
            $journal->setAttribute('is_latest_record', $isLatestRecord);

            return $journal;
        });
    }

    public function profileFor(User $member): MemberProfile
    {
        return $this->memberAccountService->profileFor($member)
            ?? abort(404);
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $memberProfileIds = $this->guruAssignmentService->visibleMemberProfileIds($user);

        if ($memberProfileIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
            ->whereIn('participants.id', $memberProfileIds)
            ->where('participant_teacher_user.status', UserStatus::Active->value));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                        ->where('phone', 'like', "%{$search}%"));
            });
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'name',
            4 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'name';

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
