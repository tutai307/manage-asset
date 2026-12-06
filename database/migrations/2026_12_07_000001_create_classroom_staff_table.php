<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AM-043: who works in a class, and as what (App\Enums\ClassDuty).
        Schema::create('classroom_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('duty', 20);
            $table->timestamps();

            $table->unique(['classroom_id', 'user_id', 'duty']);
            $table->index(['user_id', 'duty']);
        });

        // Nobody loses access: the teacher who owned a class becomes its English teacher.
        $now = now();
        DB::table('classrooms')->whereNotNull('teacher_id')->orderBy('id')->each(function ($classroom) use ($now) {
            DB::table('classroom_staff')->insert([
                'classroom_id' => $classroom->id,
                'user_id' => $classroom->teacher_id,
                'duty' => 'english_teacher',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_staff');
    }
};
