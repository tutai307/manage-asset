<?php

namespace Database\Factories;

use App\Models\ExercisePageImage;
use App\Models\SkillExercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExercisePageImage>
 */
class ExercisePageImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'skill_exercise_id' => SkillExercise::factory(),
            'number' => 1,
            'image' => base64_encode('jpeg bytes'),
            'show_to_students' => false,
        ];
    }

    public function shown(): static
    {
        return $this->state(['show_to_students' => true]);
    }
}
