<?php

use App\Enums\UserStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('teacher_user_id')
                ->nullable()
                ->after('teacher_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['program_id', 'teacher_user_id']);
        });

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->foreignId('teacher_user_id')
                ->nullable()
                ->after('teacher_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['teacher_user_id', 'meeting_date']);
        });

        Schema::table('participant_journals', function (Blueprint $table) {
            $table->foreignId('teacher_user_id')
                ->nullable()
                ->after('teacher_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['teacher_user_id', 'journal_date']);
        });

        Schema::create('participant_teacher_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('assigned_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->string('status', 20)->default(UserStatus::Active->value)->index();
            $table->timestamps();

            $table->index(['participant_id', 'user_id', 'status'], 'participant_teacher_user_lookup_index');
        });

        $this->backfillTeacherUserColumns();
        $this->backfillParticipantAssignments();
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_teacher_user');

        Schema::table('participant_journals', function (Blueprint $table) {
            $table->dropIndex(['teacher_user_id', 'journal_date']);
            $table->dropConstrainedForeignId('teacher_user_id');
        });

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dropIndex(['teacher_user_id', 'meeting_date']);
            $table->dropConstrainedForeignId('teacher_user_id');
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropIndex(['program_id', 'teacher_user_id']);
            $table->dropConstrainedForeignId('teacher_user_id');
        });
    }

    private function backfillTeacherUserColumns(): void
    {
        $teacherUserIds = DB::table('users')
            ->whereNotNull('teacher_id')
            ->pluck('id', 'teacher_id');

        foreach ($teacherUserIds as $teacherId => $userId) {
            DB::table('groups')
                ->where('teacher_id', $teacherId)
                ->whereNull('teacher_user_id')
                ->update(['teacher_user_id' => $userId]);

            DB::table('attendance_sessions')
                ->where('teacher_id', $teacherId)
                ->whereNull('teacher_user_id')
                ->update(['teacher_user_id' => $userId]);

            DB::table('participant_journals')
                ->where('teacher_id', $teacherId)
                ->whereNull('teacher_user_id')
                ->update(['teacher_user_id' => $userId]);
        }
    }

    private function backfillParticipantAssignments(): void
    {
        $now = now();

        DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->whereNotNull('groups.teacher_user_id')
            ->orderBy('group_members.id')
            ->select([
                'group_members.participant_id',
                'groups.teacher_user_id',
                'group_members.joined_at',
                'group_members.left_at',
                'group_members.status',
            ])
            ->get()
            ->each(function (object $membership) use ($now) {
                $exists = DB::table('participant_teacher_user')
                    ->where('participant_id', $membership->participant_id)
                    ->where('user_id', $membership->teacher_user_id)
                    ->where('assigned_at', $membership->joined_at)
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table('participant_teacher_user')->insert([
                    'participant_id' => $membership->participant_id,
                    'user_id' => $membership->teacher_user_id,
                    'assigned_at' => $membership->joined_at,
                    'ended_at' => $membership->left_at,
                    'status' => $membership->status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }
};
