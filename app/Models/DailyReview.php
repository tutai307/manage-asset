<?php

namespace App\Models;

use App\Enums\DailyContentKind;
use App\Enums\DailyReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A teacher's decision on one piece of daily practice content. `content` is what they approved,
 * with their corrections; `fingerprint` is that of the original, so a redrafted original is
 * reviewed again.
 *
 * @property array<string, mixed> $content
 */
class DailyReview extends Model
{
    protected $fillable = ['curriculum_unit_id', 'kind', 'subject', 'fingerprint', 'status', 'content', 'reviewed_by'];

    protected function casts(): array
    {
        return [
            'kind' => DailyContentKind::class,
            'status' => DailyReviewStatus::class,
            'content' => 'array',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
