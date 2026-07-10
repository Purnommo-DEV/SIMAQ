<?php

namespace App\Services;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PesertaService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Participant>}
     */
    public function datatable(array $payload): array
    {
        $query = Participant::query()
            ->select(['id', 'full_name', 'gender', 'phone', 'joined_at', 'status', 'created_at']);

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
    public function store(array $data): Participant
    {
        $this->ensureParticipantIsUnique($data);

        $participant = Participant::query()->create($data);

        Log::info('Tambah Peserta.', [
            'participant_id' => $participant->id,
        ]);

        return $participant;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Participant $participant, array $data): Participant
    {
        $this->ensureParticipantIsUnique($data, $participant);

        $participant->update($data);

        Log::info('Ubah Peserta.', [
            'participant_id' => $participant->id,
        ]);

        return $participant->refresh();
    }

    public function destroy(Participant $participant): bool
    {
        $deleted = (bool) $participant->delete();

        Log::info('Soft Delete Peserta.', [
            'participant_id' => $participant->id,
        ]);

        return $deleted;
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
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $gender = $payload['gender'] ?? null;

        if (is_string($gender) && in_array($gender, array_column(ParticipantGender::cases(), 'value'), true)) {
            $query->where('gender', $gender);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'full_name',
            2 => 'gender',
            3 => 'phone',
            4 => 'joined_at',
            5 => 'status',
            6 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'full_name';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureParticipantIsUnique(array $data, ?Participant $currentParticipant = null): void
    {
        $query = Participant::withTrashed()
            ->where('full_name', $data['full_name']);

        if (! empty($data['phone'])) {
            $query->where('phone', $data['phone']);
        } else {
            $query->where('gender', $data['gender'])
                ->whereDate('joined_at', $data['joined_at']);
        }

        if ($currentParticipant) {
            $query->whereKeyNot($currentParticipant->id);
        }

        if (! $query->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'full_name' => 'Data peserta dengan identitas yang sama sudah ada. Gunakan data master yang sudah tersedia.',
        ]);
    }
}
