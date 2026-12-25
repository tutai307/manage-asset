<?php

namespace App\Livewire\Daily;

use App\Actions\Daily\AnswerDailyQuestion;
use App\Actions\Daily\StartDailySession;
use App\Actions\Progress\CalculateLearningStreak;
use App\Models\DailySession;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * AM-066: one round of daily practice, a question at a time. The right answer reaches the page
 * only after the student has answered.
 */
class Practise extends Component
{
    #[Locked]
    public int $sessionId;

    /**
     * The question just answered, shown with its answer until the student moves on.
     *
     * @var array{index: int, given: string, correct: bool}|null
     */
    #[Locked]
    public ?array $feedback = null;

    public function mount(DailySession $session, StartDailySession $startDailySession): void
    {
        Gate::authorize('view', $session);

        $this->sessionId = $session->id;

        if (! $session->isCompleted() && ! $startDailySession->isStillApproved($session, $session->unit)) {
            session()->flash('status', __('daily.withdrawn'));
            $this->redirectRoute('daily.index');
        }
    }

    /**
     * @param  mixed  $given  from the page, so anything but a short text is refused
     */
    public function answer(int $index, mixed $given, AnswerDailyQuestion $answerDailyQuestion): void
    {
        if ($this->feedback !== null || ! is_string($given) || trim($given) === '' || mb_strlen($given) > 300) {
            return;
        }

        $correct = $answerDailyQuestion->handle($this->session('answer'), $index, $given);

        if ($correct !== null) {
            $this->feedback = ['index' => $index, 'given' => $given, 'correct' => $correct];
        }
    }

    /**
     * Leave out a question that needs sound or a microphone.
     */
    public function skip(int $index, AnswerDailyQuestion $answerDailyQuestion): void
    {
        $session = $this->session('answer');

        if ($this->feedback === null && $session->currentIndex() === $index && $session->format($index)->canBeSkipped()) {
            $answerDailyQuestion->handle($session, $index, null);
        }
    }

    public function next(): void
    {
        $this->feedback = null;
    }

    public function again(StartDailySession $startDailySession): void
    {
        $unit = $this->session('view')->unit;
        Gate::authorize('create', [DailySession::class, $unit]);

        $this->redirectRoute('daily.show', $startDailySession->handle(auth()->user(), $unit));
    }

    public function render(CalculateLearningStreak $calculateStreak)
    {
        $session = $this->session('view');
        $index = $this->feedback['index'] ?? $session->currentIndex();
        $data = ['session' => $session, 'unit' => $session->unit, 'index' => $index];

        if ($index === null) {
            $answers = $session->answers()->get();
            $missed = $answers->where('is_correct', false)->pluck('question_key')->all();

            return view('livewire.daily.result', [
                ...$data,
                'score' => $answers->where('is_correct', true)->count(),
                'total' => $answers->count(),
                'missed' => collect($session->questions)->whereIn('key', $missed)->values(),
                'streak' => $calculateStreak->handle(auth()->user()),
            ])->title(__('daily.title'));
        }

        return view('livewire.daily.practise', [
            ...$data,
            'question' => $session->questions[$index],
            'format' => $session->format($index),
            'done' => count($session->questions) - count($session->queue),
            'count' => count($session->questions),
        ])->title(__('daily.title').' · '.$session->unit->label());
    }

    private function session(string $ability): DailySession
    {
        $session = DailySession::query()->with('unit')->findOrFail($this->sessionId);
        Gate::authorize($ability, $session);

        return $session;
    }
}
