<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class GuruService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Teacher>}
     */
    public function datatable(array $payload): array
    {
        $query = Teacher::query()
            ->select(['id', 'full_name', 'phone', 'email', 'status', 'created_at']);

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
    public function store(array $data): Teacher
    {
        $teacher = Teacher::query()->create($data);
        $this->syncTeacherUser($teacher);

        Log::info('Tambah Guru.', [
            'teacher_id' => $teacher->id,
        ]);

        return $teacher;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Teacher $teacher, array $data): Teacher
    {
        $teacher->update($data);
        $this->syncTeacherUser($teacher->refresh());

        Log::info('Ubah Guru.', [
            'teacher_id' => $teacher->id,
        ]);

        return $teacher->refresh();
    }

    public function destroy(Teacher $teacher): bool
    {
        $deleted = (bool) $teacher->delete();
        $this->deactivateTeacherUser($teacher);

        Log::info('Soft Delete Guru.', [
            'teacher_id' => $teacher->id,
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
                    ->orWhere('email', 'like', "%{$search}%");
            });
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
            1 => 'full_name',
            2 => 'phone',
            3 => 'email',
            4 => 'status',
            5 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'full_name';

        $query->orderBy($column, $direction)->orderBy('id');
    }

    private function syncTeacherUser(Teacher $teacher): void
    {
        $role = Role::query()->firstOrCreate(
            ['code' => RoleCode::Teacher->value],
            [
                'name' => RoleCode::Teacher->label(),
                'guard_name' => 'web',
                'status' => UserStatus::Active->value,
            ],
        );

        $email = $this->availableEmailForTeacher($teacher);
        $user = User::withTrashed()
            ->where('teacher_id', $teacher->id)
            ->first()
            ?: User::withTrashed()->where('email', $email)->where('teacher_id', $teacher->id)->first();

        $payload = [
            'role_id' => $role->id,
            'teacher_id' => $teacher->id,
            'name' => $teacher->full_name,
            'username' => $this->uniqueUsername("guru-{$teacher->id}", $user?->id),
            'email' => $email,
            'status' => $teacher->status?->value ?? UserStatus::Active->value,
        ];

        if (! $user) {
            $user = User::query()->create($payload + [
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
        } else {
            if ($user->trashed()) {
                $user->restore();
            }

            $user->forceFill($payload)->save();
        }

        $user->syncRoles([$role->id]);
    }

    private function deactivateTeacherUser(Teacher $teacher): void
    {
        User::query()
            ->where('teacher_id', $teacher->id)
            ->update(['status' => UserStatus::Inactive->value]);
    }

    private function availableEmailForTeacher(Teacher $teacher): string
    {
        $fallback = "guru-{$teacher->id}@simaq.local";
        $email = $teacher->email ?: $fallback;

        $emailIsTaken = User::withTrashed()
            ->where('email', $email)
            ->where(function (Builder $query) use ($teacher) {
                $query->whereNull('teacher_id')
                    ->orWhere('teacher_id', '!=', $teacher->id);
            })
            ->exists();

        return $emailIsTaken ? $fallback : $email;
    }

    private function uniqueUsername(string $base, ?int $ignoreUserId = null): string
    {
        $username = $base;
        $suffix = 2;

        while (
            User::withTrashed()
                ->where('username', $username)
                ->when($ignoreUserId, fn (Builder $query) => $query->whereKeyNot($ignoreUserId))
                ->exists()
        ) {
            $username = "{$base}-{$suffix}";
            $suffix++;
        }

        return $username;
    }
}
