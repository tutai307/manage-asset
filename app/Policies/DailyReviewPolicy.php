<?php

namespace App\Policies;

use App\Models\User;

class DailyReviewPolicy
{
    /**
     * See and decide on daily practice content. It is shared by all English teachers, like the
     * flashcard decks it comes from.
     */
    public function review(User $user): bool
    {
        return $user->teachesEnglish();
    }
}
