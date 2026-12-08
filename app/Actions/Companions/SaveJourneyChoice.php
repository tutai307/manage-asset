<?php

namespace App\Actions\Companions;

use App\Enums\Companion;
use App\Enums\StudentLevel;
use App\Models\User;

class SaveJourneyChoice
{
    /**
     * Remember the companion that reads everything for this student and the level they study at.
     * Conversations already played keep the companion that played them.
     */
    public function handle(User $student, Companion $companion, StudentLevel $level): void
    {
        $student->update(['companion' => $companion, 'level' => $level]);
    }
}
