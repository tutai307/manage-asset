<?php

namespace App\Models;

use App\Enums\Achievement;
use App\Enums\AwardReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A badge a student earned, or one a teacher gave. Never deleted: only its feed visibility, the
 * student's pin and the moment the student saw the pop-up change.
 */
class UserAchievement extends Model
{
    public $timestamps = false;

    /** Badges a student can pin to the top of their profile. */
    public const MAX_PINNED = 3;

    protected $fillable = [
        'user_id',
        'achievement',
        'reason',
        'awarded_by',
        'in_feed',
        'hidden_by_student',
        'hidden_by_teacher',
        'seen_at',
        'pinned_at',
        'earned_at',
    ];

    protected function casts(): array
    {
        return [
            'achievement' => Achievement::class,
            'in_feed' => 'boolean',
            'hidden_by_student' => 'boolean',
            'hidden_by_teacher' => 'boolean',
            'seen_at' => 'datetime',
            'pinned_at' => 'datetime',
            'earned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function awarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }

    public function cheers(): HasMany
    {
        return $this->hasMany(AchievementCheer::class);
    }

    public function awardReason(): ?AwardReason
    {
        return AwardReason::tryFrom($this->reason);
    }

    /**
     * The badge's name; a teacher badge adds its reason.
     */
    public function title(): string
    {
        $reason = $this->awardReason();

        return $reason ? $this->achievement->name().' · '.$reason->label() : $this->achievement->name();
    }

    public function emoji(): string
    {
        return $this->awardReason()?->emoji() ?? $this->achievement->emoji();
    }

    /**
     * Posts classmates may see in the class feed.
     */
    public function scopeInFeed(Builder $query): void
    {
        $query->where('in_feed', true)->where('hidden_by_student', false)->where('hidden_by_teacher', false);
    }
}
