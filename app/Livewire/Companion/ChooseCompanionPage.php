<?php

namespace App\Livewire\Companion;

use App\Actions\Companions\SaveJourneyChoice;
use App\Enums\Companion;
use App\Enums\StudentLevel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * AM-040 / AM-041: the student chooses the companion for the whole journey and their level.
 */
class ChooseCompanionPage extends Component
{
    public string $companion = '';

    public string $level = '';

    /** True on the first visit, when the student must choose before going on. */
    public bool $firstTime = false;

    public function mount(): void
    {
        $user = Auth::user();
        Gate::authorize('chooseCompanion', $user);

        $this->firstTime = $user->mustChooseCompanion();
        $this->companion = $user->companion?->value ?? '';
        $this->level = $user->level?->value ?? '';
    }

    public function save(SaveJourneyChoice $saveJourneyChoice): void
    {
        $user = Auth::user();
        Gate::authorize('chooseCompanion', $user);

        $validated = $this->validate(
            [
                'companion' => ['required', Rule::enum(Companion::class)],
                'level' => ['required', Rule::enum(StudentLevel::class)],
            ],
            attributes: [
                'companion' => __('companions.journey_companion'),
                'level' => __('companions.journey_level'),
            ],
        );

        $saveJourneyChoice->handle($user, Companion::from($validated['companion']), StudentLevel::from($validated['level']));

        // A full page load, so every speaker button from now on uses the new voice and speed.
        session()->flash('status', __('companions.journey_saved', ['name' => Companion::from($validated['companion'])->name()]));
        $this->redirectRoute($this->firstTime ? 'home' : 'companion.edit');
    }

    public function render()
    {
        return view('livewire.companion.choose-companion-page', [
            'companions' => Companion::cases(),
            'levels' => StudentLevel::cases(),
        ])->title(__('companions.journey_title'));
    }
}
