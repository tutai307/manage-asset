<?php

namespace App\Models;

use App\Enums\DailyItemKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's first answer to a question of a daily practice round.
 *
 * Append-only: never updated or deleted.
 */
class DailyAnswer extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['daily_session_id', 'user_id', 'question_key', 'kind', 'focus', 'is_correct'];

    protected function casts(): array
    {
        return [
            'kind' => DailyItemKind::class,
            'is_correct' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DailySession::class, 'daily_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
