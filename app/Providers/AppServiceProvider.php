<?php

namespace App\Providers;

use App\Actions\Progress\RecordLearningDay;
use App\Enums\MessageRole;
use App\Models\ConversationMessage;
use App\Models\DailyAnswer;
use App\Models\ExerciseAttempt;
use App\Models\FlashcardProgress;
use App\Models\PatternReveal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The student interface (AM-036). The layout picks the theme the same way.
        // AM-038: a flashcard session asks for many short clips at once; a script asking for
        // thousands of new sentences is slowed down, since each one costs the server Piper time.
        RateLimiter::for('speech', fn (Request $request) => Limit::perMinute(300)->by((string) ($request->user()?->id ?? $request->ip())));

        // The learning streak counts every kind of practice, on the day it happened.
        ExerciseAttempt::created(fn (ExerciseAttempt $attempt) => app(RecordLearningDay::class)->handle($attempt->user_id, $attempt->created_at));
        PatternReveal::created(fn (PatternReveal $reveal) => app(RecordLearningDay::class)->handle($reveal->user_id, $reveal->created_at));
        FlashcardProgress::saved(fn (FlashcardProgress $progress) => app(RecordLearningDay::class)->handle($progress->user_id, $progress->updated_at));
        DailyAnswer::created(fn (DailyAnswer $answer) => app(RecordLearningDay::class)->handle($answer->user_id, $answer->created_at));
        ConversationMessage::created(function (ConversationMessage $message) {
            if ($message->role === MessageRole::Student) {
                app(RecordLearningDay::class)->handle($message->conversation()->value('user_id'), $message->created_at);
            }
        });

        Blade::if('learn', fn () => auth()->check() && ! auth()->user()->role->canTeach());
    }
}
