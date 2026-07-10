<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $table->string('name', 150)->index();
            $table->string('location', 150)->nullable();
            $table->string('day', 20)->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['program_id', 'teacher_id']);
            $table->index(['day', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
