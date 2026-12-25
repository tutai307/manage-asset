<?php

namespace Tests\Feature\Daily;

use App\Actions\Daily\BuildDailyQuestions;
use App\Actions\Daily\ListDailyContent;
use App\Actions\Daily\ReviewDailyContent;
use App\Enums\DailyReviewStatus;
use App\Models\CurriculumUnit;
use App\Models\ExerciseQuestion;
use App\Models\User;
use Database\Seeders\CurriculumUnitSeeder;
use Database\Seeders\FlashcardDeckSeeder;
use Database\Seeders\UnitFocusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every shipped unit gives a full round whose questions can all be answered, before and after its
 * content is reviewed.
 */
class DailyContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CurriculumUnitSeeder::class, UnitFocusSeeder::class, FlashcardDeckSeeder::class]);
        CurriculumUnit::query()->update(['focus_approved' => true]);
    }

    public function test_every_unit_gives_a_full_round_of_approved_words_before_any_review(): void
    {
        $student = User::factory()->student()->create();

        foreach (CurriculumUnit::query()->inOrder()->get() as $unit) {
            $questions = collect(app(BuildDailyQuestions::class)->handle($student, $unit));

            $this->assertCount(BuildDailyQuestions::MARKED, $questions->where('format', '!=', 'record'), $unit->label());
            $this->assertEmpty($questions->whereNotNull('source'), $unit->label());
            $this->assertEmpty($questions->whereIn('kind', ['grammar']), $unit->label());
        }
    }

    public function test_every_shipped_unit_gives_a_full_answerable_round_once_reviewed(): void
    {
        $student = User::factory()->student()->create();
        $teacher = User::factory()->englishTeacher()->create();
        $list = app(ListDailyContent::class);
        $review = app(ReviewDailyContent::class);

        foreach ($list->sounds() as $item) {
            $review->handle($teacher, null, $item, DailyReviewStatus::Approved);
        }

        foreach (CurriculumUnit::query()->inOrder()->get() as $unit) {
            foreach ($list->handle($unit)->where('doubtful', false) as $item) {
                $review->handle($teacher, $unit, $item, DailyReviewStatus::Approved);
            }

            $name = "{$unit->grade}-{$unit->number}";
            $questions = collect(app(BuildDailyQuestions::class)->handle($student, $unit->fresh()));
            $marked = $questions->where('format', '!=', 'record');

            $this->assertCount(BuildDailyQuestions::MARKED, $marked, $name);
            $this->assertCount(10, $marked->unique('key'), $name);
            $this->assertCount(4, $marked->where('kind', 'grammar'), $name);
            $this->assertCount(3, $marked->where('kind', 'pronunciation'), $name);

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
