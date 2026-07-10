<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
            ->select(['id', 'group_id', 'schedule_date', 'start_time', 'end_time', 'location', 'topic', 'status', 'created_at']);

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
            ->orderBy('name');

        if ($user->isTeacher()) {
            $groupIds = $this->guruAssignmentService->visibleGroupIds($user);

            if ($groupIds === []) {
                return collect();
            }

            $query->whereIn('id', $groupIds);
        }

        return $query->get(['id', 'teacher_id', 'teacher_user_id', 'name', 'location']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Schedule
    {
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
        $this->ensureScheduleSlotIsUnique($data, $schedule);

        $schedule->update($data);

        Log::info('Ubah Jadwal Halaqoh.', [
            'schedule_id' => $schedule->id,
            'group_id' => $schedule->group_id,
            'schedule_date' => $schedule->schedule_date?->toDateString(),
        ]);

        return $schedule->refresh()->loadMissing('group.teacher', 'group.teacherUser');
    }

    public function destroy(Schedule $schedule): Schedule
    {
        $schedule->update([
            'status' => UserStatus::Inactive->value,
        ]);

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

        $query->whereIn('group_id', $groupIds);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('topic', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $dateFrom = $payload['date_from'] ?? null;

        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate('schedule_date', '>=', $dateFrom);
        }

        $dateTo = $payload['date_to'] ?? null;

        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate('schedule_date', '<=', $dateTo);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'schedule_date',
            4 => 'start_time',
            5 => 'location',
            6 => 'topic',
            7 => 'status',
            8 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'schedule_date';

        $query->orderBy($column, $direction)->orderBy('start_time')->orderBy('id');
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
            ->where('group_id', $data['group_id'])
            ->whereDate('schedule_date', $data['schedule_date'])
            ->where('start_time', $data['start_time']);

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
}
