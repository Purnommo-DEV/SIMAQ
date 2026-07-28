<?php

use App\Enums\IslamicQuoteStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('islamic_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255)->nullable();
            $table->text('quote_text');
            $table->string('reference', 255);
            $table->string('category', 20)->index();
            $table->string('status', 20)->default(IslamicQuoteStatus::Active->value)->index();
            $table->unsignedInteger('display_order')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['category', 'status']);
            $table->index(['status', 'display_order']);
        });

        $this->migrateLegacyFaqQuotes();
    }

    public function down(): void
    {
        Schema::dropIfExists('islamic_quotes');
    }

    private function migrateLegacyFaqQuotes(): void
    {
        if (! Schema::hasTable('faqs')) {
            return;
        }

        $legacyQuotes = DB::table('faqs')
            ->where('category', 'Kutipan Harian')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        if ($legacyQuotes->isEmpty()) {
            return;
        }

        foreach ($legacyQuotes as $legacyQuote) {
            $reference = trim((string) $legacyQuote->answer);

            DB::table('islamic_quotes')->insert([
                'title' => null,
                'quote_text' => (string) $legacyQuote->question,
                'reference' => $reference !== '' ? $reference : 'HAQU',
                'category' => $this->legacyCategory($reference),
                'status' => (string) ($legacyQuote->status ?: IslamicQuoteStatus::Inactive->value),
                'display_order' => (int) $legacyQuote->sort_order,
                'published_at' => null,
                'created_by' => $legacyQuote->created_by,
                'updated_by' => $legacyQuote->updated_by,
                'created_at' => $legacyQuote->created_at,
                'updated_at' => $legacyQuote->updated_at,
            ]);
        }

        DB::table('faqs')
            ->where('category', 'Kutipan Harian')
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function legacyCategory(string $reference): string
    {
        return str_starts_with(strtoupper($reference), 'HR.')
            ? 'hadith'
            : 'hikmah';
    }
};
