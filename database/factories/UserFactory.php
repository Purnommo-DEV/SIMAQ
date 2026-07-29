<?php

namespace Database\Factories;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\MemberAccountLink;
use App\Models\MemberProfile;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => null,
            'teacher_id' => null,
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::Active->value,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function withRole(RoleCode $roleCode): static
    {
        return $this->state(function (array $attributes) use ($roleCode) {
            $role = Role::query()->firstOrCreate(
                ['code' => $roleCode->value],
                [
                    'name' => $roleCode->label(),
                    'guard_name' => 'web',
                    'status' => UserStatus::Active->value,
                ],
            );

            $this->syncDefaultPermissions($role, $roleCode);

            return [
                'role_id' => $role->id,
            ];
        })->afterCreating(function (User $user) {
            if ($user->role_id !== null) {
                $user->syncRoles([$user->role_id]);
            }
        });
    }

    public function forTeacher(?Teacher $teacher = null): static
    {
        return $this->withRole(RoleCode::Teacher)->state(function (array $attributes) use ($teacher) {
            $teacher ??= Teacher::factory()->create();

            return [
                'teacher_id' => $teacher->id,
                'name' => $teacher->full_name,
                'email' => $teacher->email ?: fake()->unique()->safeEmail(),
                'username' => Str::slug($teacher->full_name).fake()->unique()->numberBetween(100, 999),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $profileAttributes
     */
    public function asMember(array $profileAttributes = []): static
    {
        return $this->withRole(RoleCode::Member)
            ->afterCreating(function (User $user) use ($profileAttributes) {
                $memberProfile = MemberProfile::factory()->create([
                    ...$profileAttributes,
                    'full_name' => $user->name,
                ]);

                MemberAccountLink::query()->create([
                    'participant_id' => $memberProfile->id,
                    'user_id' => $user->id,
                    'assigned_at' => today()->toDateString(),
                    'status' => UserStatus::Active->value,
                ]);
            });
    }

    private function syncDefaultPermissions(Role $role, RoleCode $roleCode): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::names() as $permissionName) {
            Permission::query()->updateOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $permissions = match ($roleCode) {
            RoleCode::SuperAdmin => PermissionCatalog::names(),
            RoleCode::Admin => collect(PermissionCatalog::names())
                ->reject(fn (string $permission) => str_starts_with($permission, 'role.'))
                ->values()
                ->all(),
            RoleCode::Teacher => [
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
            ],
            RoleCode::Member => [
                'dashboard.view',
                'profile.view',
                'profile.update',
            ],
        };

        $role->syncPermissions($permissions);
    }
}
