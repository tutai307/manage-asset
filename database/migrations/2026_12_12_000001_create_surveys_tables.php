<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A questionnaire the administrator writes for every student or every teacher (AM-064).
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('audience', 10);
            // draft → open ⇄ closed. Questions are fixed once the survey has been opened.
            $table->string('status', 10)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'audience']);
        });

        Schema::create('survey_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('type', 20);
            $table->string('prompt', 500);
            // The choices of a one- or several-choice question; empty for the others.
            $table->json('options')->nullable();
            // A several-choice question may add an "Other: …" box.
            $table->boolean('allows_other')->default(false);
            $table->boolean('required')->default(true);
            $table->timestamps();

            $table->index(['survey_id', 'position']);
        });

        // One person's answers to one survey. Append-only: given once, never edited.
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('submitted_at')->useCurrent();

            $table->unique(['survey_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_response_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_question_id')->constrained()->cascadeOnDelete();
            // Scale: the number 1–5. One choice: the choice. Several: the list. Written: the text.
            $table->json('value');
            // What the person wrote in "Other: …", when the question allows it.
            $table->string('other', 500)->nullable();

            $table->unique(['survey_response_id', 'survey_question_id']);
            $table->index('survey_question_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('survey_questions');
        Schema::dropIfExists('surveys');
    }
};
