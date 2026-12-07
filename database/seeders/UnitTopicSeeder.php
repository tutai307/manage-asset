<?php

namespace Database\Seeders;

use App\Actions\Curriculum\GenerateUnitTopic;
use App\Enums\TopicStatus;
use App\Models\CurriculumUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ship ready-made speaking practice for every unit: sentences and role-play situations.
 *
 * Non-destructive: a unit that already has a speaking pack, published or still a teacher's draft,
 * is left alone, so a teacher's work survives re-seeding. Seeded packs are PUBLISHED, because they
 * are reviewed content that ships with the product rather than a fresh AI draft, as with the
 * shipped exercises.
 */
class UnitTopicSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/unit_topics.php');

        if (! file_exists($path)) {
            $this->command?->warn('No speaking seed file yet — run: php artisan curriculum:build-topic-seed');

            return;
        }

        $seed = require $path;
        $created = 0;

        DB::transaction(function () use ($seed, &$created) {
            foreach (CurriculumUnit::query()->inOrder()->get() as $unit) {
                $data = $seed["{$unit->grade}-{$unit->number}"] ?? null;

                if ($data === null || $unit->topics()->exists()) {
                    continue;
                }

                $topic = $unit->topics()->create([
                    'slug' => GenerateUnitTopic::uniqueSlug($unit),
                    'emoji' => $unit->emoji,
                    'title_en' => $unit->title_en,
                    'title_vi' => $unit->title_vi,
                    'description_vi' => $data['description_vi'],
                    'description_en' => $data['description_en'],
                    'status' => TopicStatus::Published,
                    'sort_order' => 100 + $unit->number,
                ]);

                foreach ($data['patterns'] as $i => $pattern) {
                    $topic->sentencePatterns()->create([...$pattern, 'sort_order' => $i + 1]);
                }

                foreach ($data['scenarios'] as $i => $scenario) {
                    $topic->roleplayScenarios()->create([...$scenario, 'sort_order' => $i + 1]);
                }

                $created++;
            }
        });

        $this->command?->info("Unit speaking packs seeded: {$created}.");
    }
}
