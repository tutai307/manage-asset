<?php

namespace App\Console\Commands;

use App\Actions\Curriculum\SaveUnitFocus;
use App\Actions\Flashcards\GenerateFlashcardDeck;
use App\Exceptions\AiUnavailableException;
use App\Models\CurriculumUnit;
use App\Models\UnitVocabulary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Build the shipped flashcard decks for every unit, once (AM-035).
 *
 * The decks are written to a seed file and committed, so a new installation has flashcards with
 * examples and grammar cards for all 48 units without any AI call or wait. Several runs (one per
 * grade) may work side by side: each write merges into the file under a lock.
 */
class BuildFlashcardSeed extends Command
{
    protected $signature = 'curriculum:build-flashcard-seed
        {--grade=* : Only these grades (default: all)}
        {--unit=* : Only these units, as grade-number (e.g. 8-8)}
        {--only-missing : Skip units that already have a deck in the seed file}';

    protected $description = 'Draft a flashcard deck per unit and write them to the seed file';

    public function handle(GenerateFlashcardDeck $generateFlashcardDeck, SaveUnitFocus $saveUnitFocus): int
    {
        $path = database_path('seeders/data/flashcard_decks.php');
        $existing = File::exists($path) ? require $path : [];

        // A new installation gets the shipped word lists, so the decks are written for those,
        // not for whatever this machine's teachers have since changed.
        $focusPath = database_path('seeders/data/unit_focus.php');
        $shippedFocus = File::exists($focusPath) ? require $focusPath : [];

        $units = CurriculumUnit::query()
            ->when($this->option('grade'), fn ($q, $grades) => $q->whereIn('grade', $grades))
            ->with('vocabulary')
            ->inOrder()
            ->get();

        $failed = [];

        foreach ($units as $unit) {
            $key = "{$unit->grade}-{$unit->number}";

            if ($this->option('unit') && ! in_array($key, $this->option('unit'), true)) {
                continue;
            }

            if ($this->option('only-missing') && isset($existing[$key])) {
                continue;
            }

            if (isset($shippedFocus[$key]['vocabulary'])) {
                $unit->setRelation('vocabulary', collect($saveUnitFocus->parse($shippedFocus[$key]['vocabulary']))
                    ->map(fn (array $entry) => new UnitVocabulary($entry)));
                $unit->grammar_en = $shippedFocus[$key]['grammar_en'] ?? $unit->grammar_en;
                $unit->grammar_vi = $shippedFocus[$key]['grammar_vi'] ?? $unit->grammar_vi;
            }

            if (! $unit->hasApprovedFocus()) {
                $this->warn("  skip  {$key} — no vocabulary yet, run curriculum:build-focus-seed first");

                continue;
            }

            try {
                $deck = $generateFlashcardDeck->draft($unit);
            } catch (AiUnavailableException $e) {
                $failed[] = $key;
                $this->warn("  FAIL  {$key}: {$e->getMessage()}");

                continue;
            }

            $this->merge($path, $key, $deck);

            $quiz = array_sum(array_map(fn ($point) => count($point['quiz']), $deck['grammar']));
            $this->info(sprintf('  ok    %s %s — %d/%d cards, %d grammar, %d quiz',
                $key, $unit->title_en, count($deck['cards']), $unit->vocabulary->count(), count($deck['grammar']), $quiz));
        }

        $this->newLine();
        $this->line('Seed file: '.$path);

        if ($failed !== []) {
            $this->warn('Failed: '.implode(', ', $failed).' — re-run with --only-missing.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Re-read the file under a lock and add this unit, so parallel runs do not lose each other's work.
     */
    private function merge(string $path, string $key, array $deck): void
    {
        $lock = fopen($path.'.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            clearstatcache(true, $path);
            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($path, true);
            }

            $seed = File::exists($path) ? require $path : [];
            $seed[$key] = $deck;
            ksort($seed, SORT_NATURAL);

            File::put($path, $this->export($seed));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
            @unlink($path.'.lock');
        }
    }

    private function export(array $seed): string
    {
        $header = <<<'PHP'
        <?php

        /*
         * Flashcard decks for every unit of Tiếng Anh 6–9 (Global Success): an emoji, IPA and example
         * for each word of the unit's vocabulary, and grammar cards with practice questions.
         *
         * Drafted with `php artisan curriculum:build-flashcard-seed`, written fresh from each unit's
         * vocabulary — never copied from a textbook (ADR-0005). Shipped so that students have full
         * flashcards for all 48 units without any AI call. The seeder never touches a unit that
         * already has a deck, so a teacher's redraft survives re-seeding.
         *
         * Key: "<grade>-<unit number>" => ['cards' => [lower-cased word => extras], 'grammar' => [...]].
         */

        return
        PHP;

        $exported = var_export($seed, true);
        $exported = preg_replace('/^(\s*)array \(/m', '$1[', $exported);
        $exported = preg_replace('/^(\s*)\),?$/m', '$1],', $exported);
        $exported = preg_replace('/=>\s*\n\s*\[/', '=> [', $exported);
        $exported = rtrim(rtrim(trim($exported), ','), ']').']';

        return $header.' '.$exported.";\n";
    }
}
