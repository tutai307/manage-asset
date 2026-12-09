<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A draft copy of a survey and its questions, with no answers: the "after the trial" round of a
 * "before" survey, for instance.
 */
class DuplicateSurvey
{
    public function handle(Survey $survey, User $author): Survey
    {
        return DB::transaction(function () use ($survey, $author) {
            $copy = Survey::create([
                'title' => mb_substr(__('surveys.copy_title', ['title' => $survey->title]), 0, 200),
                'description' => $survey->description,
                'audience' => $survey->audience,
                'status' => SurveyStatus::Draft,
                'created_by' => $author->id,
            ]);

            foreach ($survey->questions as $question) {
                $copy->questions()->create($question->only(['position', 'type', 'prompt', 'options', 'allows_other', 'required']));
            }

            return $copy;
        });
    }
}
