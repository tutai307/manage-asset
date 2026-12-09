<?php

namespace App\Livewire\Surveys;

use App\Actions\Surveys\SaveSurvey;
use App\Enums\SurveyAudience;
use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * School leaders write a draft survey: its text, its audience and its questions (AM-064).
 */
class Edit extends Component
{
    public const MAX_QUESTIONS = 60;

    public ?Survey $survey = null;

    public string $title = '';

    public string $description = '';

    public string $audience = 'students';

    /** @var list<array{type: string, prompt: string, options: string, allows_other: bool, required: bool}> */
    public array $questions = [];

    public function mount(?Survey $survey = null): void
    {
        if ($survey?->exists) {
            Gate::authorize('update', $survey);

            $this->survey = $survey;
            $this->title = $survey->title;
            $this->description = (string) $survey->description;
            $this->audience = $survey->audience->value;
            $this->questions = $survey->questions->map(fn ($q) => [
                'type' => $q->type->value,
                'prompt' => $q->prompt,
                'options' => implode("\n", $q->choices()),
                'allows_other' => $q->allows_other,
                'required' => $q->required,
            ])->all();
        } else {
            Gate::authorize('create', Survey::class);
            $this->survey = null;
            $this->addQuestion();
        }
    }

    public function addQuestion(string $type = 'scale'): void
    {
        if (count($this->questions) >= self::MAX_QUESTIONS) {
            return;
        }

        $this->questions[] = [
            'type' => in_array($type, SurveyQuestionType::values(), true) ? $type : 'scale',
            'prompt' => '',
            'options' => '',
            'allows_other' => false,
            'required' => true,
        ];
    }

    public function removeQuestion(int $index): void
    {
        unset($this->questions[$index]);
        $this->questions = array_values($this->questions);
        $this->resetValidation();
    }

    public function moveQuestion(int $index, int $step): void
    {
        $target = $index + $step;

        if (! isset($this->questions[$index], $this->questions[$target])) {
            return;
        }

        [$this->questions[$index], $this->questions[$target]] = [$this->questions[$target], $this->questions[$index]];
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(SurveyAudience::values())],
            'questions' => ['required', 'array', 'min:1', 'max:'.self::MAX_QUESTIONS],
            'questions.*.type' => ['required', Rule::in(SurveyQuestionType::values())],
            'questions.*.prompt' => ['required', 'string', 'max:500'],
            'questions.*.options' => ['nullable', 'string', 'max:3000'],
            'questions.*.allows_other' => ['boolean'],
            'questions.*.required' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => __('surveys.field_title'),
            'description' => __('surveys.field_description'),
            'audience' => __('surveys.field_audience'),
            'questions' => __('surveys.questions'),
            'questions.*.prompt' => __('surveys.field_prompt'),
            'questions.*.options' => __('surveys.field_options'),
        ];
    }

    public function save(SaveSurvey $saveSurvey): void
    {
        if ($this->survey) {
            Gate::authorize('update', $this->survey);
        } else {
            Gate::authorize('create', Survey::class);
        }

        $validated = $this->validate(messages: ['questions.required' => __('surveys.questions_required'), 'questions.min' => __('surveys.questions_required')]);

        $questions = [];
        foreach ($validated['questions'] as $index => $question) {
            $options = preg_split('/\R/', (string) ($question['options'] ?? '')) ?: [];
            $options = array_values(array_unique(array_filter(array_map('trim', $options), 'strlen')));

            if (SurveyQuestionType::from($question['type'])->hasOptions() && count($options) < 2) {
                $this->addError("questions.{$index}.options", __('surveys.options_required'));
            }

            $questions[] = ['options' => $options] + $question;
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $survey = $saveSurvey->handle($this->survey, auth()->user(), [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'audience' => $validated['audience'],
            'questions' => $questions,
        ]);

        session()->flash('status', __('surveys.saved'));

        $this->redirectRoute('surveys.edit', $survey, navigate: false);
    }

    public function render()
    {
        return view('livewire.surveys.edit', [
            'types' => SurveyQuestionType::cases(),
            'audiences' => SurveyAudience::cases(),
        ])->title(__($this->survey ? 'surveys.edit_title' : 'surveys.create_title'));
    }
}
