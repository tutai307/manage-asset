<?php

namespace App\Policies;

use App\Models\Survey;
use App\Models\User;

/**
 * School leaders write surveys and read the results; students and teachers answer the ones meant
 * for them (AM-064).
 */
class SurveyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->role->seesEverything();
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    /**
     * Questions are fixed once the survey has been opened, so answers always match them.
     */
    public function update(User $user, Survey $survey): bool
    {
        return $this->manage($user) && $survey->isEditable();
    }

    public function delete(User $user, Survey $survey): bool
    {
        return $this->manage($user) && $survey->isEditable();
    }

    public function viewResults(User $user, Survey $survey): bool
    {
        return $this->manage($user);
    }

    public function respond(User $user, Survey $survey): bool
    {
        return $survey->isOpen() && $survey->isFor($user) && ! $survey->answeredBy($user);
    }
}
