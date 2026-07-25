<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\LearningJournal;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function foundationData(User $user): array
    {
        return $this->dashboardData($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardData(User $user): array
    {
        return [
            'user' => $user->loadMissing('role'),
            'stats' => $user->isTeacher() ? $this->teacherStats($user) : $this->adminStats($user),
            'todaySchedules' => $this->todaySchedules($user),
            'recentActivities' => $this->recentActivities($user),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function adminStats(User $user): array
    {
        return [
            [
                'label' => 'Guru Aktif',
                'value' => (string) $this->guruAssignmentService->guruUsersQuery()->count(),
                'description' => 'User role Guru aktif',
                'icon' => 'graduation-cap',
            ],
            [
                'label' => 'User Aktif',
                'value' => (string) User::query()
                    ->active()
                    ->whereHas('role', fn (Builder $query) => $query
                        ->where('code', RoleCode::Member->value))
                    ->count(),
                'description' => 'Akun role User aktif',
                'icon' => 'users',
            ],
            [
                'label' => 'Halaqoh Aktif',
                'value' => (string) Group::query()->active()->count(),
                'description' => 'Kelompok halaqoh berjalan',
                'icon' => 'book-open-check',
            ],
            [
                'label' => 'Jadwal Hari Ini',
                'value' => (string) $this->todayScheduleRecords($user)->count(),
                'description' => 'Pertemuan terjadwal',
                'icon' => 'calendar-days',
            ],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function teacherStats(User $user): array
    {
        $groupIds = $this->guruAssignmentService->visibleGroupIds($user);
        $memberProfileIds = $this->guruAssignmentService->visibleMemberProfileIds($user);
        $memberCount = User::query()
            ->active()
            ->whereHas('role', fn (Builder $query) => $query
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $query) => $query
                ->whereIn('participants.id', $memberProfileIds))
            ->count();

        return [
            [
                'label' => 'Halaqoh Diampu',
                'value' => (string) count($groupIds),
                'description' => 'Kelompok aktif',
                'icon' => 'book-open-check',
            ],
            [
                'label' => 'Anggota Aktif',
                'value' => (string) $memberCount,
                'description' => 'User yang diassign',
                'icon' => 'users',
            ],
            [
                'label' => 'Jadwal Hari Ini',
                'value' => (string) $this->todayScheduleRecords($user)->count(),
                'description' => 'Pertemuan terjadwal',
                'icon' => 'calendar-days',
            ],
            [
                'label' => 'Catatan Saya',
                'value' => (string) $this->teacherJournalQuery($user)->count(),
                'description' => 'Catatan belajar',
                'icon' => 'notebook-pen',
            ],
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function todaySchedules(User $user): Collection
    {
        $today = today();

        return $this->todayScheduleRecords($user, $today)
            ->take(6)
            ->map(fn (Schedule $schedule) => [
            'id' => $schedule->id,
            'group_id' => $schedule->group_id,
            'group' => $schedule->group?->name ?? '-',
            'teacher' => $schedule->group?->teacherLabel() ?? '-',
            'time' => $schedule->meeting_time ?: $this->timeRange($schedule->start_time, $schedule->end_time),
            'topic' => $schedule->topic ?: 'Pertemuan Halaqoh',
            'location' => $schedule->location ?: $schedule->group?->location,
            'start_url' => route('dashboard.meetings.start', $schedule),
            'absensi_url' => route('absensi.index', [
                'group_id' => $schedule->group_id,
                'meeting_date' => $today->toDateString(),
            ]),
        ]);
    }

    /**
     * @return Collection<int, Schedule>
     */
    private function todayScheduleRecords(User $user, ?Carbon $today = null): Collection
    {
        $today ??= today();
        $relations = [
            'group:id,teacher_id,teacher_user_id,name,location,status',
            'group.teacher:id,full_name',
            'group.teacherUser:id,name',
        ];
        $visibleGroupIds = $user->isTeacher()
            ? $this->guruAssignmentService->visibleGroupIds($user)
            : null;

        $recurringQuery = Schedule::query()
            ->with($relations)
            ->recurring()
            ->active()
            ->whereHas('group', fn (Builder $query) => $query->active());

        if ($visibleGroupIds !== null) {
            $recurringQuery->whereIn('group_id', $visibleGroupIds === [] ? [0] : $visibleGroupIds);
        }

        $recurring = $recurringQuery
            ->get()
            ->filter(fn (Schedule $schedule) => $schedule->occursOn($today))
            ->sort(function (Schedule $left, Schedule $right) {
                $timeComparison = strcmp(
                    $this->formatTime($left->start_time),
                    $this->formatTime($right->start_time),
                );

                return $timeComparison !== 0 ? $timeComparison : $left->id <=> $right->id;
            })
            ->values();

        $occurrenceQuery = Schedule::query()
            ->with($relations)
            ->occurrences()
            ->active()
            ->whereDate('schedule_date', $today->toDateString())
            ->whereHas('group', fn (Builder $query) => $query->active())
            ->whereNotIn('group_id', $recurring->pluck('group_id')->all());

        if ($visibleGroupIds !== null) {
            $occurrenceQuery->whereIn('group_id', $visibleGroupIds === [] ? [0] : $visibleGroupIds);
        }

        return $recurring
            ->concat($occurrenceQuery->orderBy('start_time')->orderBy('id')->get())
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function recentActivities(User $user): Collection
    {
        $attendanceQuery = AttendanceSession::query()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->latest()
            ->limit(5);

        $journalQuery = LearningJournal::query()
            ->with(['memberProfile:id,full_name', 'memberProfile.accountUsers:id,name', 'group:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->latest()
            ->limit(5);

        if ($user->isTeacher()) {
            $visibleGroupIds = $this->guruAssignmentService->visibleGroupIds($user);
            $visibleMemberProfileIds = $this->guruAssignmentService->visibleMemberProfileIds($user);

            if ($visibleGroupIds === [] && $visibleMemberProfileIds === [] && ! $user->teacher_id) {
                return collect();
            }

            $attendanceQuery->where(function (Builder $query) use ($user, $visibleGroupIds) {
                $query->where('teacher_user_id', $user->id);

                if ($visibleGroupIds !== []) {
                    $query->orWhereIn('group_id', $visibleGroupIds);
                }

                if ($user->teacher_id) {
                    $query->orWhere('teacher_id', $user->teacher_id);
                }
            });

            $journalQuery->whereIn('participant_id', $visibleMemberProfileIds === [] ? [0] : $visibleMemberProfileIds);
        }

        $attendances = $attendanceQuery->get()->toBase()->map(fn (AttendanceSession $attendance) => [
            'type' => 'Absensi',
            'title' => $attendance->topic,
            'meta' => ($attendance->group?->name ?? '-').' - '.($attendance->meeting_date?->format('d/m/Y') ?? '-'),
            'icon' => 'clipboard-check',
            'created_at' => $attendance->created_at,
        ]);

        $journals = $journalQuery->get()->toBase()->map(fn (LearningJournal $journal) => [
            'type' => 'Catatan Belajar',
            'title' => $journal->topic,
            'meta' => ($journal->memberProfile?->accountUsers->first()?->name ?? $journal->memberProfile?->full_name ?? '-')
                .' - '.($journal->journal_date?->format('d/m/Y') ?? '-'),
            'icon' => 'notebook-pen',
            'created_at' => $journal->created_at,
        ]);

        return $attendances
            ->merge($journals)
            ->sortByDesc('created_at')
            ->take(6)
            ->values();
    }

    /**
     * @return Builder<LearningJournal>
     */
    private function teacherJournalQuery(User $user): Builder
    {
        return LearningJournal::query()
            ->where(function (Builder $query) use ($user) {
                $query->where('teacher_user_id', $user->id);

                if ($user->teacher_id) {
                    $query->orWhere('teacher_id', $user->teacher_id);
                }
            });
    }

    private function timeRange(mixed $startTime, mixed $endTime): string
    {
        return $this->formatTime($startTime).' - '.$this->formatTime($endTime);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }
}
