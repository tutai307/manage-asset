<?php

namespace Database\Factories;

use App\Enums\DailyItemKind;
use App\Models\DailyAnswer;
use App\Models\DailySession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyAnswer>
 */
class DailyAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'daily_session_id' => DailySession::factory()->completed(),
            'user_id' => fn (array $attributes) => DailySession::query()->findOrFail($attributes['daily_session_id'])->user_id,
            'question_key' => 'grammar:'.fake()->unique()->numberBetween(1, 100000),
            'kind' => DailyItemKind::Grammar,
            'focus' => 'Present simple',
            'is_correct' => true,
        ];
    }

    public function wrong(): static
    {
        return $this->state(fn () => ['is_correct' => false]);
    }
}
