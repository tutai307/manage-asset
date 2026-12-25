<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One short round of mixed questions in a unit. The questions are kept as they were asked,
        // so a round can be resumed and reviewed after the unit's content has changed.
        Schema::create('daily_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_unit_id')->constrained()->cascadeOnDelete();
            $table->json('questions');
            $table->json('queue');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'curriculum_unit_id', 'completed_at']);
            $table->index(['user_id', 'completed_at']);
        });

        // The first answer to each question of a round. Append-only.
        Schema::create('daily_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('question_key', 120);
            $table->string('kind', 20);
            $table->string('focus', 160);
            $table->boolean('is_correct');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['daily_session_id', 'question_key']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_answers');
        Schema::dropIfExists('daily_sessions');
    }
};
