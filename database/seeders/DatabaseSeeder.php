<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            ProgramSeeder::class,
            TeacherSeeder::class,
            GroupSeeder::class,
            ScheduleSeeder::class,
            MemberSeeder::class,
        ]);

        $superAdminRole = Role::query()
            ->where('code', RoleCode::SuperAdmin->value)
            ->firstOrFail();

        User::query()->updateOrCreate([
            'email' => env('SIMAQ_ADMIN_EMAIL', 'admin@simaq.test'),
        ], [
            'role_id' => $superAdminRole->id,
            'name' => env('SIMAQ_ADMIN_NAME', 'Super Admin HAQU'),
            'username' => env('SIMAQ_ADMIN_USERNAME', 'superadmin'),
            'password' => env('SIMAQ_ADMIN_PASSWORD', 'password'),
            'status' => UserStatus::Active->value,
        ])->syncRoles([$superAdminRole]);

        $this->call([
            FaqSeeder::class,
            IslamicQuoteSeeder::class,
        ]);
    }
}
