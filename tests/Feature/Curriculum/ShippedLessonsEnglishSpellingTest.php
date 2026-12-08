<?php

namespace Tests\Feature\Curriculum;

use App\Models\ExerciseQuestion;
use App\Models\SentencePattern;
use App\Models\SkillExercise;
use App\Services\Ai\VietnameseLetters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * English text in the shipped lessons is English only: Vietnamese words stay in the Vietnamese
 * fields.
 */
class ShippedLessonsEnglishSpellingTest extends TestCase
{
    use RefreshDatabase;

    private const ENGLISH_FIELDS = [
        'title_en', 'instructions_en', 'passage', 'prompt_en', 'prompt', 'options', 'answer',
        'english', 'situation_en', 'opening_line', 'description_en', 'ai_role', 'student_role',
    ];

    public function test_the_seed_files_have_no_vietnamese_words_in_english_text(): void
    {
        $found = [];

        foreach (['unit_exercises', 'unit_topics'] as $file) {
            $this->collect(require database_path("seeders/data/{$file}.php"), '', $file, $found);
        }

        $this->assertSame([], $found);
    }

    public function test_the_migration_rewrites_shipped_text_and_keeps_what_a_teacher_edited(): void
    {
        $shipped = SkillExercise::factory()->create(['title_en' => 'At Quán Cơm Tấm']);
        $edited = SkillExercise::factory()->create(['title_en' => 'At Quán Cơm Tấm with my class']);
        $question = ExerciseQuestion::factory()->for($shipped, 'exercise')->create([
            'prompt' => 'Is the cơm tấm spicy?',
            'options' => ['Dà Lạt is smaller and more quiet', 'A teacher wrote this about Hà Nội'],
            'answer' => 'Dà Lạt is smaller and more quiet',
        ]);
        $pattern = SentencePattern::factory()->create(['english' => 'I remember my grandmother making bánh chưng for Tết.']);

        (require database_path('migrations/2026_12_11_000002_write_shipped_lessons_in_english_spelling.php'))->up();

        $this->assertSame('At the Broken Rice Restaurant', $shipped->fresh()->title_en);
        $this->assertSame('At Quán Cơm Tấm with my class', $edited->fresh()->title_en);
        $question->refresh();
        $this->assertSame('Is the broken rice spicy?', $question->prompt);
        $this->assertSame(['Da Lat is smaller and more quiet', 'A teacher wrote this about Hà Nội'], $question->options);
        $this->assertSame('Da Lat is smaller and more quiet', $question->answer);
        $this->assertSame('I remember my grandmother making chung cake for Tet.', $pattern->fresh()->english);
    }

    /**
     * @param  array<string, string>  $found
     */
    private function collect(mixed $value, string $key, string $path, array &$found): void
    {
        if (is_array($value)) {
            foreach ($value as $childKey => $child) {
                $this->collect($child, is_string($childKey) ? $childKey : $key, "{$path}.{$childKey}", $found);
            }

            return;
        }

        if (is_string($value) && in_array($key, self::ENGLISH_FIELDS, true) && VietnameseLetters::appearIn($value)) {
            $found[$path] = $value;
        }
    }
}
