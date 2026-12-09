<?php

namespace Database\Factories;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyQuestion>
 */
class SurveyQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'survey_id' => Survey::factory(),
            'position' => fake()->numberBetween(1, 50),
            'type' => SurveyQuestionType::Scale,
            'prompt' => 'Em tự tin khi nói tiếng Anh.',
            'options' => null,
            'allows_other' => false,
            'required' => true,
        ];
    }

    /**
     * @param  list<string>  $options
     */
    public function singleChoice(array $options = ['Ở trường', 'Ở nhà', 'Cả hai']): static
    {
        return $this->state(fn () => ['type' => SurveyQuestionType::SingleChoice, 'options' => $options]);
    }

    /**
     * @param  list<string>  $options
     */
    public function multipleChoice(array $options = ['Không biết nói câu thế nào', 'Ngại, sợ sai'], bool $allowsOther = false): static
    {
        return $this->state(fn () => ['type' => SurveyQuestionType::MultipleChoice, 'options' => $options, 'allows_other' => $allowsOther]);
    }

    public function text(): static
    {
        return $this->state(fn () => ['type' => SurveyQuestionType::Text, 'prompt' => 'Em thích nhất điều gì?', 'required' => false]);
    }
}
