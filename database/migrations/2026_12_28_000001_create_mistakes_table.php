<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A question a student answered wrong in work set by their teacher, and how far they are in
        // getting it right. The question itself stays in the exercise, so a corrected answer key
        // counts here at once.
        Schema::create('mistakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_question_id')->constrained()->cascadeOnDelete();
            // The latest wrong answer.
            $table->text('last_given')->nullable();
            // Right answers in a row, on separate days.
            $table->unsignedTinyInteger('step')->default(0);
            $table->date('due_on');
            $table->timestamp('reviewed_at')->nullable();
            // Set while the student says they still do not understand the question.
            $table->timestamp('unclear_at')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'exercise_question_id']);
            $table->index(['user_id', 'mastered_at', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mistakes');
    }
};
