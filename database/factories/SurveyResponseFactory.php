<?php

namespace Database\Factories;

use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For tests only: real responses are only ever given through the survey page.
 *
 * @extends Factory<SurveyResponse>
 */
class SurveyResponseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'survey_id' => Survey::factory()->open(),
            'user_id' => User::factory()->student(),
            'submitted_at' => now(),
        ];
    }
}
