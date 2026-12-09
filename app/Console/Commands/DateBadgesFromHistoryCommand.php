<?php

namespace App\Console\Commands;

use App\Actions\Achievements\DateBadgesFromHistory;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * AM-063: date the trial classes' caught-up badges to the day each student reached them, and post
 * them to the class feed. Run after achievements:backfill, once the trial's history is written.
 */
class DateBadgesFromHistoryCommand extends Command
{
    protected $signature = 'achievements:date-from-history
        {--dry-run : Report how many badges would be dated and change nothing}';

    protected $description = "Date the trial classes' caught-up badges to the day each was reached, and post them to the class feed";

    public function handle(DateBadgesFromHistory $date): int
    {
        $classes = Classroom::query()->whereIn('name', (array) config('school.pilot_classes'))->pluck('id');
        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->whereHas('classrooms', fn ($q) => $q->whereIn('classrooms.id', $classes))
            ->orderBy('id')
            ->get();

        $count = $date->handle($students, (bool) $this->option('dry-run'));

        $this->info(sprintf('%s %d badges of %d students in %s.', $this->option('dry-run') ? 'Would date' : 'Dated',
            $count, $students->count(), implode(', ', (array) config('school.pilot_classes'))));

        return self::SUCCESS;
    }
}
