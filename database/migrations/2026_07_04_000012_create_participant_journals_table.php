<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participant_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->foreignId('group_id')->constrained('groups')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->date('journal_date')->index();
            $table->string('topic', 150);
            $table->text('note');
            $table->text('next_target')->nullable();
            $table->timestamps();

            $table->index(['participant_id', 'journal_date']);
            $table->index(['group_id', 'journal_date']);
            $table->index(['teacher_id', 'journal_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_journals');
    }
};
