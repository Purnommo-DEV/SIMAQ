<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

class LaporanService
{
    /**
     * @return array<string, mixed>
     */
    public function monthlySummary(?string $month = null): array
    {
        $month = is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)
            ? $month
            : today()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', "{$month}-01")->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $sessions = AttendanceSession::query()
            ->whereBetween('meeting_date', [$start->toDateString(), $end->toDateString()])
            ->with([
                'details:id,attendance_session_id,participant_id,status',
                'details.memberProfile.accountUsers:id,name',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->withCount([
                'details',
                'details as present_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Present->value),
                'details as permission_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Permission->value),
                'details as sick_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Sick->value),
                'details as absent_count' => fn (Builder $query) => $query->where('status', AttendanceStatus::Absent->value),
            ])
            ->orderBy('meeting_date')
            ->orderBy('id')
            ->get(['id', 'group_id', 'teacher_id', 'teacher_user_id', 'meeting_date']);

        $totalAttendance = (int) $sessions->sum('details_count');
        $present = (int) $sessions->sum('present_count');
        $groupIds = $sessions->pluck('group_id')->filter()->unique()->values();
        $teacherKeys = $sessions->map(fn (AttendanceSession $session) => $session->teacher_user_id
            ? 'user:'.$session->teacher_user_id
            : ($session->teacher_id ? 'legacy:'.$session->teacher_id : null))
            ->filter()
            ->unique();
        $participantIds = $groupIds->isEmpty()
            ? collect()
            : GroupMember::query()
                ->active()
                ->whereIn('group_id', $groupIds)
                ->whereDate('joined_at', '<=', $end->toDateString())
                ->where(function (Builder $query) use ($end, $start) {
                    $query->whereNull('left_at')
                        ->orWhereDate('left_at', '>=', $start->toDateString());
                })
                ->distinct()
                ->pluck('participant_id');

        $daily = $sessions->groupBy(fn (AttendanceSession $session) => $session->meeting_date?->toDateString())
            ->map(fn (Collection $items, string $date) => [
                'date' => $date,
                'label' => Carbon::parse($date)->format('d/m'),
                'meetings' => $items->count(),
                'present' => (int) $items->sum('present_count'),
                'attendance' => (int) $items->sum('details_count'),
            ])
            ->values();
        $teachers = $sessions->groupBy(fn (AttendanceSession $session) => $session->teacherLabel())
            ->map(fn (Collection $items, string $teacher) => [
                'label' => $teacher ?: 'Guru tidak diketahui',
                'meetings' => $items->count(),
            ])
            ->sortByDesc('meetings')
            ->values()
            ->take(8)
            ->values();
        $participants = $sessions->flatMap->details
            ->groupBy('participant_id')
            ->map(function (Collection $details) {
                $member = $details->first()?->memberProfile?->accountUsers?->first();
                $total = $details->count();
                $present = $details->where('status', AttendanceStatus::Present)->count();

                return [
                    'label' => $member?->name ?? 'Peserta',
                    'present' => $present,
                    'total' => $total,
                    'percent' => $total > 0 ? (int) round(($present / $total) * 100) : 0,
                ];
            })
            ->sortByDesc('percent')
            ->values()
            ->take(8)
            ->values();

        return [
            'month' => $month,
            'month_label' => $start->locale('id')->translatedFormat('F Y'),
            'metrics' => [
                'total_meetings' => $sessions->count(),
                'total_attendance' => $totalAttendance,
                'present' => $present,
                'sick' => (int) $sessions->sum('sick_count'),
                'permission' => (int) $sessions->sum('permission_count'),
                'absent' => (int) $sessions->sum('absent_count'),
                'average_attendance' => $totalAttendance > 0 ? (int) round(($present / $totalAttendance) * 100) : 0,
                'total_teachers' => $teacherKeys->count(),
                'active_participants' => $participantIds->count(),
            ],
            'charts' => [
                'meeting_trend' => $daily,
                'attendance_trend' => $daily,
                'teacher_activity' => $teachers,
                'participant_attendance' => $participants,
            ],
        ];
    }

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
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,User>}
     */
    public function memberData(array $payload): array
    {
        $query = User::query()
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('code', RoleCode::Member->value))
            ->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->where('participant_teacher_user.status', UserStatus::Active->value))
            ->with([
                'memberProfiles' => fn ($profileQuery) => $profileQuery
                    ->wherePivot('status', UserStatus::Active->value)
                    ->withCount([
                        'memberships as active_memberships_count' => fn (Builder $membershipQuery) => $membershipQuery
                            ->where('group_members.status', UserStatus::Active->value),
                        'journals',
                    ]),
            ])
            ->select(['id', 'role_id', 'name', 'username', 'email', 'status', 'created_at']);

        $recordsTotal = (clone $query)->count();

        $this->applyMemberFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyMemberOrder($query, $payload);

        return $this->paginate($query, $payload, $recordsTotal, $recordsFiltered);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,LearningJournal>}
     */
    public function journalHistory(array $payload): array
    {
        $query = LearningJournal::query()
            ->with(['memberProfile:id,full_name', 'memberProfile.accountUsers:id,name', 'group:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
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
    private function applyMemberFilter(Builder $query, array $payload): void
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

        $gender = $payload['gender'] ?? null;

        if (is_string($gender) && in_array($gender, array_column(MemberGender::cases(), 'value'), true)) {
            $query->whereHas('memberProfiles', fn (Builder $profileQuery) => $profileQuery
                ->where('gender', $gender));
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
                    ->orWhereHas('memberProfile.accountUsers', fn (Builder $memberQuery) => $memberQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"))
                    ->orWhereHas('memberProfile', fn (Builder $profileQuery) => $profileQuery
                        ->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('group', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))
                    ->orWhereHas('teacherUser', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            });
        }

        $groupId = $payload['group_id'] ?? null;

        if (is_numeric($groupId)) {
            $query->where('group_id', (int) $groupId);
        }

        $userId = $payload['user_id'] ?? null;

        if (is_numeric($userId)) {
            $query->whereHas('memberProfile.accountUsers', fn (Builder $memberQuery) => $memberQuery
                ->whereKey((int) $userId));
        } elseif (is_numeric($payload['participant_id'] ?? null)) {
            $query->where('participant_id', (int) $payload['participant_id']);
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
    private function applyMemberOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'name',
            5 => 'status',
        ];

        $this->applyOrder($query, $payload, $columns, 'name');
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
