<?php

namespace Database\Factories;

use App\Enums\SurveyAudience;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Survey>
 */
class SurveyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Phiếu khảo sát '.fake()->unique()->numberBetween(1, 99999),
            'description' => null,
            'audience' => SurveyAudience::Students,
            'status' => SurveyStatus::Draft,
        ];
    }

    public function forTeachers(): static
    {
        return $this->state(fn () => ['audience' => SurveyAudience::Teachers]);
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => SurveyStatus::Open, 'opened_at' => now()]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => SurveyStatus::Closed, 'opened_at' => now()->subDay()]);
    }
}
