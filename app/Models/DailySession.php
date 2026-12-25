<?php

namespace App\Models;

use App\Enums\DailyItemFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One round of daily practice: about ten mixed questions in one unit.
 *
 * `queue` lists the questions still to answer, by their place in `questions`; a question answered
 * wrong goes to the back of it, so the round ends when everything has been answered right once.
 *
 * @property list<array{key: string, kind: string, format: string, focus: string, ask: string, prompt: string, hint: ?string, audio: ?string, options: list<string>, answer: string, explanation_vi: ?string, source?: ?string}> $questions
 * @property list<int> $queue
 */
class DailySession extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'curriculum_unit_id', 'questions', 'queue', 'completed_at'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'queue' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(DailyAnswer::class);
    }

    public function scopeCompleted(Builder $query): void
    {
        $query->whereNotNull('completed_at');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function currentIndex(): ?int
    {
        return $this->queue[0] ?? null;
    }

    public function format(int $index): DailyItemFormat
    {
        return DailyItemFormat::from($this->questions[$index]['format']);
    }
}
