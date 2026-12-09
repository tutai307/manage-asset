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
 * the count of each choice, or how many wrote something. A scale question also gets the share who
 * agree (4–5), are unsure (3) or disagree (1–2), and the level its mean falls in (AM-065).
 */
class BuildSurveyResults
{
    /**
     * @return array{answered: int, audience: int, questions: list<array{question: SurveyQuestion, count: int, mean: ?float, level: ?int, agree: int, unsure: int, disagree: int, tally: array<string|int, int>, others: int}>}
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
                $isScale = $entry['question']->type === SurveyQuestionType::Scale;
                $scaleCount = $isScale ? array_sum($entry['tally']) : 0;
                $mean = $scaleCount > 0 ? round($entry['sum'] / $scaleCount, 2) : null;
                $share = fn (int ...$points) => $scaleCount > 0
                    ? (int) round(array_sum(array_map(fn ($p) => $entry['tally'][$p], $points)) / $scaleCount * 100)
                    : 0;

                return [
                    'question' => $entry['question'],
                    'count' => $entry['count'],
                    'mean' => $mean,
                    'level' => $mean === null ? null : self::level($mean),
                    'agree' => $share(4, 5),
                    'unsure' => $share(3),
                    'disagree' => $share(1, 2),
                    'tally' => $entry['tally'],
                    'others' => $entry['others'],
                ];
            }, $tallies)),
        ];
    }

    /**
     * The agreement level, 1–5, a scale mean falls in: five equal bands 0.8 wide (1.00–1.80,
     * 1.81–2.60, 2.61–3.40, 3.41–4.20, 4.21–5.00), as the research team reads a 1–5 scale.
     */
    public static function level(float $mean): int
    {
        return match (true) {
            $mean <= 1.80 => 1,
            $mean <= 2.60 => 2,
            $mean <= 3.40 => 3,
            $mean <= 4.20 => 4,
            default => 5,
        };
    }
}
