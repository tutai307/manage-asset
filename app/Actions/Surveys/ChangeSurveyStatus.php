<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyStatus;
use App\Models\Survey;
use Illuminate\Validation\ValidationException;

/**
 * Opens a survey to its audience, closes it, or opens it again. A survey never goes back to draft:
 * its questions stay as they were answered.
 */
class ChangeSurveyStatus
{
    public function handle(Survey $survey, SurveyStatus $status): void
    {
        if ($status === SurveyStatus::Draft) {
            throw ValidationException::withMessages(['status' => __('surveys.cannot_return_to_draft')]);
        }

        if ($status === SurveyStatus::Open && ! $survey->questions()->exists()) {
            throw ValidationException::withMessages(['status' => __('surveys.open_needs_questions')]);
        }

        $survey->update([
            'status' => $status,
            'opened_at' => $survey->opened_at ?? ($status === SurveyStatus::Open ? now() : null),
        ]);
    }
}
