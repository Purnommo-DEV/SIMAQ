<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            RoleCode::SuperAdmin->value => [
                'name' => RoleCode::SuperAdmin->label(),
                'description' => 'Akses penuh seluruh sistem SIMAQ.',
            ],
            RoleCode::Admin->value => [
                'name' => RoleCode::Admin->label(),
                'description' => 'Mengelola data operasional HAQU Halaqoh.',
            ],
            RoleCode::Teacher->value => [
                'name' => RoleCode::Teacher->label(),
                'description' => 'Mengelola absensi dan jurnal pembinaan halaqoh.',
            ],
            RoleCode::Participant->value => [
                'name' => RoleCode::Participant->label(),
                'description' => 'Mengakses halaqah, jadwal, dan riwayat belajar milik sendiri.',
            ],
        ];

        foreach ($roles as $code => $attributes) {
            Role::query()->updateOrCreate(
                ['code' => $code],
                [
                    ...$attributes,
                    'guard_name' => 'web',
                    'status' => UserStatus::Active->value,
                ],
            );
        }
    }
}
