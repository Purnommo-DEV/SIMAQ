<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('username', 100)->unique();
            $table->string('gender', 1)->index();
            $table->string('phone', 20);
            $table->text('address')->nullable();
            $table->date('birth_date')->nullable();
            $table->foreignId('group_id')
                ->constrained('groups')
                ->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 20)
                ->default('pending')
                ->index();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('decision_notes')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'status']);
            $table->index(['full_name', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_registrations');
    }
};
