<?php

namespace Tests\Feature\Activity;

use App\Enums\RoleCode;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantJournal;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelinePesertaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_timeline_peserta_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('timeline-peserta.index'))
            ->assertOk()
            ->assertSee('Timeline Peserta');
    }

    public function test_teacher_can_view_timeline_index_without_master_peserta_index(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();

        $this->actingAs($teacherUser)
            ->get(route('timeline-peserta.index'))
            ->assertOk()
            ->assertSee('Timeline Peserta');

        $this->actingAs($teacherUser)
            ->get(route('peserta.index'))
            ->assertForbidden();
    }

    public function test_admin_can_load_timeline_peserta_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Timeline']);
        $otherParticipant = Participant::factory()->create(['full_name' => 'Budi Lain']);

        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Pertama',
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'journal_date' => '2026-07-05',
            'topic' => 'Jurnal Kedua',
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $otherParticipant->id,
            'journal_date' => '2026-07-06',
            'topic' => 'Jurnal Lain',
        ]);

        $query = http_build_query([
            'draw' => 13,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('timeline-peserta.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 13)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'full_name' => 'Ahmad Timeline',
                'journals_count' => 2,
                'latest_journal' => '05/07/2026',
            ]);
    }

    public function test_teacher_datatable_is_limited_to_own_participants(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id]);
        $ownParticipant = Participant::factory()->create(['full_name' => 'Peserta Sendiri']);
        $otherParticipant = Participant::factory()->create(['full_name' => 'Peserta Lain']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $ownParticipant->id,
        ]);
        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $otherParticipant->id,
        ]);

        $query = http_build_query([
            'draw' => 14,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('timeline-peserta.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['full_name' => 'Peserta Sendiri'])
            ->assertJsonMissing(['full_name' => 'Peserta Lain']);
    }

    public function test_teacher_can_view_cross_group_timeline_for_own_participant(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Halaqoh Lain']);
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Timeline']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $participant->id,
        ]);

        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Sendiri',
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'journal_date' => '2026-07-05',
            'topic' => 'Jurnal Guru Lain',
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('timeline-peserta.show', $participant))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant.full_name', 'Ahmad Timeline')
            ->assertJsonCount(2, 'data.journals')
            ->assertJsonFragment(['topic' => 'Jurnal Sendiri'])
            ->assertJsonFragment(['topic' => 'Jurnal Guru Lain']);
    }

    public function test_teacher_cannot_view_unrelated_participant_timeline(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();
        $participant = Participant::factory()->create();

        $this->actingAs($teacherUser)
            ->getJson(route('timeline-peserta.show', $participant))
            ->assertForbidden();
    }
}
