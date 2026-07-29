<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::names() as $permissionName) {
            Permission::query()->updateOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $allPermissions = PermissionCatalog::names();
        $adminPermissions = collect($allPermissions)
            ->reject(fn (string $permission) => str_starts_with($permission, 'role.'))
            ->values()
            ->all();
        $teacherPermissions = [
            'dashboard.view',
            'jadwal.view',
            'absensi.view',
            'absensi.create',
            'absensi.update',
            'jurnal.view',
            'jurnal.create',
            'jurnal.update',
            'jurnal.delete',
            'timeline.view',
            'faq.view',
            'profile.view',
            'profile.update',
        ];
        $memberPermissions = [
            'dashboard.view',
            'profile.view',
            'profile.update',
        ];

        $this->syncRolePermissions(RoleCode::SuperAdmin, $allPermissions);
        $this->syncRolePermissions(RoleCode::Admin, $adminPermissions);
        $this->syncRolePermissions(RoleCode::Teacher, $teacherPermissions);
        $this->syncRolePermissions(RoleCode::Member, $memberPermissions);
        $this->syncExistingUsers();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $permissions
     */
    private function syncRolePermissions(RoleCode $roleCode, array $permissions): void
    {
        $role = Role::query()
            ->where('code', $roleCode->value)
            ->first();

        $role?->syncPermissions($permissions);
    }

    private function syncExistingUsers(): void
    {
        User::query()
            ->whereNotNull('role_id')
            ->each(fn (User $user) => $user->syncRoles([$user->role_id]));
    }
}
