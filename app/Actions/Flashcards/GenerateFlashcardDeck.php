<?php

namespace App\Actions\Flashcards;

use App\Enums\TopicStatus;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\ExerciseNotReadyException;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use App\Services\Ai\OpenRouterClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Draft the flashcard extras for a unit: an emoji, IPA and short example for each approved word,
 * and grammar cards (formula, explanation, examples, practice questions) for the unit's grammar
 * point.
 *
 * The AI never chooses the words — those are the teacher's approved list — and everything it
 * writes is original (ADR-0005). Only the unit's own words and grammar point are sent. A new draft
 * replaces the old deck and goes back to draft until a teacher publishes it again.
 */
class GenerateFlashcardDeck
{
    private const MAX_GRAMMAR_POINTS = 3;

    private const MAX_QUIZ_PER_POINT = 10;

    /** A whole deck is a long answer; the default chat timeout cuts it off. */
    public const TIMEOUT_SECONDS = 120;

    public function __construct(private readonly OpenRouterClient $ai) {}

    /**
     * @throws ExerciseNotReadyException when the unit's vocabulary has not been approved
     * @throws AiUnavailableException
     */
    public function handle(CurriculumUnit $unit): FlashcardDeck
    {
        $payload = $this->draft($unit);

        return FlashcardDeck::query()->updateOrCreate(
            ['curriculum_unit_id' => $unit->id],
            [
                'status' => TopicStatus::Draft,
                'cards' => $payload['cards'],
                'grammar' => $payload['grammar'],
                'model' => (string) config('services.openrouter.model'),
            ],
        );
    }

    /**
     * Ask the AI for the deck without storing it. Used by the shipped seed build too.
     *
     * @return array{cards: array<string, array<string, string>>, grammar: list<array<string, mixed>>}
     *
     * @throws ExerciseNotReadyException when the unit's vocabulary has not been approved
     * @throws AiUnavailableException
     */
    public function draft(CurriculumUnit $unit): array
    {
        if (! $unit->hasApprovedFocus()) {
            throw new ExerciseNotReadyException('curriculum.focus_required');
        }

        $unit->loadMissing('vocabulary');

        $answer = $this->ai->chat([
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => $this->brief($unit)],
        ], maxTokens: 7000, temperature: 0.4, timeout: self::TIMEOUT_SECONDS);

        return $this->decode($answer, $unit);
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You write flashcards for Vietnamese lower-secondary students (CEFR A1-A2), for one unit of their English course.

        Hard rules:
        - Make a card for EVERY word in the list, spelled exactly as given. Do not add other words.
        - Write every example and question yourself. Never reproduce a text or exercise from any textbook.
        - Examples are short (5-10 words), use only easy words, and the setting is Vietnam.
        - English text uses English words only, never Vietnamese words: name Vietnamese things in English ("chess", "rice noodle soup", "Lunar New Year") and write names without Vietnamese accents ("Hanoi", "Tet").
        - Explanations and tips are in simple Vietnamese a 12-year-old understands.
        - Wrap the key part of a formula, example or question in **double asterisks** to highlight it.
        - Reply with JSON only, no markdown fence.

        {
          "cards": [
            {"word": "<exactly as given>", "emoji": "<one emoji>", "ipa": "/.../", "example_en": "...", "example_vi": "<Vietnamese translation>"}
          ],
          "grammar": [
            {
              "title": "<short name of the grammar point, in Vietnamese with the English term>",
              "formula": ["(+) S + V(s/es) + O", "(-) ...", "(?) ..."],
              "explanation_vi": "<when and how to use it, 2-3 sentences>",
              "examples": ["<6 example sentences>"],
              "tip_vi": "<one memory tip>",
              "quiz": [
                {"prompt": "<a sentence with ___ or a short question>", "options": ["...", "...", "..."], "answer": <index of the correct option, from 0>, "explanation_vi": "<why, one sentence>"}
              ]
            }
          ]
        }

        Split the unit's grammar into 1-3 points. Give each point 8 quiz questions with 3 or 4 options and exactly one correct answer.
        PROMPT;
    }

    private function brief(CurriculumUnit $unit): string
    {
        $words = $unit->vocabulary
            ->map(fn ($word) => $word->word.($word->part_of_speech ? " ({$word->part_of_speech})" : '').' = '.$word->meaning_vi)
            ->implode("\n- ");

        return "Grade {$unit->grade}, Unit {$unit->number}: \"{$unit->title_en}\" ({$unit->title_vi}).\n"
            .'Grammar point of this unit: '.($unit->grammar_en ?: 'not specified')
            .($unit->grammar_vi ? " ({$unit->grammar_vi})" : '')."\n"
            ."Words:\n- {$words}";
    }

    /**
     * @return array{cards: array<string, array<string, string>>, grammar: list<array<string, mixed>>}
     */
    private function decode(string $answer, CurriculumUnit $unit): array
    {
        // The model sometimes adds a word before or after the object; read only the object.
        $start = strpos($answer, '{');
        $end = strrpos($answer, '}');
        $payload = $start !== false && $end > $start ? json_decode(substr($answer, $start, $end - $start + 1), true) : null;

        if (! is_array($payload)) {
            $this->fail($answer);
        }

        // Keep extras only for words that are really on the unit's list.
        $words = $unit->vocabulary->mapWithKeys(fn ($word) => [Str::lower($word->word) => true]);
        $cards = [];

        foreach ((array) ($payload['cards'] ?? []) as $card) {
            $key = is_array($card) ? Str::lower(trim((string) ($card['word'] ?? ''))) : '';

            if ($key === '' || ! isset($words[$key])) {
                continue;
            }

            $cards[$key] = [
                'emoji' => $this->text($card['emoji'] ?? '', 16),
                'ipa' => $this->text($card['ipa'] ?? '', 60),
                'example_en' => $this->text($card['example_en'] ?? '', 200),
                'example_vi' => $this->text($card['example_vi'] ?? '', 200),
            ];
        }

        $grammar = [];

        foreach (array_slice((array) ($payload['grammar'] ?? []), 0, self::MAX_GRAMMAR_POINTS) as $point) {
            if (! is_array($point) || ! filled($point['title'] ?? null) || ! filled($point['explanation_vi'] ?? null)) {
                continue;
            }

            $grammar[] = [
                'title' => $this->text($point['title'], 150),
                'formula' => $this->lines($point['formula'] ?? [], 6, 200),
                'explanation_vi' => $this->text($point['explanation_vi'], 1000),
                'examples' => $this->lines($point['examples'] ?? [], 10, 200),
                'tip_vi' => $this->text($point['tip_vi'] ?? '', 300),
                'quiz' => $this->quiz($point['quiz'] ?? []),
            ];
        }

        if ($cards === [] && $grammar === []) {
            $this->fail($answer);
        }

        return ['cards' => $cards, 'grammar' => $grammar];
    }

    /**
     * @return list<array{prompt: string, options: list<string>, answer: int, explanation_vi: string}>
     */
    private function quiz(mixed $raw): array
    {
        $questions = [];

        foreach ((array) $raw as $item) {
            if (! is_array($item) || ! filled($item['prompt'] ?? null) || ! is_numeric($item['answer'] ?? null)) {
                continue;
            }

            $options = $this->lines($item['options'] ?? [], 4, 120);
            $answer = (int) $item['answer'];

            // A question whose answer is not one of its options would be unanswerable.
            if (count($options) < 2 || $answer < 0 || $answer >= count($options)) {
                continue;
            }

            $questions[] = [
                'prompt' => $this->text($item['prompt'], 300),
                'options' => $options,
                'answer' => $answer,
                'explanation_vi' => $this->text($item['explanation_vi'] ?? '', 300),
            ];

            if (count($questions) === self::MAX_QUIZ_PER_POINT) {
                break;
            }
        }

        return $questions;
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $raw, int $max, int $length): array
    {
        $lines = array_map(fn ($line) => is_scalar($line) ? $this->text((string) $line, $length) : '', (array) $raw);

        return array_slice(array_values(array_filter($lines, fn ($line) => $line !== '')), 0, $max);
    }

    private function text(mixed $value, int $length): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, $length) : '';
    }

    private function fail(string $answer): never
    {
        Log::warning('Flashcard deck could not be parsed', ['answer' => mb_substr($answer, 0, 500)]);

        throw new AiUnavailableException('The flashcard deck could not be parsed.');
    }
}
