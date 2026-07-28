<?php

namespace Tests\Feature\Master;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteDisplayMode;
use App\Enums\IslamicQuoteStatus;
use App\Enums\RoleCode;
use App\Models\Faq;
use App\Models\IslamicQuote;
use App\Models\User;
use App\Services\IslamicQuoteService;
use Database\Seeders\IslamicQuoteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IslamicQuoteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_filter_toggle_and_soft_delete_islamic_quotes(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('islamic-quotes.store'), [
                'title' => 'Kemudahan Setelah Kesulitan',
                'quote_text' => 'Sesungguhnya bersama kesulitan ada kemudahan.',
                'reference' => 'QS. Al-Insyirah : 6',
                'category' => IslamicQuoteCategory::Quran->value,
                'status' => IslamicQuoteStatus::Active->value,
                'display_order' => 10,
                'published_at' => null,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.quote.category', IslamicQuoteCategory::Quran->value);

        $quote = IslamicQuote::query()
            ->where('title', 'Kemudahan Setelah Kesulitan')
            ->firstOrFail();

        $query = http_build_query([
            'draw' => 8,
            'start' => 0,
            'length' => 10,
            'category' => IslamicQuoteCategory::Quran->value,
            'status' => IslamicQuoteStatus::Active->value,
            'search' => ['value' => 'kesulitan'],
            'order' => [
                ['column' => 5, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('islamic-quotes.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 8)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['reference' => 'QS. Al-Insyirah : 6']);

        $this->actingAs($admin)
            ->putJson(route('islamic-quotes.update', $quote), [
                'title' => 'Bersama Kesulitan',
                'quote_text' => 'Sesungguhnya bersama kesulitan ada kemudahan.',
                'reference' => 'QS. Al-Insyirah : 6',
                'category' => IslamicQuoteCategory::Quran->value,
                'status' => IslamicQuoteStatus::Inactive->value,
                'display_order' => 20,
                'published_at' => '2026-07-26 06:00:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.quote.status', IslamicQuoteStatus::Inactive->value);

        $this->actingAs($admin)
            ->putJson(route('islamic-quotes.toggle-status', $quote))
            ->assertOk()
            ->assertJsonPath('data.quote.status', IslamicQuoteStatus::Active->value);

        $this->actingAs($admin)
            ->deleteJson(route('islamic-quotes.destroy', $quote))
            ->assertOk();

        $this->assertSoftDeleted('islamic_quotes', ['id' => $quote->id]);
    }

    public function test_display_order_mode_selects_first_published_active_quote(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        IslamicQuote::factory()->create([
            'quote_text' => 'Urutan kedua.',
            'display_order' => 20,
            'published_at' => null,
        ]);
        $first = IslamicQuote::factory()->create([
            'quote_text' => 'Urutan pertama.',
            'display_order' => 10,
            'published_at' => '2026-07-25 09:00:00',
        ]);
        IslamicQuote::factory()->inactive()->create([
            'quote_text' => 'Tidak boleh dipilih.',
            'display_order' => 1,
        ]);
        IslamicQuote::factory()->create([
            'quote_text' => 'Belum terbit.',
            'display_order' => 2,
            'published_at' => '2026-07-27 09:00:00',
        ]);

        $this->actingAs($admin)
            ->putJson(route('islamic-quotes.display-mode'), [
                'display_mode' => IslamicQuoteDisplayMode::DisplayOrder->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.display_mode', IslamicQuoteDisplayMode::DisplayOrder->value);

        $selected = app(IslamicQuoteService::class)->currentQuote(Carbon::now());

        $this->assertNotNull($selected);
        $this->assertSame($first->id, $selected->id);
    }

    public function test_quote_is_private_to_teacher_and_member_dashboards_and_faq_remains_independent(): void
    {
        $quote = IslamicQuote::factory()->create([
            'quote_text' => 'Kutipan privat dashboard.',
            'reference' => 'Hikmah HAQU',
            'category' => IslamicQuoteCategory::Hikmah->value,
        ]);
        Faq::factory()->create([
            'question' => 'Pertanyaan publik mandiri?',
            'answer' => 'Jawaban FAQ mandiri.',
        ]);

        $teacher = User::factory()->withRole(RoleCode::Teacher)->create();
        [$member] = $this->createMember([], ['name' => 'User Kutipan']);

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inspirasi Hari Ini')
            ->assertSee($quote->quote_text)
            ->assertSee($quote->reference);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inspirasi Hari Ini')
            ->assertSee($quote->quote_text);

        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($quote->quote_text);

        $this->get(route('public.faq'))
            ->assertOk()
            ->assertSee('Pertanyaan publik mandiri?')
            ->assertDontSee($quote->quote_text);
    }

    public function test_empty_quote_dashboard_uses_exact_fallback_and_teacher_cannot_manage_quotes(): void
    {
        $teacher = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada kutipan yang tersedia.');

        $this->actingAs($teacher)
            ->get(route('islamic-quotes.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->postJson(route('islamic-quotes.store'), [
                'quote_text' => 'Tidak boleh tersimpan.',
                'reference' => 'HAQU',
                'category' => IslamicQuoteCategory::Hikmah->value,
                'status' => IslamicQuoteStatus::Active->value,
            ])
            ->assertForbidden();
    }

    public function test_islamic_quote_seeder_is_independent_from_faq(): void
    {
        $this->seed(IslamicQuoteSeeder::class);

        $this->assertDatabaseCount('islamic_quotes', 4);
        $this->assertDatabaseCount('faqs', 0);
        $this->assertDatabaseHas('islamic_quote_settings', [
            'id' => 1,
            'display_mode' => IslamicQuoteDisplayMode::Random->value,
        ]);
    }
}
