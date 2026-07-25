<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->string('audience_gender', 1)
                ->nullable()
                ->after('name')
                ->index();
        });

        DB::table('groups')
            ->where(function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%akhwat%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%muslimah%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%perempuan%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%wanita%']);
            })
            ->update(['audience_gender' => 'P']);

        DB::table('groups')
            ->whereNull('audience_gender')
            ->where(function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%ikhwan%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%muslimin%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%laki%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%pria%']);
            })
            ->update(['audience_gender' => 'L']);
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropIndex(['audience_gender']);
            $table->dropColumn('audience_gender');
        });
    }
};
