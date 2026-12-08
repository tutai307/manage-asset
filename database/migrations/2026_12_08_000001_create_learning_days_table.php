<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per student per day on which they practised anything: the learning streak and
        // the class streak race are counted from it. Append-only.
        Schema::create('learning_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unique(['user_id', 'day']);
            $table->index('day');
        });

        // Days already studied before this table existed. Flashcard progress keeps only its
        // latest day, so earlier flashcard-only days cannot be recovered.
        $timezone = config('app.display_timezone');
        $sources = [
            DB::table('exercise_attempts')->select('user_id', 'created_at as at'),
            DB::table('pattern_reveals')->select('user_id', 'created_at as at'),
            DB::table('flashcard_progress')->select('user_id', 'updated_at as at'),
            DB::table('conversation_messages')
                ->join('conversations', 'conversations.id', '=', 'conversation_messages.conversation_id')
                ->where('conversation_messages.role', 'student')
                ->select('conversations.user_id', 'conversation_messages.created_at as at'),
        ];

        foreach ($sources as $source) {
            $source->whereNotNull('user_id')->orderBy('user_id')->chunk(1000, function ($rows) use ($timezone) {
                $days = collect($rows)
                    ->filter(fn ($row) => $row->at !== null)
                    ->map(fn ($row) => [
                        'user_id' => $row->user_id,
                        'day' => Carbon::parse($row->at, 'UTC')->setTimezone($timezone)->toDateString(),
                    ])
                    ->unique(fn ($row) => $row['user_id'].'|'.$row['day'])
                    ->values()
                    ->all();

                DB::table('learning_days')->insertOrIgnore($days);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_days');
    }
};
