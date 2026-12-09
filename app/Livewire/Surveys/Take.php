<?php

namespace App\Livewire\Surveys;

use App\Actions\Surveys\SubmitSurveyResponse;
use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * A student or teacher answers an open survey meant for them, once (AM-064).
 */
class Take extends Component
{
    public Survey $survey;

    /** @var array<int, mixed> keyed by question id */
    public array $answers = [];

    /** @var array<int, string> "Other: …" text, keyed by question id */
    public array $others = [];

    public function mount(Survey $survey): void
    {
        abort_unless($survey->isFor(auth()->user()), 403);

        $this->survey = $survey;

        foreach ($survey->questions as $question) {
            $this->answers[$question->id] = $question->type === SurveyQuestionType::MultipleChoice ? [] : null;
        }
    }

    public function submit(SubmitSurveyResponse $submit): void
    {
        Gate::authorize('respond', $this->survey);

        $submit->handle($this->survey, auth()->user(), $this->answers, $this->others);

        session()->flash('status', __(auth()->user()->role->canTeach() ? 'surveys.submitted' : 'surveys.submitted_student'));

        $this->redirectRoute('surveys.index', navigate: false);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.surveys.take', [
            'questions' => $this->survey->questions,
            'answered' => $this->survey->answeredBy($user),
            'student' => ! $user->role->canTeach(),
        ])->title($this->survey->title);
    }
}
