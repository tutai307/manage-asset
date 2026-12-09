<?php

namespace App\Livewire\Surveys;

use App\Actions\Surveys\BuildSurveyResults;
use App\Actions\Surveys\CompareSurveyRounds;
use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * School leaders read a survey's results; every answer can be downloaded as a CSV (AM-064). The
 * scale questions are summed up in one table and set beside the earlier round, if any (AM-065).
 */
class Results extends Component
{
    use WithPagination;

    /** Written answers shown under each question; "Show all" pages through the rest. */
    public const TEXT_PREVIEW = 5;

    public Survey $survey;

    /** The written-answer question being read in full, if any. */
    #[Url(as: 'question')]
    public ?int $questionId = null;

    public function mount(Survey $survey): void
    {
        Gate::authorize('viewResults', $survey);

        $this->survey = $survey;
    }

    public function showAll(?int $questionId): void
    {
        $this->questionId = $questionId;
        $this->resetPage();
    }

    public function render(BuildSurveyResults $build, CompareSurveyRounds $compare)
    {
        Gate::authorize('viewResults', $this->survey);

        $results = $build->handle($this->survey);

        $textIds = collect($results['questions'])->filter(fn ($r) => $r['question']->type === SurveyQuestionType::Text)->map(fn ($r) => $r['question']->id);

        $previews = $textIds->mapWithKeys(fn (int $id) => [$id => SurveyAnswer::query()
            ->where('survey_question_id', $id)
            ->whereNotNull('value')
            ->latest('id')->limit(self::TEXT_PREVIEW)->pluck('value')]);

        $full = $this->questionId && $textIds->contains($this->questionId)
            ? SurveyAnswer::query()->where('survey_question_id', $this->questionId)->whereNotNull('value')->latest('id')->paginate(30, ['id', 'value'])
            : null;

        return view('livewire.surveys.results', [
            'results' => $results,
            'scales' => collect($results['questions'])->filter(fn ($r) => $r['question']->type === SurveyQuestionType::Scale && $r['mean'] !== null)->values(),
            'comparison' => $compare->handle($this->survey, $results),
            'previews' => $previews,
            'full' => $full,
        ])->title(__('surveys.results_title', ['title' => $this->survey->title]));
    }
}
