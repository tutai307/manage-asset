<?php

namespace App\Console\Commands;

use App\Actions\Achievements\AwardAchievements;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Give every student the badges their practice before badges existed already earns. Run once when
 * badges are launched. These badges stay out of the class feed, so it is not flooded with old
 * news; each student sees one summary pop-up for them. Running it again changes nothing.
 */
class BackfillAchievements extends Command
{
    protected $signature = 'achievements:backfill';

    protected $description = 'Give students the badges their earlier practice earns, without posting them to the class feed';

    public function handle(AwardAchievements $award): int
    {
        $given = 0;

        User::query()
            ->where('role', UserRole::Student->value)
            ->chunkById(200, function ($students) use ($award, &$given) {
                foreach ($students as $student) {
                    $given += $award->handle($student, inFeed: false)->count();
                }
            });

        $this->info("Badges given: {$given}");

        return self::SUCCESS;
    }
}
