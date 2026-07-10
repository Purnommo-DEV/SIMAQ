<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\ParticipantJournal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TimelinePesertaService
{
    public function __construct(
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Participant>}
     */
    public function datatable(array $payload, User $user): array
    {
        $query = Participant::query()
            ->select(['id', 'full_name', 'gender', 'phone', 'joined_at', 'status', 'created_at'])
            ->withCount('journals')
            ->withMax('journals', 'journal_date');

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
     * @return Collection<int, ParticipantJournal>
     */
    public function journalsForParticipant(Participant $participant): Collection
    {
        return $participant->journals()
            ->with(['group:id,teacher_id,teacher_user_id,name', 'group.teacherUser:id,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();
    }

    private function applyVisibility(Builder $query, User $user): void
    {
        if (! $user->isTeacher()) {
            return;
        }

        $participantIds = $this->guruAssignmentService->visibleParticipantIds($user);

        if ($participantIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('id', $participantIds);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'full_name',
            4 => 'joined_at',
            6 => 'journals_count',
            7 => 'journals_max_journal_date',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'full_name';

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
