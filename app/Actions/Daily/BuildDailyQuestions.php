<?php

namespace App\Actions\Daily;

use App\Enums\DailyContentKind;
use App\Enums\DailyItemFormat;
use App\Enums\DailyItemKind;
use App\Enums\DailyReviewStatus;
use App\Enums\SoundGroup;
use App\Models\CurriculumUnit;
use App\Models\DailyAnswer;
use App\Models\DailySession;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Pick the questions of one daily practice round: grammar, vocabulary and pronunciation from the
 * unit's approved words and the content a teacher has approved, then one read-aloud that is not
 * marked. Until enough is approved, vocabulary questions fill the round.
 *
 * Questions the student last got wrong come back first, then ones never seen, then the ones
 * answered longest ago. No AI is called.
 */
class BuildDailyQuestions
{
    public const MARKED = 10;

    private const GRAMMAR = 4;

    private const GRAMMAR_CHOICES = 3;

    private const VOCABULARY = 3;

    private const OPTIONS = 4;

    /** The student's most recent answers that decide what comes back. */
    private const HISTORY = 2000;

    /** Word sounds a final-consonant question can be about, each with sounds it is confused with. */
    private const ENDINGS = [
        'tʃ' => ['ʃ', 't'], 'dʒ' => ['ʒ', 'z'],
        'p' => ['b', 't'], 'b' => ['p', 'd'], 't' => ['d', 's'], 'd' => ['t', 'z'],
        'k' => ['ɡ', 't'], 'ɡ' => ['k', 'd'], 'f' => ['v', 'p'], 'v' => ['f', 'b'],
        's' => ['z', 't'], 'z' => ['s', 'd'], 'ʃ' => ['s', 'tʃ'], 'θ' => ['s', 't'],
    ];

    /** @var Collection<string, DailyAnswer> latest answer by question key */
    private Collection $history;

    public function __construct(private readonly ListDailyContent $listContent) {}

    /**
     * @return list<array<string, mixed>> empty when the unit has no approved vocabulary
     */
    public function handle(User $user, CurriculumUnit $unit): array
    {
        if (! $unit->hasApprovedFocus()) {
            return [];
        }

        $this->history = DailyAnswer::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(self::HISTORY)
            ->get(['id', 'question_key', 'is_correct'])
            ->unique('question_key')
            ->keyBy('question_key');

        $words = $unit->vocabulary()->get()->unique(fn ($word) => Str::lower($word->word))->values();
        // Approved content only, for everyone: a teacher trying it out sees what students see.
        $approved = $this->listContent->handle($unit)->where('status', DailyReviewStatus::Approved);
        $cards = $approved->where('kind', DailyContentKind::Example)
            ->mapWithKeys(fn (array $item) => [$item['content']['word'] => [...$item['content'], 'source' => $item['source']]])
            ->all();

        $order = $this->orderItems($unit, $cards);
        $grammar = $this->pick($this->grammarItems($unit, $approved->where('kind', DailyContentKind::Grammar)), self::GRAMMAR_CHOICES);
        $grammar = [...$grammar, ...$this->pick($order, self::GRAMMAR - count($grammar))];

        $sounds = $this->pronunciationItems($user, $unit, $cards);

        // One of each kind of vocabulary question first, then as many as the round still needs.
        $vocabulary = $this->vocabularyItems($unit, $words, $cards);
        $needed = max(self::VOCABULARY, self::MARKED - count($grammar) - count($sounds));
        $chosen = [];
        foreach ($vocabulary as $items) {
            $chosen = [...$chosen, ...$this->pick($items, 1, $chosen)];
        }
        $chosen = [...$chosen, ...$this->pick($vocabulary->flatten(1), $needed - count($chosen), $chosen)];

        $questions = collect([...$grammar, ...$sounds, ...$chosen])->shuffle()->values()->all();

        return [...$questions, $this->readAloud($words, $cards)];
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $approved
     * @return Collection<int, array<string, mixed>>
     */
    private function grammarItems(CurriculumUnit $unit, Collection $approved): Collection
    {
        return $approved
            ->map(fn (array $item) => $this->item(
                "grammar:{$unit->id}:{$item['subject']}",
                DailyItemKind::Grammar,
                DailyItemFormat::Choice,
                focus: Str::limit($item['content']['point'], 150, '…'),
                ask: 'grammar',
                prompt: $item['content']['prompt'],
                options: collect($item['content']['options'])->shuffle()->all(),
                answer: $item['content']['answer'],
                explanation: $item['content']['explanation_vi'] ?: null,
                source: $item['source'],
            ))
            ->values();
    }

    /**
     * Short example sentences of the unit's words, to put back in order from their meaning.
     *
     * @param  array<string, array<string, string>>  $cards
     * @return Collection<int, array<string, mixed>>
     */
    private function orderItems(CurriculumUnit $unit, array $cards): Collection
    {
        return collect($cards)
            ->filter(fn (array $card) => filled($card['example_vi'] ?? null) && ! preg_match('/[,;:"]|[.?!].+/u', $card['example_en'] ?? ','))
            ->map(function (array $card, string $word) use ($unit) {
                $sentence = trim($card['example_en']);
                $tiles = preg_split('/\s+/', rtrim($sentence, '.?!'));

                return $this->item(
                    "order:{$unit->id}:{$word}",
                    DailyItemKind::Grammar,
                    DailyItemFormat::Order,
                    focus: 'word_order',
                    ask: 'order',
                    prompt: $card['example_vi'],
                    options: $this->scramble($tiles),
                    answer: $sentence,
                    source: $card['source'],
                );
            })
            ->filter(fn (array $item) => count($item['options']) >= 4 && count($item['options']) <= 8)
            ->values();
    }

    /**
     * @param  Collection<int, UnitVocabulary>  $words
     * @param  array<string, array<string, string>>  $cards
     * @return Collection<string, Collection<int, array<string, mixed>>> by kind of question
     */
    private function vocabularyItems(CurriculumUnit $unit, Collection $words, array $cards): Collection
    {
        // "as...as" is a pattern, not a word that can be heard or put in a gap.
        $words = $words->reject(fn ($word) => str_contains($word->word, '...'))->values();
        $items = ['gap' => collect(), 'meaning' => collect(), 'heard' => collect()];

        foreach ($words as $word) {
            // Words that mean the same ("big", "large") are never offered against each other.
            $others = $words
                ->reject(fn ($other) => $other->is($word) || $this->sameMeaning($other->meaning_vi, $word->meaning_vi))
                ->shuffle()
                ->sortByDesc(fn ($other) => $other->part_of_speech === $word->part_of_speech)
                ->unique(fn ($other) => Str::lower($other->meaning_vi))
                ->take(self::OPTIONS - 1);

            if ($others->count() < 2) {
                continue;
            }

            $key = "{$unit->id}:".Str::lower($word->word);
            $english = fn () => $others->pluck('word')->push($word->word)->shuffle()->all();
            $card = $cards[Str::lower($word->word)] ?? [];
            $gap = $this->gap($card['example_en'] ?? '', $word->word);

            if ($gap !== null && filled($card['example_vi'] ?? null)) {
                $items['gap']->push($this->item("gap:{$key}", DailyItemKind::Vocabulary, DailyItemFormat::Choice,
                    focus: $word->word, ask: 'gap', prompt: $gap, hint: $card['example_vi'], options: $english(), answer: $word->word, source: $card['source']));
            }

            $items['meaning']->push($this->item("meaning:{$key}", DailyItemKind::Vocabulary, DailyItemFormat::Choice,
                focus: $word->word, ask: 'meaning', prompt: $word->meaning_vi, options: $english(), answer: $word->word));

            $items['heard']->push($this->item("heard:{$key}", DailyItemKind::Vocabulary, DailyItemFormat::Listen,
                focus: $word->word, ask: 'heard', prompt: '', audio: $word->word,
                options: $others->pluck('meaning_vi')->push($word->meaning_vi)->shuffle()->all(),
                answer: $word->meaning_vi, explanation: "{$word->word}: {$word->meaning_vi}"));
        }

        return collect($items);
    }

    /**
     * One question on how a word of the unit ends, and two on today's sound.
     *
     * @param  array<string, array<string, string>>  $cards
     * @return list<array<string, mixed>>
     */
    private function pronunciationItems(User $user, CurriculumUnit $unit, array $cards): array
    {
        $rounds = DailySession::query()->completed()->where('user_id', $user->id)->count();
        $groups = $this->listContent->sounds()->where('status', DailyReviewStatus::Approved)->values();
        $today = $groups->isEmpty() ? null : $groups[($unit->number + $rounds) % $groups->count()]['content']['group'];

        $endings = collect($cards)
            ->map(fn (array $card, string $word) => $this->endingItem($unit, $word, $card['ipa'], $card['source']))
            ->filter()
            ->values();

        // A sound the student missed comes back whatever today's sound is.
        $sounds = $groups
            ->flatMap(fn (array $group) => $this->soundItems(SoundGroup::from($group['content']['group']), $group['source']))
            ->filter(fn (array $item) => $item['focus'] === $today || $this->wasMissed($item));

        return [...$this->pick($endings, 1), ...$this->pick($sounds, 2)];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function soundItems(SoundGroup $group, string $source): Collection
    {
        $content = $group->content();
        $item = fn (string $key, string $ask, string $prompt, string $audio, array $options, string $answer) => $this->item(
            $key, DailyItemKind::Pronunciation, DailyItemFormat::Listen,
            focus: $group->value, ask: $ask, prompt: $prompt, audio: $audio, options: $options, answer: $answer, explanation: $content['tip_vi'], source: $source,
        );

        $pairs = collect($content['pairs'] ?? [])->flatMap(fn (array $pair) => array_map(
            fn (string $word) => $item("pair:{$group->value}:{$word}", 'pair', '', $word, collect($pair)->shuffle()->all(), $word),
            $pair,
        ));

        $words = collect($content['words'] ?? [])->map(fn (string $ending, string $word) => $item(
            "form:{$word}", 'form', $word, $word, str_ends_with($word, 'ed') ? ['/t/', '/d/', '/ɪd/'] : ['/s/', '/z/', '/ɪz/'], $ending,
        ));

        return $pairs->concat($words->values());
    }

    private function endingItem(CurriculumUnit $unit, string $word, string $ipa, string $source): ?array
    {
        $sounds = trim($ipa, '/ ');

        if (preg_match('/[\s().]/', $word.$sounds)) {
            return null;
        }

        $last = in_array(mb_substr($sounds, -2), ['tʃ', 'dʒ'], true) ? mb_substr($sounds, -2) : mb_substr($sounds, -1);
        $others = self::ENDINGS[$last] ?? null;

        if ($others === null) {
            return null;
        }

        return $this->item("ending:{$unit->id}:{$word}", DailyItemKind::Pronunciation, DailyItemFormat::Listen,
            focus: SoundGroup::FinalConsonant->value, ask: 'ending', prompt: $word, audio: $word,
            options: collect([$last, ...$others])->map(fn (string $sound) => "/{$sound}/")->shuffle()->all(),
            answer: "/{$last}/", explanation: "{$word} /{$sounds}/. ".SoundGroup::FinalConsonant->content()['tip_vi'],
            source: $source);
    }

    /**
     * @param  Collection<int, UnitVocabulary>  $words
     * @param  array<string, array<string, string>>  $cards
     */
    private function readAloud(Collection $words, array $cards): array
    {
        $word = $words->reject(fn ($word) => str_contains($word->word, '...'))->random();
        $card = $cards[Str::lower($word->word)] ?? [];
        $sentence = $card['example_en'] ?? '';

        return $this->item('record', DailyItemKind::Pronunciation, DailyItemFormat::Record, focus: 'read_aloud', ask: 'record',
            prompt: $sentence !== '' ? $sentence : $word->word,
            hint: $sentence !== '' ? ($card['example_vi'] ?? null) : $word->meaning_vi,
            audio: $sentence !== '' ? $sentence : $word->word,
            source: $card['source'] ?? null);
    }

    /**
     * The questions the student needs most, never two on the same word.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $taken
     * @return list<array<string, mixed>>
     */
    private function pick(Collection $items, int $count, array $taken = []): array
    {
        $subject = fn (array $item) => $item['kind'] === DailyItemKind::Vocabulary->value ? $item['focus'] : ($item['audio'] ?? $item['key']);
        $used = array_map($subject, $taken);

        return $items
            ->shuffle()
            ->sortBy(fn (array $item) => match (true) {
                $this->wasMissed($item) => -1,
                // Never seen (0) before the ones answered longest ago.
                default => $this->history->get($item['key'])?->id ?? 0,
            })
            ->reject(fn (array $item) => in_array($subject($item), $used, true))
            ->unique($subject)
            ->take(max(0, $count))
            ->values()
            ->all();
    }

    private function wasMissed(array $item): bool
    {
        return $this->history->get($item['key'])?->is_correct === false;
    }

    private function gap(string $sentence, string $word): ?string
    {
        $gap = preg_replace('/(?<![\p{L}-])'.preg_quote($word, '/').'(?![\p{L}-])/iu', '___', $sentence, -1, $count);

        return $count === 1 ? $gap : null;
    }

    /**
     * Whether one word could stand for the other: a shared meaning, or one inside the other
     * ("nên" in "tốt hơn là nên").
     */
    private function sameMeaning(string $a, string $b): bool
    {
        $meanings = fn (string $text) => array_filter(array_map('trim', preg_split('/[,;\/()]/u', Str::lower($text))));

        foreach ($meanings($a) as $one) {
            foreach ($meanings($b) as $other) {
                if (str_contains(" {$one} ", " {$other} ") || str_contains(" {$other} ", " {$one} ")) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $tiles
     * @return list<string>
     */
    private function scramble(array $tiles): array
    {
        if (count(array_unique($tiles)) < 2) {
            return $tiles;
        }

        do {
            $mixed = collect($tiles)->shuffle()->all();
        } while ($mixed === $tiles);

        return $mixed;
    }

    /**
     * @param  list<string>  $options
     * @return array<string, mixed>
     */
    private function item(string $key, DailyItemKind $kind, DailyItemFormat $format, string $focus, string $ask, string $prompt, ?string $hint = null, ?string $audio = null, array $options = [], string $answer = '', ?string $explanation = null, ?string $source = null): array
    {
        return [
            'key' => Str::limit($key, 120, ''),
            'kind' => $kind->value,
            'format' => $format->value,
            'focus' => $focus,
            'ask' => $ask,
            'prompt' => $prompt,
            'hint' => $hint,
            'audio' => $audio,
            'options' => array_values($options),
            'answer' => $answer,
            'explanation_vi' => $explanation,
            // The reviewed content it was made from; none when it only uses the unit's approved words.
            'source' => $source,
        ];
    }
}
