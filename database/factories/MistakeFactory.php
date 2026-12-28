<?php

namespace Database\Factories;

use App\Models\ExerciseQuestion;
use App\Models\Mistake;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mistake>
 */
class MistakeFactory extends Factory
{
    /**
     * A mistake due today.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'exercise_question_id' => ExerciseQuestion::factory(),
            'last_given' => 'On Monday',
            'step' => 0,
            'due_on' => Mistake::today(),
        ];
    }
}
