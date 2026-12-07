<?php

namespace App\Console\Commands;

use App\Actions\Classrooms\DeleteGraduates;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Delete the accounts of students who left school more than a year ago. Scheduled daily.
 */
class DeleteOldGraduates extends Command
{
    protected $signature = 'students:delete-old-graduates';

    protected $description = 'Delete the accounts of students who left school more than a year ago';

    public function handle(DeleteGraduates $delete): int
    {
        $count = $delete->handle(User::query()->where('graduated_at', '<=', now()->subDays(DeleteGraduates::KEEP_DAYS)));

        $this->info("Accounts deleted: {$count}");

        return self::SUCCESS;
    }
}
