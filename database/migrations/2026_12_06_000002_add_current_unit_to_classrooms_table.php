<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            // The Global Success unit the class is studying at school, set by the teacher.
            $table->foreignId('current_unit_id')->nullable()->after('grade')
                ->constrained('curriculum_units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_unit_id');
        });
    }
};
