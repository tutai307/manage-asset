<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Survey;

/**
 * Sets a survey's scale results beside the earlier round of the same questionnaire: the "before
 * the trial" survey for the "after" one (AM-065).
 *
 * The earlier round is the latest survey for the same audience opened before this one that asks at
 * least one of the same scale questions, word for word; the "after" round is a copy of the "before"
 * one, so the shared questions keep their wording. Only those shared questions are compared.
 */
class CompareSurveyRounds
{
    public function __construct(private BuildSurveyResults $build) {}

    /**
     * @param  array{questions: list<array<string, mixed>>}  $results  this survey's results, from BuildSurveyResults
     * @return array{baseline: Survey, rows: list<array{prompt: string, before: array<string, mixed>, after: array<string, mixed>, change: ?float}>}|null
     */
    public function handle(Survey $survey, array $results): ?array
    {
        if ($survey->opened_at === null) {
            return null;
        }

        $prompts = $this->scalePrompts($survey);

        $baseline = Survey::query()
            ->whereKeyNot($survey->id)
            ->where('audience', $survey->audience->value)
            ->where('status', '!=', SurveyStatus::Draft->value)
            ->where('opened_at', '<', $survey->opened_at)
            ->whereHas('questions', fn ($q) => $q->where('type', SurveyQuestionType::Scale->value)->whereIn('prompt', $prompts))
            ->latest('opened_at')
            ->latest('id')
            ->first();

        if ($baseline === null) {
            return null;
        }

        $before = collect($this->build->handle($baseline)['questions'])
            ->filter(fn ($row) => $row['question']->type === SurveyQuestionType::Scale)
            ->keyBy(fn ($row) => $row['question']->prompt);

        $rows = [];
        foreach ($results['questions'] as $after) {
            $prompt = $after['question']->prompt;

            if ($after['question']->type !== SurveyQuestionType::Scale || ! $before->has($prompt)) {
                continue;
            }

            $earlier = $before[$prompt];
            $rows[] = [
                'prompt' => $prompt,
                'before' => $earlier,
                'after' => $after,
                'change' => $earlier['mean'] !== null && $after['mean'] !== null ? round($after['mean'] - $earlier['mean'], 2) : null,
            ];
        }

        return ['baseline' => $baseline, 'rows' => $rows];
    }

    /**
     * @return list<string>
     */
    private function scalePrompts(Survey $survey): array
    {
        return $survey->questions
            ->filter(fn ($question) => $question->type === SurveyQuestionType::Scale)
            ->pluck('prompt')
            ->all();
    }
}
