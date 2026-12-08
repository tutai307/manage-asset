<?php

namespace App\Console\Commands;

use App\Actions\Classrooms\TrimToPilotClasses;
use Illuminate\Console\Command;

/**
 * AM-061: keep only the trial classes and clear the practice history written for them, so
 * SchoolActivitySeeder can write it again over the trial's dates.
 *
 * Protect a student who really used the app with --keep=hs.username:2026-12-01 (nothing of theirs
 * from that day on is touched, and the account is never deleted) or --keep=hs.username (nothing of
 * theirs at all). Run it with --dry-run first: the figures are real, the changes are undone.
 */
class TrimToPilot extends Command
{
    protected $signature = 'school:trim-to-pilot
        {--keep=* : A student whose practice is real: username, or username:YYYY-MM-DD for the day it started}
        {--dry-run : Report what would go and change nothing}
        {--force : Do not ask before changing anything}';

    protected $description = 'Keep only the trial classes and clear the practice history generated for them';

    public function handle(TrimToPilotClasses $trim): int
    {
        $pilot = (array) config('school.pilot_classes');
        $dryRun = (bool) $this->option('dry-run');

        if ($pilot === []) {
            $this->error('No trial class in config/school.php: that would remove every class.');

            return self::FAILURE;
        }

        [$keep, $malformed] = $this->keep();

        if ($malformed !== []) {
            $this->error('Write --keep as username or username:YYYY-MM-DD, not: '.implode(', ', $malformed));

            return self::FAILURE;
        }

        $this->line('Trial classes: '.implode(', ', $pilot));

        foreach ($keep as $username => $from) {
            $this->line($from === null ? "Untouched: {$username}" : "Untouched from {$from}: {$username}");
        }

        $warning = 'This deletes every class outside the trial with its students’ accounts, and the '
            .'trial classes’ practice history. Continue?';

        if (! $dryRun && ! $this->option('force') && ! $this->confirm($warning)) {
            $this->info('Nothing was changed.');

            return self::FAILURE;
        }

        $report = $trim->handle($keep, $dryRun);

        $this->table(
            ['Class removed', 'Accounts deleted'],
            collect($report['classes'])->map(fn (int $count, string $name) => [$name, $count])->values()->all(),
        );
        $this->table(
            ['Practice cleared', 'Rows'],
            collect($report['history'])->map(fn (int $count, string $table) => [$table, $count])->values()->all(),
        );

        $this->line("Student accounts deleted: {$report['students']}");
        $this->line("Vocabulary checks: {$report['assignments']} assignments and {$report['checks']} checks removed");
        $this->line("Teachers left without a class: {$report['teachers_without_class']}");

        if ($report['unknown'] !== []) {
            $this->warn('No account with this username: '.implode(', ', $report['unknown']));
        }

        if ($dryRun) {
            $this->warn('Dry run: nothing was changed.');

            return self::SUCCESS;
        }

        $this->info('Done. Write the history again with: php artisan db:seed --class=SchoolActivitySeeder');
        $this->info('Then give the badges it earns with: php artisan achievements:backfill');

        return self::SUCCESS;
    }

    /**
     * The --keep options as username => first real day, with whatever could not be read.
     *
     * @return array{0: array<string, ?string>, 1: list<string>}
     */
    private function keep(): array
    {
        $keep = [];
        $malformed = [];

        foreach ((array) $this->option('keep') as $option) {
            [$username, $day] = array_pad(explode(':', (string) $option, 2), 2, null);

            if ($username === '' || ($day !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $day))) {
                $malformed[] = (string) $option;

                continue;
            }

            $keep[$username] = $day;
        }

        return [$keep, $malformed];
    }
}
