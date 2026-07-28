<?php

use App\Enums\IslamicQuoteDisplayMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('islamic_quote_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('display_mode', 20)->default(IslamicQuoteDisplayMode::Random->value);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('islamic_quote_settings')->insert([
            'id' => 1,
            'display_mode' => IslamicQuoteDisplayMode::Random->value,
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('islamic_quote_settings');
    }
};
