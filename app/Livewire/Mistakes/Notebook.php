<?php

namespace App\Livewire\Mistakes;

use App\Actions\Mistakes\ReviewMistake;
use App\Models\Mistake;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AM-068: the student's own mistakes from work their teacher set, tried again at once, then after 3 and 7 days.
 */
class Notebook extends Component
{
    use WithPagination;

    /** Questions a day before the student is told it is enough. */
    public const A_DAY = 10;

    public string $answer = '';

    /** The student wants to go on past the day's share. */
    public bool $more = false;

    /**
     * The question just answered, shown with its answer until the student moves on.
     *
     * @var array{id: int, given: string, correct: bool}|null
     */
    #[Locked]
    public ?array $feedback = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Mistake::class);
    }

    public function submit(int $mistakeId, ReviewMistake $reviewMistake): void
    {
        $mistake = $this->find($mistakeId);
        $this->validate(['answer' => ['required', 'string', 'max:1000']], attributes: ['answer' => __('skills.your_answer')]);

        $correct = $this->feedback === null ? $reviewMistake->handle($mistake, $this->answer) : null;

        if ($correct !== null) {
            $this->feedback = ['id' => $mistakeId, 'given' => $this->answer, 'correct' => $correct];
        }

        $this->answer = '';
    }

    public function next(): void
    {
        $this->feedback = null;
        $this->answer = '';
    }

    public function goOn(): void
    {
        $this->more = true;
    }

    /**
     * Tell the teacher, without a name, that this question is still not understood; or take it back.
     */
    public function toggleUnclear(int $mistakeId): void
    {
        $mistake = $this->find($mistakeId);

        if ($mistake->mastered_at === null) {
            $mistake->update(['unclear_at' => $mistake->unclear_at ? null : now()]);
        }
    }

    public function render()
    {
        $mine = fn (): Builder => Mistake::query()->where('user_id', auth()->id());
        $due = $mine()->due()->count();
        // A question just answered wrong is still due, so it is not done.
        $doneToday = $mine()->where('reviewed_at', '>=', now(config('app.display_timezone'))->startOfDay()->utc())
            ->where(fn (Builder $q) => $q->whereNotNull('mastered_at')->orWhere('due_on', '>=', Mistake::today(1)))
            ->count();
        $enough = ! $this->more && $doneToday >= self::A_DAY;

        $current = $this->feedback !== null
            ? $mine()->with('question.exercise')->find($this->feedback['id'])
            : ($enough ? null : $mine()->due()->with('question.exercise')->orderBy('reviewed_at')->orderBy('id')->first());

        // Untried questions come first (null sorts first), one just answered wrong goes to the back.
        return view('livewire.mistakes.notebook', [
            'current' => $current,
            'due' => $due,
            'doneToday' => $doneToday,
            'open' => $mine()->open()->count(),
            'mastered' => $mine()->whereNotNull('mastered_at')->count(),
            'mistakes' => $mine()->open()->with('question.exercise:id,title_en,title_vi')->orderBy('due_on')->orderBy('id')->paginate(10),
        ])->title(__('mistakes.title'));
    }

    private function find(int $mistakeId): Mistake
    {
        $mistake = Mistake::query()->findOrFail($mistakeId);
        Gate::authorize('review', $mistake);

        return $mistake;
    }
}
