<?php

namespace App\Actions\Classrooms;

use App\Enums\SkillType;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\SkillExercise;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * AM-061: narrow the school's data to the trial classes in config('school.pilot_classes'). Every
 * other class is removed with the accounts of its students, and the practice history of the trial
 * classes is cleared, so SchoolActivitySeeder can write it again over the trial's own dates.
 *
 * Real practice is protected by username, with the first day the student really used the app: no
 * record of theirs from that day on is touched. Given no day, nothing of theirs is touched at all.
 * A protected account is never deleted either, even when its class is: it is simply left in no
 * class. Teacher accounts are always kept, even when no class is left for them.
 *
 * A teacher's vocabulary check is kept while anything still points at it: the trial classes'
 * assignments are removed so the seeder can set them again on the trial's dates, and a check left
 * with neither an assignment nor an attempt goes with them.
 */
class TrimToPilotClasses
{
    /** The practice an account holds, with the column that dates each row. */
    private const HISTORY = [
        'learning_days' => 'day',
        'exercise_attempts' => 'created_at',
        'pattern_reveals' => 'created_at',
        'flashcard_progress' => 'updated_at',
        'conversations' => 'created_at',
        'user_achievements' => 'earned_at',
    ];

    /**
     * @param  array<string, ?string>  $keep  username => the first day of that student's real practice
     * @param  bool  $dryRun  do the work, report it, then undo it
     * @return array{classes: array<string, int>, students: int, teachers_without_class: int, history: array<string, int>, assignments: int, checks: int, kept: array<string, ?string>, unknown: list<string>}
     */
    public function handle(array $keep = [], bool $dryRun = false): array
    {
        $pilot = (array) config('school.pilot_classes');

        DB::beginTransaction();

        try {
            $pilotClasses = Classroom::query()->withArchived()->whereIn('name', $pilot)->pluck('id');
            $pilotStudents = $this->studentsOf($pilotClasses);
            $protected = User::query()->withTrashed()->whereIn('username', array_keys($keep))->get(['id', 'username']);

            $report = [
                ...$this->removeClassesOutsideTrial($pilot, $pilotStudents->pluck('id')->merge($protected->pluck('id'))),
                ...$this->clearHistory($pilotStudents, $keep),
                ...$this->resetVocabularyChecks($pilotClasses),
                'unknown' => array_values(array_diff(array_keys($keep), $protected->pluck('username')->all())),
                'teachers_without_class' => User::query()
                    ->where('role', UserRole::Teacher->value)
                    ->whereDoesntHave('staffedClassrooms')
                    ->count(),
            ];

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $failure) {
            DB::rollBack();

            throw $failure;
        }

        return $report;
    }

    /**
     * The student accounts enrolled in any of these classes.
     *
     * @param  Collection<int, int>  $classrooms
     * @return Collection<int, User>
     */
    private function studentsOf(Collection $classrooms): Collection
    {
        $enrolled = DB::table('classroom_user')->whereIn('classroom_id', $classrooms)->pluck('user_id')->unique();

        return User::query()->withTrashed()
            ->whereIn('id', $enrolled)
            ->where('role', UserRole::Student->value)
            ->get(['id', 'username']);
    }

    /**
     * Classes outside the trial, with the accounts of the students they alone hold: a student who
     * is also in a trial class keeps their account and only loses the class.
     *
     * @param  list<string>  $pilot
     * @param  Collection<int, int>  $keptAccounts  accounts to leave alone, class or no class
     * @return array{classes: array<string, int>, students: int}
     */
    private function removeClassesOutsideTrial(array $pilot, Collection $keptAccounts): array
    {
        $keptIds = $keptAccounts->all();
        $classes = [];
        $students = 0;

        $outside = Classroom::query()->withArchived()->withTrashed()->whereNotIn('name', $pilot)->get();

        foreach ($outside as $classroom) {
            $leaving = $this->studentsOf(collect([$classroom->id]))
                ->reject(fn (User $student) => in_array($student->id, $keptIds, true));

            foreach ($leaving as $student) {
                // Practice, badges and conversations go with the account (cascading keys).
                $student->forceDelete();
            }

            // Takes the class lists, the staff duties and the class's assignments with it.
            $classroom->forceDelete();

            $classes[$classroom->nameWithYear()] = $leaving->count();
            $students += $leaving->count();
        }

        return ['classes' => $classes, 'students' => $students];
    }

    /**
     * The trial students' practice, minus what each protected student really did.
     *
     * @param  Collection<int, User>  $students
     * @param  array<string, ?string>  $keep
     * @return array{history: array<string, int>, kept: array<string, ?string>}
     */
    private function clearHistory(Collection $students, array $keep): array
    {
        $timezone = config('app.display_timezone');
        $kept = [];
        $groups = [];

        foreach ($students as $student) {
            if (! array_key_exists($student->username, $keep)) {
                $groups['all'][] = $student->id;

                continue;
            }

            $kept[$student->username] = $keep[$student->username];

            if ($keep[$student->username] !== null) {
                $groups[$keep[$student->username]][] = $student->id;
            }
        }

        $history = array_fill_keys(array_keys(self::HISTORY), 0);

        foreach ($groups as $from => $ids) {
            $before = $from === 'all' ? null : CarbonImmutable::parse((string) $from, $timezone)->startOfDay();

            foreach (self::HISTORY as $table => $column) {
                $rows = DB::table($table)->whereIn('user_id', $ids);

                if ($before !== null) {
                    $rows->where($column, '<', $column === 'day' ? $before->toDateString() : $before->utc()->toDateTimeString());
                }

                $history[$table] += $rows->delete();
            }
        }

        return ['history' => $history, 'kept' => $kept];
    }

    /**
     * The trial classes' vocabulary checks: the assignment goes, so the seeder can set it again on
     * the trial's dates, and the check itself only when nothing else points at it.
     *
     * @param  Collection<int, int>  $pilotClasses
     * @return array{assignments: int, checks: int}
     */
    private function resetVocabularyChecks(Collection $pilotClasses): array
    {
        $checks = SkillExercise::query()
            ->whereNotNull('owner_id')
            ->where('skill', SkillType::Language->value)
            ->where('title_en', 'like', 'Unit % vocabulary check')
            ->pluck('id');

        $assignments = DB::table('assignments')
            ->whereIn('skill_exercise_id', $checks)
            ->whereIn('classroom_id', $pilotClasses)
            ->delete();

        $removed = SkillExercise::query()
            ->whereIn('id', $checks)
            ->whereDoesntHave('assignments')
            ->whereDoesntHave('attempts')
            ->delete();

        return ['assignments' => $assignments, 'checks' => $removed];
    }
}
