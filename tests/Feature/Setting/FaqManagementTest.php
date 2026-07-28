<?php

namespace Tests\Feature\Setting;

use App\Enums\FaqStatus;
use App\Enums\RoleCode;
use App\Models\Faq;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_faq_index_with_management_area(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Faq::factory()->create([
            'question' => 'Program ini untuk siapa?',
            'answer' => 'Untuk remaja dan dewasa.',
            'category' => 'Pendaftaran',
            'status' => FaqStatus::Active->value,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('faq.index'))
            ->assertOk()
            ->assertSee('FAQ')
            ->assertSee('FAQ Management')
            ->assertSee('Tambah FAQ')
            ->assertSee('Program ini untuk siapa?');
    }

    public function test_teacher_can_view_faq_read_only(): void
    {
        $teacher = User::factory()->withRole(RoleCode::Teacher)->create();
        $faq = Faq::factory()->create([
            'question' => 'Bagaimana jika tidak bisa hadir?',
            'answer' => 'Silakan hadir kembali pada pertemuan berikutnya.',
            'category' => 'Kehadiran',
            'status' => FaqStatus::Active->value,
        ]);

        $this->assertTrue($teacher->can('faq.view'));
        $this->assertFalse($teacher->can('faq.create'));

        $this->actingAs($teacher)
            ->get(route('faq.index'))
            ->assertOk()
            ->assertSee('Bagaimana jika tidak bisa hadir?')
            ->assertDontSee('FAQ Management');

        $this->actingAs($teacher)
            ->postJson(route('faq.store'), [
                'question' => 'Pertanyaan baru?',
                'answer' => 'Jawaban baru.',
                'category' => 'Lainnya',
                'status' => FaqStatus::Active->value,
            ])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->putJson(route('faq.update', $faq), [
                'question' => $faq->question,
                'answer' => $faq->answer,
                'category' => $faq->category,
                'sort_order' => $faq->sort_order,
                'status' => FaqStatus::Inactive->value,
            ])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->deleteJson(route('faq.destroy', $faq))
            ->assertForbidden();
    }

    public function test_admin_can_load_faq_datatable_with_search_filter(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Faq::factory()->create([
            'question' => 'Apakah ada biaya?',
            'answer' => 'Program ini gratis.',
            'category' => 'Pendaftaran',
            'status' => FaqStatus::Active->value,
        ]);
        Faq::factory()->inactive()->create([
            'question' => 'Pertanyaan arsip',
            'answer' => 'Konten nonaktif.',
            'category' => 'Lainnya',
        ]);

        $query = http_build_query([
            'draw' => 7,
            'start' => 0,
            'length' => 10,
            'category' => 'Pendaftaran',
            'status' => FaqStatus::Active->value,
            'search' => ['value' => 'gratis'],
            'order' => [
                ['column' => 2, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('faq.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 7)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['question' => 'Apakah ada biaya?']);
    }

    public function test_admin_can_crud_toggle_reorder_and_soft_delete_faq(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('faq.store'), [
                'question' => 'Apakah mendapat sertifikat?',
                'answer' => 'Saat ini belum.',
                'category' => 'Lainnya',
                'sort_order' => 20,
                'status' => FaqStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.faq.question', 'Apakah mendapat sertifikat?');

        $faq = Faq::query()->where('question', 'Apakah mendapat sertifikat?')->firstOrFail();

        $this->actingAs($admin)
            ->putJson(route('faq.update', $faq), [
                'question' => 'Apakah sertifikat tersedia?',
                'answer' => 'Saat ini sertifikat belum tersedia.',
                'category' => 'Administrasi',
                'sort_order' => 30,
                'status' => FaqStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.faq.status', FaqStatus::Inactive->value);

        $this->actingAs($admin)
            ->putJson(route('faq.toggle-status', $faq))
            ->assertOk()
            ->assertJsonPath('data.faq.status', FaqStatus::Active->value);

        $first = Faq::factory()->create([
            'question' => 'Urutan pertama?',
            'category' => 'Urutan',
            'sort_order' => 10,
            'status' => FaqStatus::Active->value,
        ]);
        $second = Faq::factory()->create([
            'question' => 'Urutan kedua?',
            'category' => 'Urutan',
            'sort_order' => 20,
            'status' => FaqStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('faq.move-up', $second))
            ->assertOk();

        $this->assertDatabaseHas('faqs', [
            'id' => $second->id,
            'sort_order' => 10,
        ]);
        $this->assertDatabaseHas('faqs', [
            'id' => $first->id,
            'sort_order' => 20,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('faq.destroy', $faq))
            ->assertOk();

        $this->assertSoftDeleted('faqs', [
            'id' => $faq->id,
        ]);
    }

    public function test_store_faq_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('faq.store'), [
                'question' => '',
                'answer' => '',
                'category' => '',
                'status' => 'invalid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['question', 'answer', 'category', 'status']);
    }

    public function test_faq_seeder_creates_initial_knowledge_base(): void
    {
        $this->seed(FaqSeeder::class);

        $this->assertDatabaseCount('faqs', 20);
        $this->assertDatabaseHas('faqs', [
            'question' => 'Program ini untuk siapa?',
            'category' => 'Pendaftaran',
            'status' => FaqStatus::Active->value,
        ]);
        $this->assertDatabaseHas('faqs', [
            'question' => 'Setelah lulus Tahsin apakah ada program Tahfidz?',
            'category' => 'Tahfidz',
            'status' => FaqStatus::Active->value,
        ]);
        $this->assertDatabaseMissing('faqs', [
            'category' => 'Kutipan Harian',
        ]);
    }

    public function test_legacy_daily_quote_category_is_rejected_and_hidden_from_faq_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('faq.store'), [
                'question' => 'Kutipan yang salah tempat?',
                'answer' => 'Konten ini harus masuk master kutipan.',
                'category' => Faq::LEGACY_QUOTE_CATEGORY,
                'status' => FaqStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);

        Faq::factory()->create([
            'category' => Faq::LEGACY_QUOTE_CATEGORY,
            'status' => FaqStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->getJson(route('faq.datatable').'?draw=1&start=0&length=10')
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('recordsFiltered', 0);
    }
}
