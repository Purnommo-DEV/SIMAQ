<?php

namespace Tests\Feature\Master;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PesertaManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_peserta_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('Master Peserta');
    }

    public function test_teacher_role_cannot_view_peserta_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('peserta.index'))
            ->assertForbidden();
    }

    public function test_participants_table_does_not_have_group_id(): void
    {
        $this->assertFalse(Schema::hasColumn('participants', 'group_id'));
    }

    public function test_admin_can_load_peserta_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Participant::factory()->create([
            'full_name' => 'Ahmad Peserta',
            'gender' => ParticipantGender::Male->value,
        ]);
        Participant::factory()->inactive()->create([
            'full_name' => 'Fatimah Nonaktif',
            'gender' => ParticipantGender::Female->value,
        ]);

        $query = http_build_query([
            'draw' => 4,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'gender' => ParticipantGender::Male->value,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('peserta.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 4)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['full_name' => 'Ahmad Peserta']);
    }

    public function test_admin_can_store_peserta_with_ajax_response(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('peserta.store'), [
                'full_name' => 'Ahmad Abdullah',
                'gender' => ParticipantGender::Male->value,
                'phone' => '081234567890',
                'address' => 'Jl. Halaqoh No. 1',
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data peserta berhasil disimpan.');

        $this->assertDatabaseHas('participants', [
            'full_name' => 'Ahmad Abdullah',
            'gender' => ParticipantGender::Male->value,
            'phone' => '081234567890',
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_store_peserta_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('peserta.store'), [
                'full_name' => '',
                'gender' => 'X',
                'joined_at' => 'bukan-tanggal',
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'gender', 'joined_at', 'status']);
    }

    public function test_duplicate_peserta_identity_is_rejected(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        Participant::factory()->create([
            'full_name' => 'Ahmad Abdullah',
            'gender' => ParticipantGender::Male->value,
            'phone' => '081234567890',
            'joined_at' => '2026-07-04',
        ]);

        $this->actingAs($admin)
            ->postJson(route('peserta.store'), [
                'full_name' => 'Ahmad Abdullah',
                'gender' => ParticipantGender::Male->value,
                'phone' => '081234567890',
                'address' => 'Alamat baru',
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name']);
    }

    public function test_admin_can_show_and_update_peserta(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create([
            'full_name' => 'Nama Lama',
            'gender' => ParticipantGender::Female->value,
        ]);

        $this->actingAs($admin)
            ->getJson(route('peserta.show', $participant))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant.full_name', 'Nama Lama');

        $this->actingAs($admin)
            ->putJson(route('peserta.update', $participant), [
                'full_name' => 'Nama Baru',
                'gender' => ParticipantGender::Male->value,
                'phone' => '089999999999',
                'address' => 'Alamat diperbarui',
                'joined_at' => '2026-07-05',
                'status' => UserStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.participant.full_name', 'Nama Baru');

        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'full_name' => 'Nama Baru',
            'gender' => ParticipantGender::Male->value,
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function test_admin_can_soft_delete_peserta(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('peserta.destroy', $participant))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('participants', [
            'id' => $participant->id,
        ]);
    }

    public function test_teacher_role_cannot_store_peserta(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->postJson(route('peserta.store'), [
                'full_name' => 'Tidak Boleh',
                'gender' => ParticipantGender::Male->value,
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();
    }
}
