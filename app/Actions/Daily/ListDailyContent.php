<?php

namespace App\Actions\Daily;

use App\Enums\DailyContentKind;
use App\Enums\DailyReviewStatus;
use App\Enums\SoundGroup;
use App\Models\CurriculumUnit;
use App\Models\DailyReview;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Every piece of daily practice content of a unit, with the teachers' decision on it. The single
 * place that says what is approved: the review screen and the students' rounds both read it.
 *
 * The unit's words and meanings are not here: a teacher approves those with the unit's focus.
 */
class ListDailyContent
{
    /**
     * @return Collection<string, array{id: string, kind: DailyContentKind, subject: string, fingerprint: string, status: DailyReviewStatus, doubtful: bool, content: array<string, mixed>, source: string, reviewer: ?string}> by id
     */
    public function handle(CurriculumUnit $unit): Collection
    {
        $deck = $unit->flashcardDeck;
        $deck = $deck?->status->isVisibleToStudents() ? $deck : null;
        $reviews = $unit->dailyReviews->keyBy(fn (DailyReview $review) => $review->kind->value.':'.$review->subject);

        return $this->grammar($deck?->grammar ?? [], $reviews)
            ->concat($this->examples($unit, $deck?->cards ?? [], $reviews))
            ->keyBy('id');
    }

    /**
     * The sounds every unit practises.
     */
    public function sounds(): Collection
    {
        $reviews = DailyReview::query()->whereNull('curriculum_unit_id')->with('reviewer:id,name')->get()
            ->keyBy(fn (DailyReview $review) => $review->kind->value.':'.$review->subject);

        return collect(SoundGroup::cases())
            ->map(fn (SoundGroup $group) => $this->item(DailyContentKind::Sound, $group->value, ['group' => $group->value, ...$group->content()], $reviews))
            ->keyBy('id');
    }

    private function grammar(array $points, Collection $reviews): Collection
    {
        static $doubtful = null;
        $doubtful ??= array_flip(require resource_path('data/daily/doubtful-grammar.php'));

        return collect($points)
            ->flatMap(fn (array $point) => array_map(fn (array $quiz) => ['point' => $point['title'], 'quiz' => $quiz], $point['quiz'] ?? []))
            ->unique('quiz.prompt')
            ->map(function (array $row) use ($doubtful, $reviews) {
                $quiz = $row['quiz'];
                $content = [
                    'point' => $row['point'],
                    'prompt' => trim(str_replace('**', '', $quiz['prompt'])),
                    'options' => array_values($quiz['options'] ?? []),
                    'answer' => (string) ($quiz['options'][$quiz['answer'] ?? -1] ?? ''),
                    'explanation_vi' => $quiz['explanation_vi'] ?? '',
                ];

                return $this->item(DailyContentKind::Grammar, $quiz['prompt'], $content, $reviews,
                    doubtful: isset($doubtful[$quiz['prompt']]) || ! self::isAnswerable($content));
            });
    }

    /**
     * @param  array<string, array<string, string>>  $cards
     */
    private function examples(CurriculumUnit $unit, array $cards, Collection $reviews): Collection
    {
        $meanings = $unit->vocabulary->mapWithKeys(fn ($word) => [Str::lower($word->word) => $word->meaning_vi]);

        // A card whose word the teacher has since taken out of the unit is no longer asked.
        return collect($cards)
            ->filter(fn (array $card, string|int $word) => $meanings->has((string) $word) && filled($card['example_en'] ?? null))
            ->map(fn (array $card, string|int $word) => $this->item(DailyContentKind::Example, (string) $word, [
                'word' => (string) $word,
                'meaning_vi' => $meanings[$word],
                'ipa' => $card['ipa'] ?? '',
                'example_en' => $card['example_en'],
                'example_vi' => $card['example_vi'] ?? '',
            ], $reviews))
            ->values();
    }

    /**
     * Whether a grammar question has distinct options, the right one among them.
     *
     * @param  array{prompt: string, options: list<string>, answer: string}  $content
     */
    public static function isAnswerable(array $content): bool
    {
        return $content['answer'] !== ''
            && count($content['options']) >= 2
            && in_array($content['answer'], $content['options'], true)
            && count(array_unique(array_map(Str::lower(...), $content['options']))) === count($content['options']);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function item(DailyContentKind $kind, string $subject, array $content, Collection $reviews, bool $doubtful = false): array
    {
        $subject = md5($subject);
        $fingerprint = md5(json_encode($content));
        $review = $reviews->get("{$kind->value}:{$subject}");
        // A decision on an earlier wording says nothing about this one.
        $review = $review?->fingerprint === $fingerprint ? $review : null;

        $id = "{$kind->value}:{$subject}:{$fingerprint}";
        $current = $review?->content ?? $content;

        return [
            'id' => $id,
            'kind' => $kind,
            'subject' => $subject,
            'fingerprint' => $fingerprint,
            'status' => $review?->status ?? DailyReviewStatus::Pending,
            'doubtful' => $doubtful,
            'content' => $current,
            // The id with the wording as corrected: what a student's question was made from.
            'source' => $id.':'.md5(json_encode($current)),
            'reviewer' => $review?->reviewer?->name,
        ];
    }
}
