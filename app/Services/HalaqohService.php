<?php

namespace App\Services;

use App\Enums\LearningDay;
use App\Enums\ProgramCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class HalaqohService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Group>}
     */
    public function datatable(array $payload): array
    {
        $program = $this->halaqohProgram();

        $query = Group::query()
            ->with(['teacher:id,full_name', 'teacherUser:id,name,email', 'program:id,code,name'])
            ->where('program_id', $program->id)
            ->select(['id', 'program_id', 'teacher_id', 'teacher_user_id', 'name', 'location', 'day', 'start_time', 'end_time', 'status', 'created_at']);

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
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Group
    {
        $data['program_id'] = $this->halaqohProgram()->id;
        $data = $this->guruAssignmentService->normalizeGroupTeacherData($data);

        $this->ensureGroupNameIsUnique($data);

        $group = Group::query()->create($data);

        Log::info('Tambah Halaqoh.', [
            'group_id' => $group->id,
        ]);

        $this->guruAssignmentService->syncGroupMembershipAssignments($group);

        return $group->loadMissing('teacher', 'teacherUser', 'program');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Group $group, array $data): Group
    {
        $data['program_id'] = $this->halaqohProgram()->id;
        $data = $this->guruAssignmentService->normalizeGroupTeacherData($data);

        $this->ensureGroupNameIsUnique($data, $group);

        $group->update($data);

        Log::info('Ubah Halaqoh.', [
            'group_id' => $group->id,
        ]);

        $group = $group->refresh()->loadMissing('teacher', 'teacherUser', 'program');
        $this->guruAssignmentService->syncGroupMembershipAssignments($group);

        return $group;
    }

    public function destroy(Group $group): bool
    {
        $deleted = (bool) $group->delete();

        Log::info('Soft Delete Halaqoh.', [
            'group_id' => $group->id,
        ]);

        return $deleted;
    }

    public function halaqohProgram(): Program
    {
        return Program::query()->firstOrCreate(
            ['code' => ProgramCode::Halaqoh->value],
            [
                'name' => ProgramCode::Halaqoh->label(),
                'description' => 'Program halaqoh HAQU.',
                'status' => UserStatus::Active->value,
            ],
        );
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
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('teacherUser', fn(Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn(Builder $query) => $query->where('full_name', 'like', "%{$search}%"));
            });
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $teacherUserId = $payload['teacher_user_id'] ?? null;

        if (is_numeric($teacherUserId)) {
            $query->where('teacher_user_id', (int) $teacherUserId);
        }

        $teacherId = $payload['teacher_id'] ?? null;

        if (is_numeric($teacherId)) {
            $query->where(function (Builder $query) use ($teacherId) {
                $query->where('teacher_user_id', (int) $teacherId)
                    ->orWhere('teacher_id', (int) $teacherId);
            });
        }

        $day = $payload['day'] ?? null;

        if (is_string($day) && in_array($day, array_column(LearningDay::cases(), 'value'), true)) {
            $query->where('day', $day);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'name',
            3 => 'location',
            4 => 'day',
            5 => 'start_time',
            6 => 'status',
            7 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'name';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureGroupNameIsUnique(array $data, ?Group $currentGroup = null): void
    {
        $query = Group::withTrashed()
            ->where('program_id', $data['program_id'])
            ->where('name', $data['name'])
            ->where('day', $data['day'])
            ->where('start_time', $data['start_time'])
            ->where('end_time', $data['end_time'])
            ->where(function (Builder $teacherQuery) use ($data) {
                if (! empty($data['teacher_user_id'])) {
                    $teacherQuery
                        ->where('teacher_user_id', (int) $data['teacher_user_id'])
                        ->orWhere('teacher_id', (int) ($data['teacher_id'] ?? 0));

                    return;
                }

                $teacherQuery->where('teacher_id', (int) $data['teacher_id']);
            });

        if ($currentGroup) {
            $query->whereKeyNot($currentGroup->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'name' => 'Halaqoh dengan guru dan jadwal yang sama sudah digunakan.',
        ]);
    }
}
