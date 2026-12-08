<?php

namespace App\Actions\Classrooms;

use App\Models\Classroom;
use App\Models\User;
use App\Services\SchoolYear;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Move a class's students into the next school year (discovery Session 30). Each student goes to a
 * class of the next year (usually the one a grade up, or the same grade for a student who repeats
 * the year) or leaves school after grade 9, which locks their account. The old class is archived:
 * nobody works in it any more, and its assignments and marks stay visible. Everything a student
 * earned (badges, streak, known words, history) belongs to the student and goes with them.
 */
class PromoteClassroom
{
    public const GRADUATE = 'graduate';

    public const NEW_CLASS = 'new';

    /**
     * @param  array<int, string|int>  $placements  student id => a next-year class id, NEW_CLASS or GRADUATE
     * @param  string|null  $newClassName  name of the class NEW_CLASS creates, a grade up
     * @return array{moved: int, graduated: int, created: Classroom|null}
     *
     * @throws InvalidArgumentException when the placements do not cover the class or name a class
     *                                  outside the next school year
     */
    public function handle(Classroom $source, array $placements, ?string $newClassName = null): array
    {
        if ($source->isArchived()) {
            throw new InvalidArgumentException('The class is already archived.');
        }

        $studentIds = $source->students()->pluck('users.id')->all();
        sort($studentIds);
        $placed = array_map('intval', array_keys($placements));
        sort($placed);

        if ($placed !== $studentIds) {
            throw new InvalidArgumentException('Every student of the class needs a placement.');
        }

        $nextYear = SchoolYear::next($source->school_year ?? SchoolYear::current());
        $targets = Classroom::query()->where('school_year', $nextYear)->pluck('id')->all();

        foreach ($placements as $placement) {
            if (! in_array($placement, [self::GRADUATE, self::NEW_CLASS], true) && ! in_array((int) $placement, $targets, true)) {
                throw new InvalidArgumentException('A student is placed in a class outside the next school year.');
            }
        }

        if (in_array(self::NEW_CLASS, $placements, true) && blank($newClassName)) {
            throw new InvalidArgumentException('The new class needs a name.');
        }

        return DB::transaction(function () use ($source, $placements, $newClassName, $nextYear) {
            $created = null;

            if (in_array(self::NEW_CLASS, $placements, true)) {
                $created = Classroom::query()->create([
                    'name' => trim($newClassName),
                    'grade' => $source->grade ? min(9, $source->grade + 1) : null,
                    'school_year' => $nextYear,
                ]);
            }

            $moved = 0;
            $graduated = [];

            foreach ($placements as $studentId => $placement) {
                if ($placement === self::GRADUATE) {
                    $graduated[] = (int) $studentId;

                    continue;
                }

                $target = $placement === self::NEW_CLASS ? $created->id : (int) $placement;
                DB::table('classroom_user')->insertOrIgnore([
                    'classroom_id' => $target,
                    'user_id' => (int) $studentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $moved++;
            }

            if ($graduated !== []) {
                User::query()->whereKey($graduated)->update(['graduated_at' => now()]);
            }

            $source->update(['archived_at' => now()]);

            return ['moved' => $moved, 'graduated' => count($graduated), 'created' => $created];
        });
    }
}
