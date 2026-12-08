<?php

namespace App\Console\Commands;

use App\Actions\Classrooms\TrimToPilotClasses;
use Illuminate\Console\Command;
use Throwable;

/**
 * AM-061: keep only the trial classes and clear the practice history written for them, so
 * SchoolActivitySeeder can write it again over the trial's dates.
 *
 * Protect a student who really used the app with --keep=hs.username:2026-12-01 (nothing of theirs
 * from that day on is touched, and the account is never deleted) or --keep=hs.username (nothing of
 * theirs at all). Every run reports exactly what would go before it asks, by doing the whole job in
 * a transaction it rolls back; --dry-run stops there.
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
        $dryRun = (bool) $this->option('dry-run');
        [$keep, $malformed] = $this->keep();

        if ($malformed !== []) {
            $this->error('Write --keep as username or username:YYYY-MM-DD, not: '.implode(', ', $malformed));

            return self::FAILURE;
        }

        $this->line('Trial classes: '.implode(', ', (array) config('school.pilot_classes')));

        foreach ($keep as $username => $from) {
            $this->line($from === null ? "Untouched: {$username}" : "Untouched from {$from}: {$username}");
        }

        try {
            // The whole job, rolled back: the figures below are what a real run would do.
            $this->report($trim->handle($keep, dryRun: true));

            if ($dryRun) {
                $this->warn('Dry run: nothing was changed.');

                return self::SUCCESS;
            }

            if (! $this->option('force') && ! $this->confirm('Delete exactly this, for good?')) {
                $this->info('Nothing was changed.');

                return self::SUCCESS;
            }

            $trim->handle($keep);
        } catch (Throwable $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->info('Done. Write the history again with: php artisan db:seed --class=SchoolActivitySeeder');
        $this->info('Then: php artisan achievements:backfill, and php artisan cache:clear for the dashboards.');

        return self::SUCCESS;
    }

    /**
     * @param  array{classes: array<string, int>, students: int, teachers_without_class: int, orphan_accounts: int, history: array<string, int>, assignments: int, checks: int, kept: array<string, ?string>}  $report
     */
    private function report(array $report): void
    {
        $this->table(
            ['Class to remove', 'Accounts to delete'],
            collect($report['classes'])->map(fn (int $count, string $name) => [$name, $count])->values()->all(),
        );
        $this->table(
            ['Practice to clear', 'Rows'],
            collect($report['history'])->map(fn (int $count, string $table) => [$table, $count])->values()->all(),
        );

        $this->line("Student accounts to delete: {$report['students']}");
        $this->line("Vocabulary checks: {$report['assignments']} assignments and {$report['checks']} checks to remove");
        $this->line("Teachers to be left without a class, keeping their account: {$report['teachers_without_class']}");
        $this->line("Closed accounts in no class, left as they are: {$report['orphan_accounts']}");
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
            [$username, $day] = array_pad(explode(':', trim((string) $option), 2), 2, null);

            if ($username === '' || ($day !== null && ! $this->isDay($day))) {
                $malformed[] = (string) $option;

                continue;
            }

            $keep[$username] = $day;
        }

        return [$keep, $malformed];
    }

    private function isDay(string $day): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
