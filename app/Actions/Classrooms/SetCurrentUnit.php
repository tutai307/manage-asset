<?php

namespace App\Actions\Classrooms;

use App\Models\Classroom;
use App\Models\CurriculumUnit;
use InvalidArgumentException;

class SetCurrentUnit
{
    /**
     * Record which Global Success unit the class is studying at school, or clear it. The students'
     * home page then plans their day around that unit.
     *
     * @throws InvalidArgumentException when the unit belongs to another grade than the class
     */
    public function handle(Classroom $classroom, ?CurriculumUnit $unit): void
    {
        if ($unit && $classroom->grade !== null && $unit->grade !== $classroom->grade) {
            throw new InvalidArgumentException('The unit is not in the class grade.');
        }

        $classroom->update(['current_unit_id' => $unit?->id]);
    }
}
