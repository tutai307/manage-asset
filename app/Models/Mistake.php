<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * One question in a student's mistake notebook.
 */
class Mistake extends Model
{
    use HasFactory;

    /** Days to wait before each try, the first at once. Right at every one, a question leaves the notebook. */
    public const WAITS = [0, 3, 7];

    protected $fillable = [
        'user_id', 'exercise_question_id', 'last_given', 'step', 'due_on', 'reviewed_at', 'unclear_at', 'mastered_at',
    ];

    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'due_on' => 'date:Y-m-d',
            'reviewed_at' => 'datetime',
            'unclear_at' => 'datetime',
            'mastered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExerciseQuestion::class, 'exercise_question_id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('mastered_at');
    }

    public function scopeDue(Builder $query): void
    {
        $query->open()->where('due_on', '<', self::today(1));
    }

    /**
     * Today at school, some days on: a question put off for some days is due at midnight there.
     */
    public static function today(int $plusDays = 0): string
    {
        return Date::now(config('app.display_timezone'))->addDays($plusDays)->toDateString();
    }

    /**
     * The question's options in another order at every try, so the place of the right one is not
     * what the student remembers. Options that speak of each other keep their order.
     *
     * @return list<string>
     */
    public function shuffledOptions(): array
    {
        $options = $this->question->options ?? [];

        if (count($options) < 3 || preg_match('/\babove\b|\bboth\b|\b[A-D] (and|or|và) [A-D]\b|cả hai|tất cả|ở trên/iu', implode("\n", $options))) {
            return $options;
        }

        return collect($options)
            ->sortBy(fn (string $option) => md5($option.$this->id.$this->reviewed_at))
            ->values()
            ->all();
    }
}
