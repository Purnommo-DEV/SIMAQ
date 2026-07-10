<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleManagementService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Role>}
     */
    public function datatable(array $payload): array
    {
        $query = Role::query()
            ->select(['id', 'code', 'name', 'description', 'created_at'])
            ->withCount(['permissions', 'legacyUsers']);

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
    public function store(array $data): Role
    {
        $role = Role::query()->create([
            'code' => $this->uniqueCode($data['name']),
            'name' => $data['name'],
            'guard_name' => 'web',
            'description' => $data['description'] ?? null,
            'status' => UserStatus::Active->value,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        Log::info('Tambah Role.', [
            'role_id' => $role->id,
        ]);

        return $role->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        Log::info('Ubah Role.', [
            'role_id' => $role->id,
        ]);

        return $role->refresh();
    }

    public function destroy(Role $role): void
    {
        if ($this->isProtectedRole($role)) {
            throw ValidationException::withMessages([
                'role' => 'Role bawaan sistem tidak dapat dihapus.',
            ]);
        }

        if ($role->legacyUsers()->exists() || $role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Role masih digunakan oleh user.',
            ]);
        }

        $role->delete();

        Log::info('Hapus Role.', [
            'role_id' => $role->id,
        ]);
    }

    private function isProtectedRole(Role $role): bool
    {
        return in_array($role->code, array_column(RoleCode::cases(), 'value'), true);
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'role';
        $code = $base;
        $counter = 2;

        while (Role::query()->where('code', $code)->exists()) {
            $code = "{$base}_{$counter}";
            $counter++;
        }

        return $code;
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
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'name',
            2 => 'description',
            5 => 'created_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 1);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'name';

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
