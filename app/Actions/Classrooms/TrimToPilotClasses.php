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
use RuntimeException;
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
 * Nothing is deleted until the whole job is known to be safe: an empty trial list, a trial class
 * that no class in the database answers to, or a protected username that matches no account, each
 * stop the job with nothing changed. Protection is held by account id, never by the spelling of a
 * username, so a username given in another case protects the same records the account keeps.
 *
 * A teacher's vocabulary check is kept while anything still points at it: the trial classes'
 * assignments are removed so the seeder can set them again on the trial's dates, and a check left
 * with neither an assignment nor an attempt goes with them. Only the seeder's own checks are
 * matched, by the English and Vietnamese titles it writes, so a teacher's own work is never caught.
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
     * @return array{classes: array<string, int>, students: int, teachers_without_class: int, orphan_accounts: int, history: array<string, int>, assignments: int, checks: int, kept: array<string, ?string>}
     *
     * @throws RuntimeException when the job is not safe to run
     */
    public function handle(array $keep = [], bool $dryRun = false): array
    {
        $pilot = (array) config('school.pilot_classes');

        if ($pilot === []) {
            throw new RuntimeException('No trial class in config/school.php: that would remove every class.');
        }

        DB::beginTransaction();

        try {
            $pilotClasses = $this->pilotClasses($pilot);
            $pilotStudents = $this->studentsOf($pilotClasses);
            $protected = $this->protectedAccounts($keep);

            $report = [
                ...$this->removeClassesOutsideTrial($pilot, $pilotStudents->pluck('id')->merge(array_keys($protected))),
                ...$this->clearHistory($pilotStudents, $protected),
                ...$this->resetVocabularyChecks($pilotClasses),
                'teachers_without_class' => User::query()
                    ->where('role', UserRole::Teacher->value)
                    ->whereDoesntHave('staffedClassrooms')
                    ->count(),
                // Students a teacher took out of a class earlier: outside the trial, but their
                // account was closed rather than deleted, so this job leaves them as they are.
                'orphan_accounts' => User::query()->onlyTrashed()
                    ->where('role', UserRole::Student->value)
                    ->whereDoesntHave('classrooms')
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
     * The classes of this school year the trial names, refusing the job when one of them answers to
     * no class: a trial class the list spells differently would otherwise be removed as an outsider.
     *
     * @param  list<string>  $pilot
     * @return Collection<int, int>
     */
    private function pilotClasses(array $pilot): Collection
    {
        $classes = Classroom::query()->whereIn('name', $pilot)->pluck('id', 'name');
        $found = $classes->keys()->map(fn (string $name) => mb_strtolower($name))->all();
        $missing = array_values(array_filter($pilot, fn (string $name) => ! in_array(mb_strtolower($name), $found, true)));

        if ($missing !== []) {
            throw new RuntimeException('No class of this school year is named '.implode(', ', $missing)
                .': check config/school.php against the class names in the database.');
        }

        return $classes->values();
    }

    /**
     * The accounts to leave alone, as id => the first day of their real practice. Held by id, so a
     * username in another case cannot protect the account from deletion while losing its history.
     *
     * @param  array<string, ?string>  $keep
     * @return array<int, ?string>
     */
    private function protectedAccounts(array $keep): array
    {
        $wanted = [];
        foreach ($keep as $username => $day) {
            $wanted[mb_strtolower(trim($username))] = $day;
        }

        $accounts = [];
        $found = [];

        foreach (User::query()->withTrashed()->whereIn('username', array_keys($keep))->get(['id', 'username']) as $user) {
            $key = mb_strtolower($user->username);

            if (array_key_exists($key, $wanted)) {
                $accounts[$user->id] = $wanted[$key];
                $found[] = $key;
            }
        }

        $unknown = array_values(array_diff(array_keys($wanted), $found));

        if ($unknown !== []) {
            throw new RuntimeException('No account has the username '.implode(', ', $unknown)
                .': nothing was changed. Check the spelling of --keep.');
        }

        return $accounts;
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
     * is also in a trial class, and a protected student, keep their account and only lose the class.
     *
     * @param  list<string>  $pilot
     * @param  Collection<int, int>  $keptAccounts
     * @return array{classes: array<string, int>, students: int}
     */
    private function removeClassesOutsideTrial(array $pilot, Collection $keptAccounts): array
    {
        $keptIds = $keptAccounts->all();
        $classes = [];
        $deleted = [];

        $outside = Classroom::query()->withArchived()->withTrashed()->whereNotIn('name', $pilot)->get();

        foreach ($outside as $classroom) {
            $leaving = $this->studentsOf(collect([$classroom->id]))
                ->reject(fn (User $student) => in_array($student->id, $keptIds, true));

            foreach ($leaving as $student) {
                // Practice, badges and conversations go with the account (cascading keys).
                $student->forceDelete();
                $deleted[] = $student->id;
            }

            // Takes the class lists, the staff duties and the class's assignments with it.
            $classroom->forceDelete();

            $classes[$classroom->nameWithYear()] = $leaving->count();
        }

        // Sessions have no foreign key, so a deleted account's last sign-in would otherwise keep
        // its address and browser on record.
        foreach (array_chunk($deleted, 500) as $chunk) {
            DB::table('sessions')->whereIn('user_id', $chunk)->delete();
        }

        return ['classes' => $classes, 'students' => count($deleted)];
    }

    /**
     * The trial students' practice, minus what each protected student really did.
     *
     * @param  Collection<int, User>  $students
     * @param  array<int, ?string>  $protected
     * @return array{history: array<string, int>, kept: array<string, ?string>}
     */
    private function clearHistory(Collection $students, array $protected): array
    {
        $timezone = config('app.display_timezone');
        $kept = [];
        $groups = [];

        foreach ($students as $student) {
            if (! array_key_exists($student->id, $protected)) {
                $groups['all'][] = $student->id;

                continue;
            }

            $kept[$student->username] = $protected[$student->id];

            if ($protected[$student->id] !== null) {
                $groups[$protected[$student->id]][] = $student->id;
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
     * the trial's dates, and the check itself only when nothing else points at it. Matched by both
     * titles the seeder writes, so a check a teacher wrote by hand is left alone.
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
            ->where('title_vi', 'like', 'Ôn từ vựng Unit %')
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
