<?php

namespace Database\Factories;

use App\Enums\ClassDuty;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    public function definition(): array
    {
        $grade = fake()->numberBetween(6, 9);

        return [
            'name' => $grade.fake()->unique()->randomElement(['A', 'B', 'C', 'D', 'E', 'G', 'H', 'K']),
            'grade' => $grade,
        ];
    }

    /**
     * Give the class an English teacher (a new one when none is passed).
     */
    public function taughtBy(?User $teacher = null): static
    {
        return $this->afterCreating(function (Classroom $classroom) use ($teacher) {
            $classroom->staff()->attach($teacher ?? User::factory()->teacher()->create(), ['duty' => ClassDuty::EnglishTeacher->value]);
        });
    }

    public function homeroom(User $teacher): static
    {
        return $this->afterCreating(function (Classroom $classroom) use ($teacher) {
            $classroom->staff()->attach($teacher, ['duty' => ClassDuty::Homeroom->value]);
        });
    }
}
