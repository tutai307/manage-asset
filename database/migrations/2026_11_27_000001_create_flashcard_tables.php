<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One deck per unit. The words themselves are the unit's approved vocabulary; the deck only
        // adds what the AI drafted on top (emoji, IPA, an example sentence) and the grammar cards,
        // and none of it reaches students until a teacher publishes it.
        Schema::create('flashcard_decks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_unit_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->json('cards');      // lower-cased word => {emoji, ipa, example_en, example_vi}
            $table->json('grammar');    // list of {title, formula[], explanation_vi, examples[], tip_vi, quiz[]}
            $table->string('model', 100)->nullable();
            $table->timestamps();
        });

        // A student's flashcard record for a unit. Kept per unit and per word, not per deck, so a
        // teacher regenerating the deck or editing the word list does not wipe what was learned.
        Schema::create('flashcard_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_unit_id')->constrained()->cascadeOnDelete();
            $table->json('known');
            $table->unsignedTinyInteger('quiz_stars')->default(0);
            $table->unsignedInteger('best_match_ms')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'curriculum_unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flashcard_progress');
        Schema::dropIfExists('flashcard_decks');
    }
};
