<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AbsensiService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,AttendanceSession>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = AttendanceSession::query()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacherUser:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->select(['id', 'group_id', 'teacher_id', 'teacher_user_id', 'meeting_date', 'topic', 'notes', 'created_at'])
            ->withCount([
                'details',
                'details as present_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Present->value),
                'details as permission_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Permission->value),
                'details as sick_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Sick->value),
                'details as absent_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Absent->value),
            ]);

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

        return $query->get(['id', 'teacher_id', 'teacher_user_id', 'name']);
    }

    /**
     * @return Collection<int, Participant>
     */
    public function membersForGroup(Group $group, User $user, ?string $meetingDate = null): Collection
    {
        $this->ensureGroupAccessible($group, $user);

        $date = $meetingDate ?: now()->toDateString();

        return $this->eligibleParticipants($group, $date);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user): AttendanceSession
    {
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);
        $teacherUserId = $this->guruAssignmentService->teacherUserIdForWork($group, $user);
        $teacherId = $this->guruAssignmentService->legacyTeacherIdForWork($group, $user);

        $this->ensureSessionIsUnique($data);
        $details = $this->validatedDetails($group, $data['meeting_date'], $data['details']);
        unset($data['details']);
        $data['teacher_id'] = $teacherId;
        $data['teacher_user_id'] = $teacherUserId;

        $session = DB::transaction(function () use ($data, $details) {
            $session = AttendanceSession::query()->create($data);
            $session->details()->createMany($details);

            return $session;
        });

        Log::info('Input Absensi.', [
            'attendance_session_id' => $session->id,
            'group_id' => $session->group_id,
            'teacher_id' => $session->teacher_id,
            'teacher_user_id' => $session->teacher_user_id,
            'meeting_date' => $session->meeting_date?->toDateString(),
        ]);

        return $session->loadMissing('group.teacher', 'group.teacherUser', 'teacher', 'teacherUser', 'details.participant');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AttendanceSession $attendanceSession, array $data, User $user): AttendanceSession
    {
        $group = Group::query()->with(['teacher', 'teacherUser'])->findOrFail($data['group_id']);
        $teacherUserId = $this->guruAssignmentService->teacherUserIdForWork($group, $user);
        $teacherId = $this->guruAssignmentService->legacyTeacherIdForWork($group, $user);

        $this->ensureSessionIsUnique($data, $attendanceSession);
        $details = $this->validatedDetails($group, $data['meeting_date'], $data['details']);
        $participantIds = collect($details)->pluck('participant_id')->all();
        unset($data['details']);
        $data['teacher_id'] = $teacherId;
        $data['teacher_user_id'] = $teacherUserId;

        DB::transaction(function () use ($attendanceSession, $data, $details, $participantIds) {
            $attendanceSession->update($data);
            $attendanceSession->details()->whereNotIn('participant_id', $participantIds)->delete();

            foreach ($details as $detail) {
                $attendanceSession->details()->updateOrCreate(
                    ['participant_id' => $detail['participant_id']],
                    [
                        'status' => $detail['status'],
                        'remark' => $detail['remark'] ?? null,
                    ],
                );
            }
        });

        Log::info('Edit Absensi.', [
            'attendance_session_id' => $attendanceSession->id,
            'group_id' => $attendanceSession->group_id,
            'teacher_id' => $attendanceSession->teacher_id,
            'teacher_user_id' => $attendanceSession->teacher_user_id,
            'meeting_date' => $attendanceSession->meeting_date?->toDateString(),
        ]);

        return $attendanceSession->refresh()->loadMissing('group.teacher', 'group.teacherUser', 'teacher', 'teacherUser', 'details.participant');
    }

    public function destroy(AttendanceSession $attendanceSession): bool
    {
        $deleted = DB::transaction(function () use ($attendanceSession) {
            $attendanceSession->details()->delete();

            return (bool) $attendanceSession->delete();
        });

        Log::info('Hapus Absensi.', [
            'attendance_session_id' => $attendanceSession->id,
            'group_id' => $attendanceSession->group_id,
            'teacher_id' => $attendanceSession->teacher_id,
            'teacher_user_id' => $attendanceSession->teacher_user_id,
            'meeting_date' => $attendanceSession->meeting_date?->toDateString(),
        ]);

        return $deleted;
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $visibleGroupIds = $this->guruAssignmentService->visibleGroupIds($user);

        if ($visibleGroupIds === [] && ! $user->teacher_id) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $query) use ($user, $visibleGroupIds) {
            $query->where('teacher_user_id', $user->id);

            if ($visibleGroupIds !== []) {
                $query->orWhereIn('group_id', $visibleGroupIds);
            }

            if ($user->teacher_id) {
                $query->orWhere('teacher_id', $user->teacher_id);
            }
        });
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
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $dateFrom = $payload['date_from'] ?? null;

        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate('meeting_date', '>=', $dateFrom);
        }

        $dateTo = $payload['date_to'] ?? null;

        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate('meeting_date', '<=', $dateTo);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'meeting_date',
            4 => 'topic',
            10 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $column = $columns[$columnIndex] ?? 'meeting_date';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    private function ensureGroupAccessible(Group $group, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        if (! $this->guruAssignmentService->userCanAccessGroup($user, $group)) {
            throw new AuthorizationException;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureSessionIsUnique(array $data, ?AttendanceSession $currentSession = null): void
    {
        $query = AttendanceSession::query()
            ->where('group_id', $data['group_id'])
            ->whereDate('meeting_date', $data['meeting_date']);

        if ($currentSession) {
            $query->whereKeyNot($currentSession->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'meeting_date' => 'Absensi pada halaqoh dan tanggal tersebut sudah ada.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     * @return array<int, array<string, mixed>>
     */
    private function validatedDetails(Group $group, string $meetingDate, array $details): array
    {
        $eligibleParticipantIds = $this->eligibleParticipants($group, $meetingDate)
            ->pluck('id')
            ->map(fn (int $id) => (int) $id)
            ->all();

        $normalized = collect($details)->map(fn (array $detail) => [
            'participant_id' => (int) $detail['participant_id'],
            'status' => $detail['status'],
            'remark' => $detail['remark'] ?? null,
        ])->values();

        $invalidIds = $normalized
            ->pluck('participant_id')
            ->diff($eligibleParticipantIds)
            ->values();

        if ($invalidIds->isEmpty()) {
            return $normalized->all();
        }

        throw ValidationException::withMessages([
            'details' => 'Detail absensi hanya boleh berisi peserta yang menjadi anggota halaqoh pada tanggal pertemuan.',
        ]);
    }

    /**
     * @return Collection<int, Participant>
     */
    private function eligibleParticipants(Group $group, string $meetingDate): Collection
    {
        return GroupMember::query()
            ->with('participant:id,full_name')
            ->where('group_id', $group->id)
            ->whereDate('joined_at', '<=', $meetingDate)
            ->where(function (Builder $query) use ($meetingDate) {
                $query->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $meetingDate);
            })
            ->whereHas('participant', fn (Builder $query) => $query->active())
            ->get()
            ->pluck('participant')
            ->filter()
            ->sortBy('full_name')
            ->values();
    }
}
