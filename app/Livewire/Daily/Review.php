<?php

namespace App\Livewire\Daily;

use App\Actions\Daily\ListDailyContent;
use App\Actions\Daily\ReviewDailyContent;
use App\Enums\DailyContentKind;
use App\Enums\DailyReviewStatus;
use App\Models\CurriculumUnit;
use App\Models\DailyReview;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AM-067: English teachers approve, correct or reject daily practice content, piece by piece.
 * Nothing reaches a student before it is approved here.
 */
class Review extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    #[Url(except: '')]
    public string $grade = '';

    #[Url(except: '')]
    public string $unit = '';

    #[Url(except: 'grammar')]
    public string $kind = 'grammar';

    #[Url(except: 'pending')]
    public string $status = 'pending';

    /** The piece being corrected, and its fields as text. */
    public ?string $editing = null;

    /** @var array<string, string> */
    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('review', DailyReview::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['unit', 'kind', 'status'], true)) {
            $this->startOver();
        }
    }

    public function setGrade(int $grade): void
    {
        $this->grade = (string) $grade;
        $this->unit = '';
        $this->startOver();
    }

    public function show(string $kind): void
    {
        $this->kind = $kind;
        $this->startOver();
    }

    public function approve(string $id, ReviewDailyContent $reviewDailyContent): void
    {
        $this->decide($id, DailyReviewStatus::Approved, $reviewDailyContent);
    }

    public function reject(string $id, ReviewDailyContent $reviewDailyContent): void
    {
        $this->decide($id, DailyReviewStatus::Rejected, $reviewDailyContent);
    }

    /**
     * Approve the pieces the teacher has in front of them. Doubtful ones are left for one by one.
     *
     * @param  list<string>  $ids  as shown on the page
     */
    public function approveShown(array $ids, ReviewDailyContent $reviewDailyContent): void
    {
        Gate::authorize('review', DailyReview::class);

        $items = $this->items()
            ->only(array_slice(array_filter($ids, is_string(...)), 0, self::PER_PAGE))
            ->where('status', DailyReviewStatus::Pending)
            ->where('doubtful', false);

        foreach ($items as $item) {
            $reviewDailyContent->handle(auth()->user(), $this->currentUnit(), $item, DailyReviewStatus::Approved);
        }

        $this->dispatch('notify', message: __('daily.review.approved_many', ['count' => $items->count()]));
    }

    public function edit(string $id): void
    {
        $item = $this->find($id);
        abort_unless($item['kind']->canBeEdited(), 404);

        $content = $item['content'];
        $this->editing = $id;
        $this->form = $item['kind'] === DailyContentKind::Grammar
            ? [
                'prompt' => $content['prompt'],
                'options' => implode("\n", $content['options']),
                'answer' => $content['answer'],
                'explanation_vi' => $content['explanation_vi'],
            ]
            : [
                'example_en' => $content['example_en'],
                'example_vi' => $content['example_vi'],
                'ipa' => $content['ipa'],
            ];
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editing', 'form');
        $this->resetValidation();
    }

    /**
     * Save the correction and approve it.
     */
    public function save(ReviewDailyContent $reviewDailyContent): void
    {
        $item = $this->find((string) $this->editing);
        $grammar = $item['kind'] === DailyContentKind::Grammar;

        $this->form = array_map(fn (mixed $value) => is_string($value) ? trim($value) : $value, $this->form);
        $form = $this->validate($grammar ? [
            'form.prompt' => ['required', 'string', 'max:300'],
            'form.options' => ['required', 'string', 'max:600'],
            'form.answer' => ['required', 'string', 'max:200'],
            'form.explanation_vi' => ['nullable', 'string', 'max:600'],
        ] : [
            'form.example_en' => ['required', 'string', 'max:300'],
            'form.example_vi' => ['required', 'string', 'max:300'],
            'form.ipa' => ['nullable', 'string', 'max:100'],
        ], attributes: collect($this->form)->mapWithKeys(fn ($value, $field) => ["form.{$field}" => __("daily.review.field.{$field}")])->all())['form'];
        $form = array_map(strval(...), $form);

        if ($grammar) {
            $form['options'] = array_values(array_filter(array_map('trim', explode("\n", $form['options'])), filled(...)));

            if (! ListDailyContent::isAnswerable($form)) {
                $this->addError('form.answer', __('daily.review.not_answerable'));

                return;
            }
        }

        $reviewDailyContent->handle(auth()->user(), $this->currentUnit(), $item, DailyReviewStatus::Approved, $form);
        $this->cancelEdit();
        $this->dispatch('notify', message: __('daily.review.saved'));
    }

    public function render()
    {
        Gate::authorize('review', DailyReview::class);

        $units = $this->units();
        $kind = $this->shownKind();
        $status = $this->status === 'all' ? null : (DailyReviewStatus::tryFrom($this->status) ?? DailyReviewStatus::Pending);
        $all = $this->items();
        $listed = $all->where('kind', $kind)
            ->when($status, fn (Collection $items) => $items->where('status', $status))
            ->sortBy('doubtful');

        // Deciding on the last page's items can empty it.
        $page = min($this->getPage(), max(1, (int) ceil($listed->count() / self::PER_PAGE)));
        $shown = $listed->forPage($page, self::PER_PAGE);

        return view('livewire.daily.review', [
            'shownGrade' => $this->shownGrade(),
            'units' => $units,
            'current' => $this->currentUnit(),
            'pendingByUnit' => $units->mapWithKeys(fn (CurriculumUnit $unit) => [
                $unit->id => app(ListDailyContent::class)->handle($unit)->where('status', DailyReviewStatus::Pending)->count(),
            ]),
            'shownKind' => $kind,
            'pendingByKind' => $all->where('status', DailyReviewStatus::Pending)->countBy(fn (array $item) => $item['kind']->value),
            'items' => new LengthAwarePaginator($shown, $listed->count(), self::PER_PAGE, $page),
            'approvable' => $shown->where('status', DailyReviewStatus::Pending)->where('doubtful', false)->keys()->all(),
        ])->title(__('daily.review.title'));
    }

    private function decide(string $id, DailyReviewStatus $status, ReviewDailyContent $reviewDailyContent): void
    {
        $item = $this->find($id);

        if ($status === DailyReviewStatus::Approved && $item['kind'] === DailyContentKind::Grammar && ! ListDailyContent::isAnswerable($item['content'])) {
            $this->dispatch('notify', message: __('daily.review.not_answerable'), type: 'error');

            return;
        }

        $reviewDailyContent->handle(auth()->user(), $this->currentUnit(), $item, $status);
        $this->cancelEdit();
        $this->dispatch('notify', message: __("daily.review.done.{$status->value}"));
    }

    /**
     * A piece as it reads now: the id carries its fingerprint, so a decision never lands on a
     * wording the teacher did not see.
     */
    private function find(string $id): array
    {
        Gate::authorize('review', DailyReview::class);

        return $this->items()->get($id) ?? abort(404);
    }

    private function items(): Collection
    {
        $list = app(ListDailyContent::class);
        $unit = $this->currentUnit();

        return ($unit ? $list->handle($unit) : collect())->union($list->sounds());
    }

    private function currentUnit(): ?CurriculumUnit
    {
        return $this->units()->firstWhere('id', (int) $this->unit) ?? $this->units()->first();
    }

    /**
     * Read again on every call, so what was just decided shows. A grade has twelve units at most.
     */
    private function units(): Collection
    {
        return CurriculumUnit::query()
            ->forGrade($this->shownGrade())
            ->with(['flashcardDeck', 'vocabulary', 'dailyReviews.reviewer:id,name'])
            ->inOrder()
            ->get();
    }

    private function shownGrade(): int
    {
        return in_array((int) $this->grade, CurriculumUnit::GRADES, true) ? (int) $this->grade : CurriculumUnit::GRADES[0];
    }

    private function shownKind(): DailyContentKind
    {
        return DailyContentKind::tryFrom($this->kind) ?? DailyContentKind::Grammar;
    }

    private function startOver(): void
    {
        $this->cancelEdit();
        $this->resetPage();
    }
}
