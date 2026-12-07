<?php

namespace App\Models;

use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Services\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classroom extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'grade', 'school_year', 'current_unit_id', 'cheers_enabled', 'archived_at'];

    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'cheers_enabled' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Archived classes (a past school year) are left out of every query: lists, statistics, a
     * student's classes. Pages that show history ask for them with withArchived().
     */
    protected static function booted(): void
    {
        static::addGlobalScope('current', fn (Builder $query) => $query->whereNull('classrooms.archived_at'));

        static::creating(function (Classroom $classroom) {
            $classroom->school_year ??= SchoolYear::current();
        });
    }

    public function scopeWithArchived(Builder $query): void
    {
        $query->withoutGlobalScope('current');
    }

    public function scopeOnlyArchived(Builder $query): void
    {
        $query->withoutGlobalScope('current')->whereNotNull('classrooms.archived_at');
    }

    /**
     * Class pages open archived classes too, read-only.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return static::query()->withArchived()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * "6A · 2026–2027".
     */
    public function nameWithYear(): string
    {
        return $this->school_year ? $this->name.' · '.SchoolYear::label($this->school_year) : $this->name;
    }

    /**
     * AM-043: the staff who work in this class, each with their duty in the pivot.
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'classroom_staff')
            ->withPivot('duty')
            ->withTimestamps();
    }

    public function englishTeachers(): BelongsToMany
    {
        return $this->staff()->wherePivot('duty', ClassDuty::EnglishTeacher->value);
    }

    public function homeroomTeachers(): BelongsToMany
    {
        return $this->staff()->wherePivot('duty', ClassDuty::Homeroom->value);
    }

    /**
     * The duties this user holds in this class.
     *
     * @return list<ClassDuty>
     */
    public function dutiesOf(User $user): array
    {
        return $this->staff()
            ->where('users.id', $user->id)
            ->pluck('classroom_staff.duty')
            ->map(fn (string $duty) => ClassDuty::from($duty))
            ->all();
    }

    public function hasDuty(User $user, ClassDuty $duty): bool
    {
        return in_array($duty, $this->dutiesOf($user), true);
    }

    /**
     * The Global Success unit the class is studying at school, as the teacher set it.
     */
    public function currentUnit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'current_unit_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->where('users.role', UserRole::Student->value)
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * Classes a user may look at: all for a school leader, any class they hold a duty in otherwise.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->role->seesEverything()) {
            $query->whereHas('staff', fn (Builder $staff) => $staff->where('users.id', $user->id));
        }
    }

    /**
     * Classes a user teaches English to: all for a school leader.
     */
    public function scopeTaughtBy(Builder $query, User $user): void
    {
        if (! $user->role->seesEverything()) {
            $query->whereHas('englishTeachers', fn (Builder $staff) => $staff->where('users.id', $user->id));
        }
    }
}
