<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use App\Models\Participant;
use App\Models\ParticipantJournal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LaporanService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,AttendanceSession>}
     */
    public function attendanceRecap(array $payload): array
    {
        $query = AttendanceSession::query()
            ->with(['group:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->select(['id', 'group_id', 'teacher_id', 'teacher_user_id', 'meeting_date', 'topic', 'created_at'])
            ->withCount([
                'details',
                'details as present_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Present->value),
                'details as permission_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Permission->value),
                'details as sick_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Sick->value),
                'details as absent_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Absent->value),
            ]);

        $recordsTotal = (clone $query)->count();

        $this->applyAttendanceFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyAttendanceOrder($query, $payload);

        return $this->paginate($query, $payload, $recordsTotal, $recordsFiltered);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Participant>}
     */
    public function participantData(array $payload): array
    {
        $query = Participant::query()
            ->select(['id', 'full_name', 'gender', 'phone', 'joined_at', 'status', 'created_at'])
            ->withCount([
                'memberships as active_memberships_count' => fn (Builder $query) => $query->where('group_members.status', UserStatus::Active->value),
                'journals',
            ]);

        $recordsTotal = (clone $query)->count();

        $this->applyParticipantFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyParticipantOrder($query, $payload);

        return $this->paginate($query, $payload, $recordsTotal, $recordsFiltered);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,ParticipantJournal>}
     */
    public function journalHistory(array $payload): array
    {
        $query = ParticipantJournal::query()
            ->with(['participant:id,full_name', 'group:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->select(['id', 'participant_id', 'group_id', 'teacher_id', 'teacher_user_id', 'journal_date', 'topic', 'next_target', 'created_at']);

        $recordsTotal = (clone $query)->count();

        $this->applyJournalFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyJournalOrder($query, $payload);

        return $this->paginate($query, $payload, $recordsTotal, $recordsFiltered);
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyAttendanceFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('topic', 'like', "%{$search}%")
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $this->applyDateRange($query, $payload, 'meeting_date');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyParticipantFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $gender = $payload['gender'] ?? null;

        if (is_string($gender) && in_array($gender, array_column(ParticipantGender::cases(), 'value'), true)) {
            $query->where('gender', $gender);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyJournalFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('topic', 'like', "%{$search}%")
                    ->orWhere('next_target', 'like', "%{$search}%")
                    ->orWhereHas('participant', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $participantId = $payload['participant_id'] ?? null;

        if (is_numeric($participantId)) {
            $query->where('participant_id', (int) $participantId);
        }

        $this->applyDateRange($query, $payload, 'journal_date');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyDateRange(Builder $query, array $payload, string $column): void
    {
        $dateFrom = $payload['date_from'] ?? null;

        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate($column, '>=', $dateFrom);
        }

        $dateTo = $payload['date_to'] ?? null;

        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate($column, '<=', $dateTo);
        }
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyAttendanceOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'meeting_date',
            4 => 'topic',
            10 => 'created_at',
        ];

        $this->applyOrder($query, $payload, $columns, 'meeting_date', 'desc');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyParticipantOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'full_name',
            4 => 'joined_at',
            5 => 'status',
            6 => 'active_memberships_count',
            7 => 'journals_count',
        ];

        $this->applyOrder($query, $payload, $columns, 'full_name');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     */
    private function applyJournalOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'journal_date',
            5 => 'topic',
            7 => 'created_at',
        ];

        $this->applyOrder($query, $payload, $columns, 'journal_date', 'desc');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $columns
     */
    private function applyOrder(Builder $query, array $payload, array $columns, string $defaultColumn, string $defaultDirection = 'asc'): void
    {
        $columnIndex = (int) ($payload['order'][0]['column'] ?? array_key_first($columns));
        $direction = ($payload['order'][0]['dir'] ?? $defaultDirection) === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? $defaultColumn;

        $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int, mixed>}
     */
    private function paginate(Builder $query, array $payload, int $recordsTotal, int $recordsFiltered): array
    {
        $length = max(1, min((int) ($payload['length'] ?? 10), 100));
        $start = max(0, (int) ($payload['start'] ?? 0));

        return [
            'draw' => (int) ($payload['draw'] ?? 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $query->skip($start)->take($length)->get(),
        ];
    }
}
