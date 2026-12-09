<?php

namespace App\Actions\Achievements;

use App\Actions\Progress\BuildStudentProgram;
use App\Enums\Companion;
use App\Enums\MessageRole;
use App\Enums\SkillType;
use App\Models\AchievementCheer;
use App\Models\Assignment;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ExerciseAttempt;
use App\Models\FlashcardProgress;
use App\Models\LearningDay;
use App\Models\RoleplayReview;
use App\Models\UnitVocabulary;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Count what a student has done, as the metrics the badges are measured on (Achievement::goal()).
 * Reads the student's own activity only; nothing is sent anywhere.
 */
class MeasureAchievements
{
    /** A flashcard matching game finished within this time earns the lightning badge. */
    public const FAST_MATCH_MS = 30_000;

    /** Share of an exercise's marks that makes it an "ace" for listening and reading. */
    public const ACE_SHARE = 0.9;

    /** Writing is marked by AI and more open, so its ace bar is a little lower. */
    public const WRITING_ACE_SHARE = 0.8;

    /** Percentage points gained on an exercise over the first attempt that earn "self beat". */
    public const SELF_BEAT_POINTS = 30;

    /** Days without practice after which coming back counts as a comeback. */
    public const COMEBACK_GAP = 7;

    /**
     * @param  ?CarbonImmutable  $asOf  count only what was done up to this moment, to tell when a
     *                                  badge was reached; a flashcard record counts with what it
     *                                  holds now, from the day it was started
     * @return array<string, int>
     */
    public function handle(User $student, ?CarbonImmutable $asOf = null): array
    {
        $timezone = config('app.display_timezone');
        $until = fn ($query, string $column) => $query->when($asOf, fn ($q) => $q->where($column, '<=', $asOf->utc()));

        $days = LearningDay::query()
            ->where('user_id', $student->id)
            ->when($asOf, fn ($q) => $q->where('day', '<=', $asOf->setTimezone($timezone)->toDateString()))
            ->orderBy('day')
            ->pluck('day')
            ->map(fn ($day) => CarbonImmutable::parse($day->toDateString()));

        $flashcards = $until(FlashcardProgress::query(), 'created_at')
            ->where('user_id', $student->id)
            ->get(['curriculum_unit_id', 'known', 'quiz_stars', 'best_match_ms', 'updated_at']);

        $calls = $until(Conversation::query(), 'created_at')
            ->where('user_id', $student->id)
            ->whereHas('messages', fn ($q) => $q->where('role', MessageRole::Student->value))
            ->get(['id', 'companion']);

        $attempts = $until(ExerciseAttempt::query(), 'exercise_attempts.created_at')
            ->where('exercise_attempts.user_id', $student->id)
            ->join('skill_exercises', 'skill_exercises.id', '=', 'exercise_attempts.skill_exercise_id')
            ->orderBy('exercise_attempts.id')
            ->get(['exercise_attempts.skill_exercise_id', 'exercise_attempts.score', 'exercise_attempts.max_score', 'exercise_attempts.created_at', 'skill_exercises.skill'])
            ->groupBy('skill_exercise_id');

        return [
            'longest_streak' => $this->longestRun($days),
            'comeback' => (int) $this->hasComeback($days),
            'weekend' => (int) $this->hasWholeWeekend($days),
            'known_words' => $flashcards->sum(fn (FlashcardProgress $row) => count($row->known ?? [])),
            'three_star_units' => $flashcards->where('quiz_stars', '>=', 3)->count(),
            'fast_match' => (int) $flashcards->contains(fn ($row) => $row->best_match_ms !== null && $row->best_match_ms <= self::FAST_MATCH_MS),
            'units_done' => $this->unitsDone($flashcards),
            'calls' => $calls->count(),
            ...collect(Companion::cases())->mapWithKeys(fn (Companion $companion) => [
                "calls_{$companion->value}" => $calls->where('companion', $companion)->count(),
            ])->all(),
            'perfect_call' => (int) RoleplayReview::query()
                ->whereIn('conversation_id', $calls->pluck('id'))
                ->where('reviewed_count', '>=', 3)
                ->whereColumn('good_count', 'reviewed_count')
                ->exists(),
            'listening_aces' => $this->aces($attempts, SkillType::Listening, self::ACE_SHARE),
            'reading_aces' => $this->aces($attempts, SkillType::Reading, self::ACE_SHARE),
            'writing_aces' => $this->aces($attempts, SkillType::Writing, self::WRITING_ACE_SHARE),
            'self_beat' => (int) $attempts->contains(function (Collection $tries) {
                $shares = $tries->map(fn ($try) => $this->share($try));

                return $shares->count() > 1 && ($shares->slice(1)->max() - $shares->first()) * 100 >= self::SELF_BEAT_POINTS;
            }),
            'on_time' => $this->onTime($student, $attempts),
            'cheers_given' => $until(AchievementCheer::query(), 'created_at')->where('user_id', $student->id)->count(),
            'cheers_received' => $until(AchievementCheer::query(), 'created_at')
                ->whereHas('achievement', fn ($q) => $q->where('user_id', $student->id))
                ->count(),
            'all_rounder' => (int) $this->allRounder($student, $flashcards, $attempts, $timezone, $asOf),
        ];
    }

    /**
     * @param  Collection<int, CarbonImmutable>  $days  sorted
     */
    private function longestRun(Collection $days): int
    {
        $longest = 0;
        $run = 0;
        $previous = null;

        foreach ($days as $day) {
            $run = $previous !== null && $previous->addDay()->isSameDay($day) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $day;
        }

        return $longest;
    }

    /**
     * Back after at least a week away, and then three days in a row.
     *
     * @param  Collection<int, CarbonImmutable>  $days  sorted
     */
    private function hasComeback(Collection $days): bool
    {
        $days = $days->values();

        for ($i = 1; $i + 2 < $days->count(); $i++) {
            $away = $days[$i - 1]->diffInDays($days[$i]) - 1;

            if ($away >= self::COMEBACK_GAP
                && $days[$i]->addDay()->isSameDay($days[$i + 1])
                && $days[$i]->addDays(2)->isSameDay($days[$i + 2])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Practised on both the Saturday and the Sunday of one weekend.
     *
     * @param  Collection<int, CarbonImmutable>  $days
     */
    private function hasWholeWeekend(Collection $days): bool
    {
        $set = $days->map(fn (CarbonImmutable $day) => $day->toDateString())->flip();

        return $days->contains(fn (CarbonImmutable $day) => $day->isSaturday() && $set->has($day->addDay()->toDateString()));
    }

    /**
     * @param  Collection<int, FlashcardProgress>  $flashcards
     */
    private function unitsDone(Collection $flashcards): int
    {
        $words = UnitVocabulary::query()
            ->whereIn('curriculum_unit_id', $flashcards->pluck('curriculum_unit_id'))
            ->selectRaw('curriculum_unit_id, count(*) as total')
            ->groupBy('curriculum_unit_id')
            ->pluck('total', 'curriculum_unit_id');

        return $flashcards->filter(function (FlashcardProgress $row) use ($words) {
            $total = (int) ($words[$row->curriculum_unit_id] ?? 0);

            return BuildStudentProgram::isFinished($total, min($total, count($row->known ?? [])), (int) $row->quiz_stars);
        })->count();
    }

    /**
     * @param  Collection<int, Collection<int, ExerciseAttempt>>  $attempts  by exercise
     */
    private function aces(Collection $attempts, SkillType $skill, float $share): int
    {
        return $attempts
            ->filter(fn (Collection $tries) => $tries->first()->skill === $skill->value
                && $tries->contains(fn ($try) => $this->share($try) >= $share))
            ->count();
    }

    private function share(ExerciseAttempt $attempt): float
    {
        return $attempt->max_score > 0 ? $attempt->score / $attempt->max_score : 0.0;
    }

    /**
     * Assigned exercises with a due date that the student first handed in before it.
     *
     * @param  Collection<int, Collection<int, ExerciseAttempt>>  $attempts  by exercise
     */
    private function onTime(User $student, Collection $attempts): int
    {
        if ($attempts->isEmpty()) {
            return 0;
        }

        return Assignment::query()
            ->whereIn('classroom_id', $student->classrooms()->select('classrooms.id'))
            ->whereIn('skill_exercise_id', $attempts->keys())
            ->whereNotNull('due_at')
            ->get(['skill_exercise_id', 'due_at'])
            ->filter(fn (Assignment $assignment) => $attempts[$assignment->skill_exercise_id]->first()->created_at->lte($assignment->due_at))
            ->unique('skill_exercise_id')
            ->count();
    }

    /**
     * One day with flashcards, an exercise and a role-play call. Flashcard records keep only
     * their latest day, so an earlier all-round day may be missed.
     *
     * @param  Collection<int, FlashcardProgress>  $flashcards
     * @param  Collection<int, Collection<int, ExerciseAttempt>>  $attempts
     */
    private function allRounder(User $student, Collection $flashcards, Collection $attempts, string $timezone, ?CarbonImmutable $asOf): bool
    {
        if ($flashcards->isEmpty() || $attempts->isEmpty()) {
            return false;
        }

        $local = fn ($at) => $at?->copy()->setTimezone($timezone)->toDateString();

        $flashcardDays = $flashcards->map(fn ($row) => $local($row->updated_at))->filter()->flip();
        $exerciseDays = $attempts->flatten()->map(fn ($try) => $local($try->created_at))->flip();

        return ConversationMessage::query()
            ->whereHas('conversation', fn ($q) => $q->where('user_id', $student->id))
            ->where('role', MessageRole::Student->value)
            ->when($asOf, fn ($q) => $q->where('created_at', '<=', $asOf->utc()))
            ->pluck('created_at')
            ->map($local)
            ->contains(fn ($day) => $flashcardDays->has($day) && $exerciseDays->has($day));
    }
}
