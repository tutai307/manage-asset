<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyAudience;
use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Creates a draft survey or rewrites a draft's text and questions.
 */
class SaveSurvey
{
    /**
     * @param  array{title: string, description: ?string, audience: string, questions: list<array{type: string, prompt: string, options?: list<string>, allows_other?: bool, required?: bool}>}  $data
     */
    public function handle(?Survey $survey, ?User $author, array $data): Survey
    {
        if ($survey && ! $survey->isEditable()) {
            throw new LogicException('An opened survey keeps its questions.');
        }

        return DB::transaction(function () use ($survey, $author, $data) {
            $attributes = [
                'title' => trim($data['title']),
                'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
                'audience' => SurveyAudience::from($data['audience']),
            ];

            if ($survey) {
                $survey->update($attributes);
                $survey->questions()->delete();
            } else {
                $survey = Survey::create($attributes + ['status' => SurveyStatus::Draft, 'created_by' => $author?->id]);
            }

            foreach (array_values($data['questions']) as $index => $question) {
                $type = SurveyQuestionType::from($question['type']);

                $survey->questions()->create([
                    'position' => $index + 1,
                    'type' => $type,
                    'prompt' => trim($question['prompt']),
                    'options' => $type->hasOptions() ? $this->cleanOptions($question['options'] ?? []) : null,
                    'allows_other' => $type === SurveyQuestionType::MultipleChoice && ($question['allows_other'] ?? false),
                    'required' => (bool) ($question['required'] ?? true),
                ]);
            }

            return $survey->refresh();
        });
    }

    /**
     * @param  list<string>  $options
     * @return list<string>
     */
    private function cleanOptions(array $options): array
    {
        return array_values(array_unique(array_filter(array_map('trim', $options), 'strlen')));
    }
}
