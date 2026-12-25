<?php

namespace App\Actions\Daily;

use App\Enums\DailyContentKind;
use App\Enums\DailyReviewStatus;
use App\Models\CurriculumUnit;
use App\Models\DailyReview;
use App\Models\User;

/**
 * Record a teacher's decision on one piece of daily practice content, with their corrections.
 * The flashcard deck it came from is left as it is.
 */
class ReviewDailyContent
{
    /**
     * @param  array{kind: DailyContentKind, subject: string, fingerprint: string, content: array<string, mixed>}  $item  from ListDailyContent
     * @param  array<string, mixed>  $corrections
     */
    public function handle(User $teacher, ?CurriculumUnit $unit, array $item, DailyReviewStatus $status, array $corrections = []): DailyReview
    {
        return DailyReview::updateOrCreate([
            'curriculum_unit_id' => $item['kind'] === DailyContentKind::Sound ? null : $unit->id,
            'kind' => $item['kind'],
            'subject' => $item['subject'],
        ], [
            'fingerprint' => $item['fingerprint'],
            'status' => $status,
            'content' => [...$item['content'], ...$corrections],
            'reviewed_by' => $teacher->id,
        ]);
    }
}
