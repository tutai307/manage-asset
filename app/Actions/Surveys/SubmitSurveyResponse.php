<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves one person's answers to an open survey, once. Every answer is checked against its
 * question: a scale answer is 1–5, a choice is one of the question's choices.
 */
class SubmitSurveyResponse
{
    /**
     * @param  array<int|string, mixed>  $answers  keyed by question id
     * @param  array<int|string, ?string>  $others  "Other: …" text, keyed by question id
     */
    public function handle(Survey $survey, User $user, array $answers, array $others = []): SurveyResponse
    {
        $rows = [];
        $errors = [];

        foreach ($survey->questions as $question) {
            $value = $this->clean($question->type, $answers[$question->id] ?? null);
            $other = $question->allows_other ? trim((string) ($others[$question->id] ?? '')) : '';

            if (! $this->isValid($question->type, $value, $question->choices())) {
                $errors["answers.{$question->id}"] = __('surveys.answer_invalid');

                continue;
            }

            $empty = $value === null || $value === [] || $value === '';

            if ($empty && $other === '') {
                if ($question->required) {
                    $errors["answers.{$question->id}"] = __('surveys.answer_required');
                }

                continue;
            }

            if (mb_strlen($other) > 500 || (is_string($value) && mb_strlen($value) > 2000)) {
                $errors["answers.{$question->id}"] = __('surveys.answer_too_long');

                continue;
            }

            $rows[] = [
                'survey_question_id' => $question->id,
                'value' => $empty ? ($question->type === SurveyQuestionType::MultipleChoice ? [] : null) : $value,
                'other' => $other !== '' ? $other : null,
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        try {
            return DB::transaction(function () use ($survey, $user, $rows) {
                $response = $survey->responses()->create(['user_id' => $user->id, 'submitted_at' => now()]);
                $response->answers()->createMany($rows);

                return $response;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['answers' => __('surveys.already_answered')]);
        }
    }

    private function clean(SurveyQuestionType $type, mixed $value): mixed
    {
        return match ($type) {
            SurveyQuestionType::Scale => is_numeric($value) ? (int) $value : null,
            SurveyQuestionType::SingleChoice => is_string($value) && $value !== '' ? $value : null,
            SurveyQuestionType::MultipleChoice => is_array($value) ? array_values(array_unique(array_filter($value, 'is_string'))) : [],
            SurveyQuestionType::Text => is_string($value) ? trim($value) : '',
        };
    }

    /**
     * @param  list<string>  $choices
     */
    private function isValid(SurveyQuestionType $type, mixed $value, array $choices): bool
    {
        return match ($type) {
            SurveyQuestionType::Scale => $value === null || in_array($value, SurveyQuestionType::SCALE_POINTS, true),
            SurveyQuestionType::SingleChoice => $value === null || in_array($value, $choices, true),
            SurveyQuestionType::MultipleChoice => array_diff($value, $choices) === [],
            SurveyQuestionType::Text => true,
        };
    }
}
