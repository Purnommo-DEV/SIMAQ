<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\GroupMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class KeanggotaanHalaqohService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,GroupMember>}
     */
    public function datatable(array $payload): array
    {
        $query = GroupMember::query()
            ->with([
                'participant:id,full_name',
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->select(['id', 'participant_id', 'group_id', 'joined_at', 'left_at', 'status', 'created_at']);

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
    public function store(array $data): GroupMember
    {
        $data = $this->normalizeLifecycleDates($data);

        $this->ensureActiveMembershipIsUnique($data);

        $groupMember = GroupMember::query()->create($data);
        $this->guruAssignmentService->syncMembershipAssignment($groupMember);

        Log::info('Tambah Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GroupMember $groupMember, array $data): GroupMember
    {
        $data = $this->normalizeLifecycleDates($data);

        $this->ensureActiveMembershipIsUnique($data, $groupMember);

        $groupMember->update($data);
        $this->guruAssignmentService->syncMembershipAssignment($groupMember);

        if (($data['status'] ?? null) === UserStatus::Inactive->value) {
            $this->guruAssignmentService->deactivateMembershipAssignment($groupMember);
        }

        Log::info('Ubah Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->refresh()->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    public function destroy(GroupMember $groupMember): GroupMember
    {
        $groupMember->update([
            'left_at' => $groupMember->left_at ?? Carbon::today()->toDateString(),
            'status' => UserStatus::Inactive->value,
        ]);
        $this->guruAssignmentService->deactivateMembershipAssignment($groupMember);

        Log::info('Nonaktifkan Keanggotaan Halaqoh.', [
            'group_member_id' => $groupMember->id,
            'participant_id' => $groupMember->participant_id,
            'group_id' => $groupMember->group_id,
        ]);

        return $groupMember->refresh()->loadMissing('participant', 'group.teacher', 'group.teacherUser');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('participant', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('group.teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"));
            });
        }

        $participantId = $payload['participant_id'] ?? null;

        if (is_numeric($participantId)) {
            $query->where('participant_id', (int) $participantId);
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            3 => 'joined_at',
            4 => 'left_at',
            5 => 'status',
            6 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 3);
        $direction = ($payload['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $column = $columns[$columnIndex] ?? 'joined_at';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeLifecycleDates(array $data): array
    {
        if (($data['status'] ?? null) === UserStatus::Inactive->value && empty($data['left_at'])) {
            $data['left_at'] = Carbon::today()->toDateString();
        }

        if (($data['status'] ?? null) === UserStatus::Active->value) {
            $data['left_at'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureActiveMembershipIsUnique(array $data, ?GroupMember $currentMembership = null): void
    {
        if (($data['status'] ?? null) !== UserStatus::Active->value) {
            return;
        }

        $query = GroupMember::query()
            ->active()
            ->where('participant_id', $data['participant_id'])
            ->where('group_id', $data['group_id']);

        if ($currentMembership) {
            $query->whereKeyNot($currentMembership->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'participant_id' => 'Peserta sudah aktif pada halaqoh tersebut.',
        ]);
    }
}
