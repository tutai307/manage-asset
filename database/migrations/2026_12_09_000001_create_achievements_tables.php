<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A badge a student earned (App\Enums\Achievement), or one a teacher gave with a preset
        // reason. A badge is never taken back; the student may hide it from the class feed.
        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('achievement', 40);
            // The teacher's preset reason for a teacher badge; empty for every other badge.
            $table->string('reason', 30)->default('');
            $table->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            // False for badges given at launch for earlier practice, so the feed is not flooded.
            $table->boolean('in_feed')->default(true);
            $table->boolean('hidden_by_student')->default(false);
            $table->boolean('hidden_by_teacher')->default(false);
            $table->timestamp('seen_at')->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('earned_at')->useCurrent();

            $table->unique(['user_id', 'achievement', 'reason']);
            $table->index('earned_at');
        });

        // A classmate's reaction (an emoji) or cheer (a preset bilingual sentence) on a badge.
        // Never free text. One of each per classmate per badge.
        Schema::create('achievement_cheers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_achievement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('value', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_achievement_id', 'user_id', 'kind']);
        });

        Schema::table('users', function (Blueprint $table) {
            // When the student last opened their congratulations: newer ones light the bell.
            $table->timestamp('cheers_seen_at')->nullable();
        });

        Schema::table('classrooms', function (Blueprint $table) {
            // A teacher can turn classmates' reactions and cheers off for the class.
            $table->boolean('cheers_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('classrooms', fn (Blueprint $table) => $table->dropColumn('cheers_enabled'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('cheers_seen_at'));
        Schema::dropIfExists('achievement_cheers');
        Schema::dropIfExists('user_achievements');
    }
};
