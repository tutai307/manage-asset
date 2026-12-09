<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyAudience;
use App\Enums\SurveyQuestionType;
use App\Enums\UserRole;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\User;

/**
 * The summary the administrator reads: how many answered, and per question the spread of a scale,
 * the count of each choice, or how many wrote something.
 */
class BuildSurveyResults
{
    /**
     * @return array{answered: int, audience: int, questions: list<array{question: SurveyQuestion, count: int, mean: ?float, tally: array<string|int, int>, others: int}>}
     */
    public function handle(Survey $survey): array
    {
        $questions = $survey->questions;

        $tallies = [];
        foreach ($questions as $question) {
            $tallies[$question->id] = [
                'question' => $question,
                'count' => 0,
                'sum' => 0,
                'tally' => match ($question->type) {
                    SurveyQuestionType::Scale => array_fill_keys(SurveyQuestionType::SCALE_POINTS, 0),
                    SurveyQuestionType::SingleChoice, SurveyQuestionType::MultipleChoice => array_fill_keys($question->choices(), 0),
                    SurveyQuestionType::Text => [],
                },
                'others' => 0,
            ];
        }

        SurveyAnswer::query()
            ->whereIn('survey_question_id', $questions->modelKeys())
            ->select(['id', 'survey_question_id', 'value', 'other'])
            ->lazyById(500)
            ->each(function (SurveyAnswer $answer) use (&$tallies) {
                $entry = &$tallies[$answer->survey_question_id];
                $entry['count']++;

                if ($answer->other !== null) {
                    $entry['others']++;
                }

                foreach ((array) $answer->value as $value) {
                    if (array_key_exists($value, $entry['tally'])) {
                        $entry['tally'][$value]++;
                    }
                }

                if ($entry['question']->type === SurveyQuestionType::Scale && is_int($answer->value)) {
                    $entry['sum'] += $answer->value;
                }
            });

        return [
            'answered' => $survey->responses()->count(),
            'audience' => User::query()->where('role', $survey->audience === SurveyAudience::Students ? UserRole::Student->value : UserRole::Teacher->value)->count(),
            'questions' => array_values(array_map(function (array $entry) {
                $scaleCount = $entry['question']->type === SurveyQuestionType::Scale ? array_sum($entry['tally']) : 0;

                return [
                    'question' => $entry['question'],
                    'count' => $entry['count'],
                    'mean' => $scaleCount > 0 ? round($entry['sum'] / $scaleCount, 2) : null,
                    'tally' => $entry['tally'],
                    'others' => $entry['others'],
                ];
            }, $tallies)),
        ];
    }
}
