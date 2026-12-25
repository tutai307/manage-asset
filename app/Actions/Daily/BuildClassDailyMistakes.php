<?php

namespace App\Actions\Daily;

use App\Enums\DailyItemKind;
use App\Enums\SoundGroup;
use App\Models\Classroom;
use App\Models\DailyAnswer;
use Illuminate\Support\Collection;

/**
 * What a class got wrong most in daily practice lately, counted over the class: it names the
 * grammar point, word or sound, never a student.
 */
class BuildClassDailyMistakes
{
    public const DAYS = 14;

    private const SHOWN = 5;

    /** Fewer answers than this say nothing about a class. */
    private const MIN_ANSWERS = 3;

    /**
     * @return Collection<int, array{kind: DailyItemKind, label: string, wrong: int, answers: int}>
     */
    public function handle(Classroom $classroom): Collection
    {
        return DailyAnswer::query()
            ->whereIn('user_id', $classroom->students()->select('users.id'))
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->groupBy('kind', 'focus')
            ->selectRaw('kind, focus, count(*) as answers, sum(case when is_correct = 0 then 1 else 0 end) as wrong')
            ->havingRaw('count(*) >= ? and sum(case when is_correct = 0 then 1 else 0 end) > 0', [self::MIN_ANSWERS])
            ->orderByRaw('sum(case when is_correct = 0 then 1 else 0 end) * 1.0 / count(*) desc')
            ->orderByDesc('wrong')
            ->limit(self::SHOWN)
            ->get()
            ->map(fn (DailyAnswer $row) => [
                'kind' => $row->kind,
                'label' => $this->label($row->kind, $row->focus),
                'wrong' => (int) $row->wrong,
                'answers' => (int) $row->answers,
            ]);
    }

    private function label(DailyItemKind $kind, string $focus): string
    {
        return match (true) {
            $kind === DailyItemKind::Pronunciation => SoundGroup::tryFrom($focus)?->label() ?? $focus,
            $focus === 'word_order' => __('daily.word_order'),
            default => $focus,
        };
    }
}
