<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('schedule_type', 20)
                ->default('occurrence')
                ->after('group_id')
                ->index();
            $table->foreignId('source_schedule_id')
                ->nullable()
                ->after('schedule_type');
            $table->json('meeting_days')
                ->nullable()
                ->after('schedule_date');
            $table->string('meeting_time', 100)
                ->nullable()
                ->after('meeting_days');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->date('schedule_date')->nullable()->change();
            $table->foreign('source_schedule_id')
                ->references('id')
                ->on('schedules')
                ->nullOnDelete();
            $table->unique(
                ['source_schedule_id', 'schedule_date'],
                'schedules_source_date_unique',
            );
        });

        $now = now();

        DB::table('groups')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->each(function (object $group) use ($now) {
                DB::table('schedules')->insert([
                    'group_id' => $group->id,
                    'schedule_type' => 'recurring',
                    'source_schedule_id' => null,
                    'schedule_date' => null,
                    'meeting_days' => json_encode([$group->day], JSON_THROW_ON_ERROR),
                    'meeting_time' => $this->timeRange($group->start_time, $group->end_time),
                    'start_time' => $group->start_time,
                    'end_time' => $group->end_time,
                    'location' => $group->location,
                    'topic' => null,
                    'notes' => null,
                    'status' => $group->status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        DB::table('schedules')
            ->where('schedule_type', 'recurring')
            ->delete();

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropUnique('schedules_source_date_unique');
            $table->dropIndex(['schedule_type']);
            $table->dropForeign(['source_schedule_id']);
            $table->dropColumn([
                'schedule_type',
                'source_schedule_id',
                'meeting_days',
                'meeting_time',
            ]);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->date('schedule_date')->nullable(false)->change();
        });
    }

    private function timeRange(mixed $startTime, mixed $endTime): string
    {
        return substr((string) $startTime, 0, 5).' - '.substr((string) $endTime, 0, 5);
    }
};
