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
        private readonly GuidedMeetingService $guidedMeetingService,
        private readonly IslamicQuoteService $islamicQuoteService,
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
        $today = today();
        $todayRecords = $this->todayScheduleRecords($user, $today);
        $guidedSummaries = $user->isTeacher()
            ? $this->guidedMeetingService->summariesFor($todayRecords, $user, $today)
            : collect();
        // dd($this->todaySchedules($user, $todayRecords, $guidedSummaries, $today));
        return [
            'user' => $user->loadMissing('role'),
            'stats' => $user->isTeacher() ? $this->teacherStats($user) : $this->adminStats($user),
            'todaySchedules' => $this->todaySchedules($user, $todayRecords, $guidedSummaries, $today),
            'recentActivities' => $this->recentActivities($user),
            'dailyQuote' => $this->islamicQuoteService->currentQuote($today),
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
    private function todaySchedules(
        User $user,
        Collection $todayRecords,
        Collection $guidedSummaries,
        Carbon $today,
    ): Collection
    {
        return $todayRecords
            ->take(6)
            ->map(function (Schedule $schedule) use ($user, $guidedSummaries, $today) {
                $source = $schedule->isRecurring()
                    ? $schedule
                    : ($schedule->sourceSchedule ?: $schedule->group?->recurringSchedule);
                $summary = $guidedSummaries->get($schedule->group_id, [
                    'total' => 0,
                    'completed' => 0,
                    'remaining' => 0,
                    'percent' => 0,
                    'status' => 'not_started',
                    'status_label' => 'Terjadwal',
                ]);
                $time = $schedule->meeting_time
                    ?: $source?->meeting_time
                    ?: $this->timeRange(
                        $schedule->start_time ?: $source?->start_time ?: $schedule->group?->start_time,
                        $schedule->end_time ?: $source?->end_time ?: $schedule->group?->end_time,
                    );
                $days = $source?->meetingDayLabels()
                    ?: array_values(array_filter([$schedule->group?->day?->label()]));

                return [
                    'id' => $schedule->id,
                    'group_id' => $schedule->group_id,
                    'group' => $schedule->group?->name ?? '-',
                    'teacher' => $schedule->group?->teacherLabel() ?? '-',
                    'meeting_days' => $days,
                    'time' => $time,
                    'topic' => $schedule->topic ?: $source?->topic ?: 'Pertemuan Halaqoh',
                    'location' => $schedule->location ?: $source?->location ?: $schedule->group?->location,
                    'total_members' => (int) ($summary['total'] ?? 0),
                    'completed_members' => (int) ($summary['completed'] ?? 0),
                    'remaining_members' => (int) ($summary['remaining'] ?? 0),
                    'progress_percent' => (int) ($summary['percent'] ?? 0),
                    'status' => $summary['status'] ?? 'not_started',
                    'status_label' => $summary['status_label'] ?? ($user->isTeacher() ? 'Belum dimulai' : 'Terjadwal'),
                    'start_url' => route('dashboard.meetings.start', $schedule),
                    'absensi_url' => route('absensi.index', [
                        'group_id' => $schedule->group_id,
                        'meeting_date' => $today->toDateString(),
                    ]),
                ];
            });
    }

    /**
     * @return Collection<int, Schedule>
     */
    private function todayScheduleRecords(User $user, ?Carbon $today = null): Collection
    {
        $today ??= today();
        $relations = [
            'group:id,teacher_id,teacher_user_id,name,location,day,start_time,end_time,status',
            'group.teacher:id,full_name',
            'group.teacherUser:id,name',
            'group.recurringSchedule' => fn ($query) => $query->select($this->scheduleColumns()),
            'sourceSchedule' => fn ($query) => $query->select($this->scheduleColumns()),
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
            $recurringQuery->whereIn('schedules.group_id', $visibleGroupIds === [] ? [0] : $visibleGroupIds);
        }

        $activeRecurring = $recurringQuery->get();
        $recurring = $activeRecurring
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
            ->whereDate('schedules.schedule_date', $today->toDateString())
            ->whereHas('group', fn (Builder $query) => $query->active())
            ->whereNotIn('schedules.group_id', $activeRecurring->pluck('group_id')->all());

        if ($visibleGroupIds !== null) {
            $occurrenceQuery->whereIn('schedules.group_id', $visibleGroupIds === [] ? [0] : $visibleGroupIds);
        }

        return $recurring
            ->concat($occurrenceQuery
                ->orderBy('schedules.start_time')
                ->orderBy('schedules.id')
                ->get())
            ->values();
    }

    /**
     * @return list<string>
     */
    private function scheduleColumns(): array
    {
        return [
            'schedules.id',
            'schedules.group_id',
            'schedules.schedule_type',
            'schedules.source_schedule_id',
            'schedules.schedule_date',
            'schedules.meeting_days',
            'schedules.meeting_time',
            'schedules.start_time',
            'schedules.end_time',
            'schedules.location',
            'schedules.topic',
            'schedules.notes',
            'schedules.status',
        ];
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
