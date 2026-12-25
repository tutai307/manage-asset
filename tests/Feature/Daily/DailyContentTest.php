<?php

namespace Tests\Feature\Daily;

use App\Actions\Daily\BuildDailyQuestions;
use App\Models\CurriculumUnit;
use App\Models\ExerciseQuestion;
use App\Models\User;
use Database\Seeders\CurriculumUnitSeeder;
use Database\Seeders\FlashcardDeckSeeder;
use Database\Seeders\UnitFocusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every shipped unit gives a full round whose questions can all be answered.
 */
class DailyContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_shipped_unit_gives_a_full_answerable_round(): void
    {
        $this->seed([CurriculumUnitSeeder::class, UnitFocusSeeder::class, FlashcardDeckSeeder::class]);
        CurriculumUnit::query()->update(['focus_approved' => true]);
        $student = User::factory()->student()->create();
        $skipped = require resource_path('data/daily/skipped-grammar.php');

        foreach (CurriculumUnit::query()->inOrder()->get() as $unit) {
            $name = "{$unit->grade}-{$unit->number}";
            $questions = collect(app(BuildDailyQuestions::class)->handle($student, $unit));
            $marked = $questions->where('format', '!=', 'record');

            $this->assertCount(BuildDailyQuestions::MARKED, $marked, $name);
            $this->assertCount(10, $marked->unique('key'), $name);
            $this->assertCount(4, $marked->where('kind', 'grammar'), $name);
            $this->assertCount(3, $marked->where('kind', 'pronunciation'), $name);
            $this->assertEmpty(array_intersect($skipped, $marked->pluck('prompt')->all()), $name);

            foreach ($marked as $question) {
                if ($question['format'] === 'order') {
                    $built = explode(' ', ExerciseQuestion::normalise(implode(' ', $question['options'])));
                    $right = explode(' ', ExerciseQuestion::normalise($question['answer']));
                    $this->assertEqualsCanonicalizing($right, $built, "{$name}: {$question['answer']}");

                    continue;
                }

                $this->assertContains($question['answer'], $question['options'], "{$name}: {$question['key']}");
                $this->assertSame($question['options'], array_values(array_unique($question['options'])), "{$name}: {$question['key']}");
            }
        }
    }
}
