<?php

namespace App\Livewire\Surveys;

use App\Models\Survey;
use Livewire\Component;

/**
 * The reminder pop-up on every page: an open survey this person has not answered. "Later" keeps it
 * away for the rest of this sign-in (AM-064); taking part stays voluntary.
 */
class Prompt extends Component
{
    public const SESSION_KEY = 'surveys.later';

    public function later(int $surveyId): void
    {
        session()->put(self::SESSION_KEY, array_values(array_unique([...session(self::SESSION_KEY, []), $surveyId])));
    }

    public function render()
    {
        $survey = Survey::query()
            ->awaiting(auth()->user())
            ->whereNotIn('id', session(self::SESSION_KEY, []))
            ->first(['id', 'title']);

        return view('livewire.surveys.prompt', [
            'survey' => $survey,
            'student' => ! auth()->user()->role->canTeach(),
        ]);
    }
}
