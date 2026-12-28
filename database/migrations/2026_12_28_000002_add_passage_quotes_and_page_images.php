<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercise_questions', function (Blueprint $table) {
            // The part of the exercise's passage the question is about, copied exactly; one per line.
            $table->text('passage_quote')->nullable()->after('explanation_vi');
        });

        Schema::create('exercise_page_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            // Base64 JPEG. Kept here because the server's own disk is emptied at every deployment.
            $table->longText('image');
            $table->boolean('show_to_students')->default(false);
            $table->timestamps();

            $table->index(['skill_exercise_id', 'number']);
        });

        // A mistake can now be tried again at once, not from the next day.
        DB::table('mistakes')->where('step', 0)->whereNull('mastered_at')
            ->update(['due_on' => now(config('app.display_timezone'))->toDateString()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_page_images');
        Schema::table('exercise_questions', fn (Blueprint $table) => $table->dropColumn('passage_quote'));
    }
};
