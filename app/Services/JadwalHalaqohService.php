<?php

namespace App\Services;

use App\Enums\LearningDay;
use App\Enums\ProgramCode;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class JadwalHalaqohService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Schedule>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = Schedule::query()
            ->with([
                'group:id,teacher_id,teacher_user_id,name,location',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->select([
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
                'schedules.status',
                'schedules.created_at',
            ]);

        $recurringGroupIds = Schedule::query()
            ->recurring()
            ->select('schedules.group_id');

        $query->where(function (Builder $query) use ($recurringGroupIds) {
            $query
                ->where('schedules.schedule_type', ScheduleType::Recurring->value)
                ->orWhere(function (Builder $query) use ($recurringGroupIds) {
                    $query
                        ->where('schedules.schedule_type', ScheduleType::Occurrence->value)
                        ->whereNotIn('schedules.group_id', $recurringGroupIds);
                });
        });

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
     * @return Collection<int, Group>
     */
    public function groupsForFilter(User $user): Collection
    {
        $query = Group::query()
            ->with(['teacher:id,full_name', 'teacherUser:id,name'])
            ->active()
            ->whereHas('program', fn (Builder $query) => $query
                ->where('code', ProgramCode::Halaqoh->value))
            ->orderBy('name');

        if ($user->isTeacher()) {
            $groupIds = $this->guruAssignmentService->visibleGroupIds($user);

            if ($groupIds === []) {
                return collect();
            }

            $query->whereIn('id', $groupIds);
        }

        return $query->get([
            'id',
            'teacher_id',
            'teacher_user_id',
            'name',
            'location',
            'day',
            'start_time',
            'end_time',
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    public function teacherOptions(): Collection
    {
        return $this->guruAssignmentService->guruUsers();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Schedule
    {
        if ($this->isRecurringData($data)) {
            return $this->storeRecurring($data);
        }

        $data['schedule_type'] = ScheduleType::Occurrence->value;
        $this->ensureScheduleSlotIsUnique($data);

        $schedule = Schedule::query()->create($data);

        Log::info('Tambah Jadwal Halaqoh.', [
            'schedule_id' => $schedule->id,
            'group_id' => $schedule->group_id,
            'schedule_date' => $schedule->schedule_date?->toDateString(),
        ]);

        return $schedule->loadMissing('group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Schedule $schedule, array $data): Schedule
    {
        if ($schedule->isRecurring() || $this->isRecurringData($data)) {
            return $this->updateRecurring($schedule, $data);
        }

        $data['schedule_type'] = ScheduleType::Occurrence->value;
        $this->ensureScheduleSlotIsUnique($data, $schedule);

        $schedule->update($data);

        Log::info('Ubah Jadwal Halaqoh.', [
            'schedule_id' => $schedule->id,
            'group_id' => $schedule->group_id,
            'schedule_date' => $schedule->schedule_date?->toDateString(),
        ]);

        return $schedule->refresh()->loadMissing('group.teacher', 'group.teacherUser');
    }

    public function startMeeting(Schedule $schedule, User $user): Schedule
    {
        $schedule->loadMissing('group.teacher', 'group.teacherUser');
        $today = today();

        if ($schedule->isRecurring()) {
            if (
                $schedule->status !== UserStatus::Active
                || $schedule->group?->status !== UserStatus::Active
                || ! $schedule->occursOn($today)
            ) {
                throw ValidationException::withMessages([
                    'schedule' => 'Jadwal ini tidak aktif untuk hari ini.',
                ]);
            }
        } elseif (
            $schedule->status !== UserStatus::Active
            || ! $schedule->schedule_date?->isSameDay($today)
        ) {
            throw ValidationException::withMessages([
                'schedule' => 'Pertemuan hanya dapat dimulai pada tanggal jadwal.',
            ]);
        }

        if (! $schedule->group || ! $this->guruAssignmentService->userCanAccessGroup($user, $schedule->group)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke halaqoh ini.');
        }

        if (! $schedule->isRecurring()) {
            return $schedule;
        }

        return DB::transaction(function () use ($schedule, $today) {
            $master = Schedule::query()
                ->with(['group.teacher', 'group.teacherUser'])
                ->lockForUpdate()
                ->findOrFail($schedule->id);

            if (
                $master->status !== UserStatus::Active
                || $master->group?->status !== UserStatus::Active
                || ! $master->occursOn($today)
            ) {
                throw ValidationException::withMessages([
                    'schedule' => 'Jadwal ini tidak aktif untuk hari ini.',
                ]);
            }

            $existing = Schedule::query()
                ->occurrences()
                ->where('schedules.group_id', $master->group_id)
                ->whereDate('schedules.schedule_date', $today)
                ->where('schedules.source_schedule_id', $master->id)
                ->orderBy('schedules.id')
                ->first();

            $existing ??= Schedule::query()
                ->occurrences()
                ->where('schedules.group_id', $master->group_id)
                ->whereDate('schedules.schedule_date', $today)
                ->whereNull('schedules.source_schedule_id')
                ->orderBy('schedules.id')
                ->first();

            if ($existing) {
                $existing->update([
                    'source_schedule_id' => $existing->source_schedule_id ?? $master->id,
                    'status' => UserStatus::Active->value,
                ]);

                if ($existing->wasChanged()) {
                    $existing->refresh();
                }

                return $existing->loadMissing('group.teacher', 'group.teacherUser');
            }

            $occurrence = Schedule::query()->create([
                'group_id' => $master->group_id,
                'schedule_type' => ScheduleType::Occurrence->value,
                'source_schedule_id' => $master->id,
                'schedule_date' => $today->toDateString(),
                'meeting_days' => null,
                'meeting_time' => null,
                'start_time' => $this->formatTime($master->start_time),
                'end_time' => $this->formatTime($master->end_time),
                'location' => $master->location ?: $master->group?->location,
                'topic' => null,
                'notes' => null,
                'status' => UserStatus::Active->value,
            ]);

            Log::info('Generate tanggal pertemuan dari jadwal mingguan.', [
                'source_schedule_id' => $master->id,
                'schedule_id' => $occurrence->id,
                'group_id' => $occurrence->group_id,
                'schedule_date' => $today->toDateString(),
            ]);

            return $occurrence->loadMissing('group.teacher', 'group.teacherUser');
        });
    }

    public function destroy(Schedule $schedule): Schedule
    {
        $schedule->update([
            'status' => UserStatus::Inactive->value,
        ]);

        if ($schedule->isRecurring()) {
            $schedule->refresh();
            $this->synchronizeGeneratedOccurrences($schedule, []);
        }

        Log::info('Nonaktifkan Jadwal Halaqoh.', [
            'schedule_id' => $schedule->id,
            'group_id' => $schedule->group_id,
            'schedule_date' => $schedule->schedule_date?->toDateString(),
        ]);

        return $schedule->refresh()->loadMissing('group.teacher', 'group.teacherUser');
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $groupIds = $this->guruAssignmentService->visibleGroupIds($user);

        if ($groupIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('schedules.group_id', $groupIds);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('schedules.topic', 'like', "%{$search}%")
                    ->orWhere('schedules.meeting_time', 'like', "%{$search}%")
                    ->orWhere('schedules.location', 'like', "%{$search}%")
                    ->orWhereHas('group', fn (Builder $query) => $query->where('groups.name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacherUser', fn (Builder $query) => $query->where('users.name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacher', fn (Builder $query) => $query->where('teachers.full_name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('schedules.group_id', (int) $groupId);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('schedules.status', $status);
        }

        $dateFrom = $payload['date_from'] ?? null;

        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->where(function (Builder $query) use ($dateFrom) {
                $query->where('schedules.schedule_type', ScheduleType::Recurring->value)
                    ->orWhereDate('schedules.schedule_date', '>=', $dateFrom);
            });
        }

        $dateTo = $payload['date_to'] ?? null;

        if (is_string($dateTo) && $dateTo !== '') {
            $query->where(function (Builder $query) use ($dateTo) {
                $query->where('schedules.schedule_type', ScheduleType::Recurring->value)
                    ->orWhereDate('schedules.schedule_date', '<=', $dateTo);
            });
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'schedules.group_id',
            4 => 'schedules.meeting_time',
            5 => 'schedules.status',
            6 => 'schedules.created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'schedules.group_id';

        $query
            ->orderBy($column, $direction)
            ->orderBy('schedules.start_time')
            ->orderBy('schedules.id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureScheduleSlotIsUnique(array $data, ?Schedule $currentSchedule = null): void
    {
        if (($data['status'] ?? null) !== UserStatus::Active->value) {
            return;
        }

        $query = Schedule::query()
            ->active()
            ->where('schedules.group_id', $data['group_id'])
            ->whereDate('schedules.schedule_date', $data['schedule_date'])
            ->where('schedules.start_time', $data['start_time']);

        if ($currentSchedule) {
            $query->whereKeyNot($currentSchedule->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'schedule_date' => 'Jadwal aktif pada halaqoh, tanggal, dan jam mulai tersebut sudah ada.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function storeRecurring(array $data): Schedule
    {
        return DB::transaction(function () use ($data) {
            $normalized = $this->normalizeRecurringData($data);
            $this->ensureRecurringScheduleIsUnique($normalized);

            $schedule = Schedule::query()->create($normalized);

            Log::info('Tambah Master Jadwal Mingguan.', [
                'schedule_id' => $schedule->id,
                'group_id' => $schedule->group_id,
                'meeting_days' => $schedule->meeting_days,
            ]);

            return $schedule->loadMissing('group.teacher', 'group.teacherUser');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateRecurring(Schedule $schedule, array $data): Schedule
    {
        return DB::transaction(function () use ($schedule, $data) {
            $previousGroupId = (int) $schedule->group_id;
            $normalized = $this->normalizeRecurringData($data);
            $this->ensureRecurringScheduleIsUnique($normalized, $schedule);

            $schedule->update($normalized);
            $schedule->refresh();
            if ($previousGroupId !== (int) $schedule->group_id) {
                $this->synchronizeGeneratedOccurrences($schedule, [], $previousGroupId);
            }
            $this->synchronizeGeneratedOccurrences(
                $schedule,
                $schedule->status === UserStatus::Active ? ($schedule->meeting_days ?? []) : [],
            );

            Log::info('Ubah Master Jadwal Mingguan.', [
                'schedule_id' => $schedule->id,
                'group_id' => $schedule->group_id,
                'meeting_days' => $schedule->meeting_days,
            ]);

            return $schedule->refresh()->loadMissing('group.teacher', 'group.teacherUser');
        });
    }

    /**
     * Keep current and future generated rows aligned with the active master.
     * Past occurrences remain untouched so attendance and learning history
     * stay available for reporting.
     *
     * @param  list<string>  $meetingDays
     */
    private function synchronizeGeneratedOccurrences(
        Schedule $master,
        array $meetingDays,
        ?int $groupId = null,
    ): void
    {
        $allowedDays = array_fill_keys($meetingDays, true);
        $occurrences = Schedule::query()
            ->occurrences()
            ->where('schedules.group_id', $groupId ?? $master->group_id)
            ->where(function (Builder $query) use ($master) {
                $query
                    ->where('schedules.source_schedule_id', $master->id)
                    ->orWhereNull('schedules.source_schedule_id');
            })
            ->whereDate('schedules.schedule_date', '>=', today()->toDateString())
            ->get([
                'schedules.id',
                'schedules.schedule_date',
                'schedules.status',
            ]);

        foreach ($occurrences as $occurrence) {
            $day = $occurrence->schedule_date?->format('l');
            $isAllowed = $day !== null && isset($allowedDays[strtolower($day)]);
            $status = $isAllowed && $master->status === UserStatus::Active
                ? UserStatus::Active
                : UserStatus::Inactive;

            if ($occurrence->status !== $status) {
                $occurrence->update(['status' => $status->value]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeRecurringData(array $data): array
    {
        $group = Group::query()
            ->active()
            ->whereHas('program', fn (Builder $query) => $query
                ->where('code', ProgramCode::Halaqoh->value))
            ->lockForUpdate()
            ->findOrFail($data['group_id']);
        $teacher = User::query()
            ->active()
            ->findOrFail($data['teacher_user_id']);

        if (! $teacher->isTeacher()) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Guru harus menggunakan User dengan role Guru.',
            ]);
        }

        $meetingDays = $this->normalizeMeetingDays(
            is_array($data['meeting_days'] ?? null) ? $data['meeting_days'] : [],
        );
        $meetingTime = trim((string) ($data['meeting_time'] ?? ''));

        if ($meetingDays === []) {
            throw ValidationException::withMessages([
                'meeting_days' => 'Minimal satu hari pertemuan wajib dipilih.',
            ]);
        }

        if ($meetingTime === '') {
            throw ValidationException::withMessages([
                'meeting_time' => 'Waktu pertemuan wajib diisi.',
            ]);
        }

        $teacherData = $this->guruAssignmentService->normalizeGroupTeacherData([
            'teacher_user_id' => $teacher->id,
        ]);

        $group->update([
            ...$teacherData,
            'day' => $meetingDays[0],
        ]);
        $this->guruAssignmentService->syncGroupMembershipAssignments($group->refresh());

        return [
            'group_id' => $group->id,
            'schedule_type' => ScheduleType::Recurring->value,
            'source_schedule_id' => null,
            'schedule_date' => null,
            'meeting_days' => $meetingDays,
            'meeting_time' => $meetingTime,
            'start_time' => $this->formatTime($group->start_time),
            'end_time' => $this->formatTime($group->end_time),
            'location' => $group->location,
            'topic' => null,
            'notes' => null,
            'status' => $data['status'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureRecurringScheduleIsUnique(array $data, ?Schedule $currentSchedule = null): void
    {
        $query = Schedule::query()
            ->recurring()
            ->where('schedules.group_id', $data['group_id']);

        if ($currentSchedule) {
            $query->whereKeyNot($currentSchedule->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'group_id' => 'Master jadwal untuk halaqoh tersebut sudah tersedia.',
        ]);
    }

    /**
     * @param  array<int, mixed>  $meetingDays
     * @return list<string>
     */
    private function normalizeMeetingDays(array $meetingDays): array
    {
        $selected = collect($meetingDays)
            ->filter(fn (mixed $day) => is_string($day) && LearningDay::tryFrom($day))
            ->unique()
            ->values();

        return collect(LearningDay::ordered())
            ->filter(fn (LearningDay $day) => $selected->contains($day->value))
            ->map(fn (LearningDay $day) => $day->value)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isRecurringData(array $data): bool
    {
        return ($data['schedule_type'] ?? null) === ScheduleType::Recurring->value
            || is_array($data['meeting_days'] ?? null);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }
}
