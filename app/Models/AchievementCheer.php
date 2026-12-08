<?php

namespace App\Models;

use App\Enums\CheerMessage;
use App\Enums\CheerReaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A classmate's reaction (an emoji) or cheer (a preset sentence) on a badge. `kind` is 'reaction'
 * or 'cheer'; `value` is a CheerReaction or CheerMessage value. Never free text.
 */
class AchievementCheer extends Model
{
    public const UPDATED_AT = null;

    public const REACTION = 'reaction';

    public const CHEER = 'cheer';

    protected $fillable = ['user_achievement_id', 'user_id', 'kind', 'value'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function achievement(): BelongsTo
    {
        return $this->belongsTo(UserAchievement::class, 'user_achievement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reaction(): ?CheerReaction
    {
        return $this->kind === self::REACTION ? CheerReaction::tryFrom($this->value) : null;
    }

    public function message(): ?CheerMessage
    {
        return $this->kind === self::CHEER ? CheerMessage::tryFrom($this->value) : null;
    }
}
