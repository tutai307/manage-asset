<?php

namespace App\Models;

use App\Enums\SurveyAudience;
use App\Enums\SurveyStatus;
use Database\Factories\SurveyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A questionnaire the administrator writes for every student or every teacher (AM-064).
 */
class Survey extends Model
{
    /** @use HasFactory<SurveyFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'audience',
        'status',
        'created_by',
        'opened_at',
    ];

    protected function casts(): array
    {
        return [
            'audience' => SurveyAudience::class,
            'status' => SurveyStatus::class,
            'opened_at' => 'datetime',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('position');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return $this->status === SurveyStatus::Open;
    }

    /**
     * Questions can change only while nobody has been asked yet.
     */
    public function isEditable(): bool
    {
        return $this->status === SurveyStatus::Draft;
    }

    public function isFor(User $user): bool
    {
        return SurveyAudience::for($user->role) === $this->audience;
    }

    public function answeredBy(User $user): bool
    {
        return $this->responses()->where('user_id', $user->id)->exists();
    }

    /**
     * Open surveys for this person's role that they have not answered yet, oldest first.
     */
    public function scopeAwaiting(Builder $query, User $user): void
    {
        $query->where('status', SurveyStatus::Open->value)
            ->where('audience', SurveyAudience::for($user->role)?->value ?? '')
            ->whereDoesntHave('responses', fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('opened_at')
            ->orderBy('id');
    }
}
