<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyResponse;

/**
 * Every response to a survey as spreadsheet rows, one per person, for the research analysis. The
 * username and class let the "before" and "after" rounds be matched.
 */
class SurveyResponseRows
{
    /**
     * @return iterable<list<string|int|null>>
     */
    public function handle(Survey $survey): iterable
    {
        $questions = $survey->questions;

        $header = [__('surveys.csv.username'), __('surveys.csv.class'), __('surveys.csv.submitted_at')];
        foreach ($questions as $question) {
            $header[] = $question->position.'. '.$question->prompt;
            if ($question->allows_other) {
                $header[] = $question->position.'. '.__('surveys.other');
            }
        }
        yield $header;

        $responses = $survey->responses()
            ->with([
                'user:id,username,role',
                'user.classrooms:id,name',
                'user.staffedClassrooms:id,name',
                'answers:id,survey_response_id,survey_question_id,value,other',
            ])
            ->lazyById(200);

        foreach ($responses as $response) {
            /** @var SurveyResponse $response */
            $answers = $response->answers->keyBy('survey_question_id');
            $classes = $response->user->classrooms->merge($response->user->staffedClassrooms)->pluck('name')->unique()->implode(', ');

            $row = [$response->user->username, $classes, $response->submitted_at->format('Y-m-d H:i')];
            foreach ($questions as $question) {
                $value = $answers->get($question->id)?->value;
                $row[] = $question->type === SurveyQuestionType::MultipleChoice
                    ? implode('; ', (array) $value)
                    : $value;
                if ($question->allows_other) {
                    $row[] = $answers->get($question->id)?->other;
                }
            }

            yield $row;
        }
    }
}
