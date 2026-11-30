<?php

namespace App\Livewire\Flashcards;

use App\Actions\Flashcards\BuildFlashcardSet;
use App\Actions\Flashcards\GenerateFlashcardDeck;
use App\Actions\Flashcards\SaveFlashcardProgress;
use App\Enums\TopicStatus;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\ExerciseNotReadyException;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class Study extends Component
{
    #[Locked]
    public int $unitId;

    public ?string $error = null;

    public function mount(CurriculumUnit $unit): void
    {
        $this->unitId = $unit->id;
    }

    // --- Teacher: the AI-drafted deck --------------------------------------------------------

    public function generate(GenerateFlashcardDeck $generateFlashcardDeck): void
    {
        Gate::authorize('create', FlashcardDeck::class);

        $this->error = null;

        // Drafting a deck can take longer than PHP's default request limit.
        set_time_limit(GenerateFlashcardDeck::TIMEOUT_SECONDS + 30);

        try {
            $generateFlashcardDeck->handle($this->unit());
        } catch (ExerciseNotReadyException $e) {
            $this->error = __($e->getMessage());

            return;
        } catch (AiUnavailableException) {
            $this->error = __('flashcards.generate_failed');

            return;
        }

        $this->dispatch('notify', message: __('flashcards.generated'));
    }

    public function publish(): void
    {
        $deck = $this->deck();
        Gate::authorize('update', $deck);

        $deck->update(['status' => TopicStatus::Published]);
        $this->dispatch('notify', message: __('flashcards.published'));
    }

    public function unpublish(): void
    {
        $deck = $this->deck();
        Gate::authorize('update', $deck);

        $deck->update(['status' => TopicStatus::Draft]);
        $this->dispatch('notify', message: __('flashcards.unpublished'));
    }

    public function deleteDeck(): void
    {
        $deck = $this->deck();
        Gate::authorize('delete', $deck);

        $deck->delete();
        $this->dispatch('notify', message: __('flashcards.deleted'));
    }

    // --- Student: their record ---------------------------------------------------------------

    /**
     * Called by the study screen in the background; re-rendering would reset the cards.
     *
     * @param  array<string, mixed>  $patch
     */
    #[Renderless]
    public function saveProgress(array $patch, SaveFlashcardProgress $saveFlashcardProgress): void
    {
        if (Gate::denies('practise', FlashcardDeck::class)) {
            return;
        }

        $data = Validator::make($patch, [
            'known' => ['sometimes', 'array', 'max:500'],
            'known.*' => ['string', 'max:100'],
            'quizStars' => ['sometimes', 'integer', 'between:0,3'],
            'matchMs' => ['sometimes', 'integer', 'between:1000,3600000'],
        ])->validate();

        $saveFlashcardProgress->handle(
            auth()->user(),
            $this->unit(),
            $data['known'] ?? null,
            $data['quizStars'] ?? null,
            $data['matchMs'] ?? null,
        );
    }

    public function render(BuildFlashcardSet $buildFlashcardSet)
    {
        $user = auth()->user();
        $unit = $this->unit();
        $canManage = $user->can('create', FlashcardDeck::class);

        return view('livewire.flashcards.study', [
            'unit' => $unit,
            'set' => $buildFlashcardSet->handle($unit, $user),
            'deck' => $canManage ? $unit->flashcardDeck : null,
            'canManage' => $canManage,
            'canSave' => $user->can('practise', FlashcardDeck::class),
        ])->title(__('flashcards.title').' · '.$unit->label());
    }

    private function deck(): FlashcardDeck
    {
        return FlashcardDeck::query()->where('curriculum_unit_id', $this->unitId)->firstOrFail();
    }

    private function unit(): CurriculumUnit
    {
        return CurriculumUnit::query()->findOrFail($this->unitId);
    }
}
