<?php

namespace App\Livewire\Surveys;

use App\Actions\Surveys\ChangeSurveyStatus;
use App\Actions\Surveys\DuplicateSurvey;
use App\Enums\SurveyAudience;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * School leaders: every survey, with its status and answer count. Students and teachers: the open
 * surveys meant for them, done or not (AM-064).
 */
class Index extends Component
{
    use WithPagination;

    public function changeStatus(int $surveyId, string $status, ChangeSurveyStatus $changeStatus): void
    {
        Gate::authorize('manage', Survey::class);

        $survey = Survey::query()->findOrFail($surveyId);
        $target = SurveyStatus::from($status);
        $changeStatus->handle($survey, $target);

        $this->dispatch('notify', message: __($target === SurveyStatus::Open ? 'surveys.opened' : 'surveys.closed_notice', ['title' => $survey->title]));
    }

    public function duplicate(int $surveyId, DuplicateSurvey $duplicateSurvey): void
    {
        Gate::authorize('create', Survey::class);

        $copy = $duplicateSurvey->handle(Survey::query()->with('questions')->findOrFail($surveyId), auth()->user());

        $this->dispatch('notify', message: __('surveys.duplicated', ['title' => $copy->title]));
    }

    public function delete(int $surveyId): void
    {
        $survey = Survey::query()->findOrFail($surveyId);
        Gate::authorize('delete', $survey);

        $survey->delete();

        $this->dispatch('notify', message: __('surveys.deleted'));
    }

    public function render()
    {
        $user = auth()->user();

        if (Gate::allows('manage', Survey::class)) {
            return view('livewire.surveys.manage', [
                'surveys' => Survey::query()->withCount(['questions', 'responses'])->latest('id')->paginate(20),
            ])->title(__('surveys.manage_title'));
        }

        return view('livewire.surveys.respond-index', [
            'surveys' => Survey::query()
                ->where('status', SurveyStatus::Open->value)
                ->where('audience', SurveyAudience::for($user->role)?->value ?? '')
                ->withExists(['responses as answered' => fn ($q) => $q->where('user_id', $user->id)])
                ->withCount('questions')
                ->orderBy('opened_at')
                ->paginate(20),
        ])->title(__('surveys.title'));
    }
}
