<?php

namespace Database\Seeders;

use App\Enums\MemberGender;
use App\Models\Group;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teachers = Teacher::all();

        if ($teachers->isEmpty()) {
            $teachers = Teacher::factory(5)->create();
        }

        Group::factory(5)->recycle($teachers)->create()
            ->each(function (Group $group, int $index) {
                $group->update([
                    'audience_gender' => $index % 2 === 0
                        ? MemberGender::Male->value
                        : MemberGender::Female->value,
                ]);
            });
    }
}
