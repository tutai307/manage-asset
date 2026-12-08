<?php

namespace App\Policies;

use App\Models\FlashcardDeck;
use App\Models\User;

class FlashcardDeckPolicy
{
    /**
     * Draft, publish, withdraw or delete a unit's deck. Decks are shared by all teachers, like
     * the unit's open practice.
     */
    public function create(User $user): bool
    {
        return $user->teachesEnglish();
    }

    public function update(User $user, FlashcardDeck $deck): bool
    {
        return $user->teachesEnglish();
    }

    public function delete(User $user, FlashcardDeck $deck): bool
    {
        return $user->teachesEnglish();
    }

    /**
     * Only students keep a flashcard record; a teacher studying the cards is previewing them.
     */
    public function practise(User $user): bool
    {
        return ! $user->role->canTeach();
    }
}
