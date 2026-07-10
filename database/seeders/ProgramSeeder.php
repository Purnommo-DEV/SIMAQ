<?php

namespace Database\Seeders;

use App\Enums\ProgramCode;
use App\Enums\UserStatus;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        Program::query()->updateOrCreate(
            ['code' => ProgramCode::Halaqoh->value],
            [
                'name' => ProgramCode::Halaqoh->label(),
                'description' => 'Program halaqoh SIMAQ V1.',
                'status' => UserStatus::Active->value,
            ],
        );
    }
}
