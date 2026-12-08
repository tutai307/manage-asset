<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Class rights now come from classroom_staff (ADR-0009); the single owner column is retired.
     */
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
            $table->dropIndex(['teacher_id', 'name']);
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropColumn('teacher_id');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->foreignId('teacher_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        // Restore an owner from the first English teacher of each class.
        DB::table('classroom_staff')->where('duty', 'english_teacher')->orderBy('id')->each(function ($row) {
            DB::table('classrooms')->where('id', $row->classroom_id)->whereNull('teacher_id')->update(['teacher_id' => $row->user_id]);
        });
    }
};
