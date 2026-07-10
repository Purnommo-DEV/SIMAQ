<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,User>}
     */
    public function datatable(array $payload): array
    {
        $query = User::query()
            ->with(['role:id,name,code', 'teacher:id,full_name'])
            ->select(['id', 'role_id', 'teacher_id', 'name', 'username', 'email', 'status', 'last_login_at', 'created_at']);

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
    public function store(array $data): User
    {
        $role = Role::query()->findOrFail($data['role_id']);

        $user = User::query()->create($data);
        $user->syncRoles([$role]);

        Log::info('Tambah User.', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        if ($user->id === auth()->id() && ($data['status'] ?? null) === UserStatus::Inactive->value) {
            throw ValidationException::withMessages([
                'status' => 'Akun sendiri tidak dapat dinonaktifkan.',
            ]);
        }

        $role = Role::query()->findOrFail($data['role_id']);

        $user->update($data);
        $user->syncRoles([$role]);

        Log::info('Ubah User.', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);

        return $user->refresh();
    }

    public function deactivate(User $user): void
    {
        if ($user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'user' => 'Akun sendiri tidak dapat dinonaktifkan.',
            ]);
        }

        $user->update(['status' => UserStatus::Inactive->value]);

        Log::info('Nonaktifkan User.', [
            'user_id' => $user->id,
        ]);
    }

    public function activate(User $user): void
    {
        $user->update(['status' => UserStatus::Active->value]);

        Log::info('Aktifkan User.', [
            'user_id' => $user->id,
        ]);
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);

        Log::info('Reset Password User.', [
            'user_id' => $user->id,
        ]);
    }

    /**
     * @return Collection<int, Role>
     */
    public function roleOptions(): Collection
    {
        return Role::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    /**
     * @return Collection<int, Teacher>
     */
    public function teacherOptions(): Collection
    {
        return Teacher::query()
            ->active()
            ->orderBy('full_name')
            ->get(['id', 'full_name']);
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
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('role', fn (Builder $roleQuery) => $roleQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $teacherQuery) => $teacherQuery->where('full_name', 'like', "%{$search}%"));
            });
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(UserStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $roleId = $payload['role_id'] ?? null;

        if (is_numeric($roleId)) {
            $query->where('role_id', (int) $roleId);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'name',
            2 => 'username',
            3 => 'email',
            6 => 'last_login_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'name';

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
