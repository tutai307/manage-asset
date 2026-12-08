<?php

namespace App\Console\Commands;

use App\Actions\Curriculum\GenerateUnitTopic;
use App\Exceptions\AiUnavailableException;
use App\Models\CurriculumUnit;
use App\Models\Topic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Build the shipped speaking practice for every unit, once: useful sentences and two role-play
 * situations per unit, the same pack a teacher gets from "Generate" on the unit page.
 *
 * The packs are written to a seed file and committed, so teachers no longer generate them unit by
 * unit, and a new installation has speaking practice for all 48 units without an AI call. Only the
 * unit's title and focus are sent to the AI, never anything about a student.
 */
class BuildUnitTopicSeed extends Command
{
    protected $signature = 'curriculum:build-topic-seed
        {--grade=* : Only these grades (default: all)}
        {--only-missing : Skip units already in the seed file}
        {--path= : Seed file to write (default: database/seeders/data/unit_topics.php)}';

    protected $description = 'Draft the speaking practice pack of every unit and write them to the seed file';

    public function handle(GenerateUnitTopic $generateUnitTopic): int
    {
        $path = $this->option('path') ?: database_path('seeders/data/unit_topics.php');
        $seed = File::exists($path) ? require $path : [];

        $units = CurriculumUnit::query()
            ->when($this->option('grade'), fn ($q, $grades) => $q->whereIn('grade', $grades))
            ->inOrder()
            ->get();

        $failed = [];

        foreach ($units as $unit) {
            $key = "{$unit->grade}-{$unit->number}";

            if ($this->option('only-missing') && isset($seed[$key])) {
                continue;
            }

            // Generated into the database, read back, then rolled back: the seed file is the
            // artefact, not this machine's database.
            DB::beginTransaction();
            try {
                $topic = $generateUnitTopic->handle($unit);
                $seed[$key] = $this->toArray($topic);
            } catch (AiUnavailableException $e) {
                $failed[] = $key;
                $this->warn("  FAIL  {$key}: {$e->getMessage()}");

                continue;
            } finally {
                DB::rollBack();
            }

            $this->info("  ok    {$key} {$unit->title_en} — ".count($seed[$key]['patterns']).' sentences, '.count($seed[$key]['scenarios']).' situations');
            $this->write($path, $seed);
        }

        $this->newLine();
        $this->line('Seed file: '.$path);
        $this->line('Units in file: '.count($seed));

        if ($failed !== []) {
            $this->warn('Failed: '.implode(', ', $failed).' — re-run with --only-missing.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Topic $topic): array
    {
        return [
            'description_vi' => $topic->description_vi,
            'description_en' => $topic->description_en,
            'patterns' => $topic->sentencePatterns->map(fn ($pattern) => [
                'english' => $pattern->english,
                'vietnamese' => $pattern->vietnamese,
                'note_vi' => $pattern->note_vi,
            ])->all(),
            'scenarios' => $topic->roleplayScenarios->map(fn ($scenario) => [
                'title_en' => $scenario->title_en,
                'title_vi' => $scenario->title_vi,
                'situation_vi' => $scenario->situation_vi,
                'situation_en' => $scenario->situation_en,
                'ai_role' => $scenario->ai_role,
                'student_role' => $scenario->student_role,
                'opening_line' => $scenario->opening_line,
            ])->all(),
        ];
    }

    private function write(string $path, array $seed): void
    {
        ksort($seed, SORT_NATURAL);

        $header = <<<'PHP'
        <?php

        /*
         * Speaking practice for every unit of Tiếng Anh 6–9 (Global Success): useful sentences and two
         * role-play situations per unit.
         *
         * Drafted with `php artisan curriculum:build-topic-seed`, written fresh from each unit's title
         * and focus — never copied from a textbook (ADR-0005). Shipped so that teachers do not generate
         * them unit by unit. Teachers edit or hide them on the unit page; the seeder never touches a
         * unit that already has a speaking pack.
         *
         * Key: "<grade>-<unit number>" => pack.
         */

        return
        PHP;

        $exported = var_export($seed, true);
        $exported = preg_replace('/^(\s*)array \(/m', '$1[', $exported);
        $exported = preg_replace('/^(\s*)\),?$/m', '$1],', $exported);
        $exported = preg_replace('/=>\s*\n\s*\[/', '=> [', $exported);
        $exported = rtrim(rtrim(trim($exported), ','), ']').']';

        File::put($path, $header.' '.$exported.";\n");
    }
}
