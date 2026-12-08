<?php

namespace App\Models;

use App\Enums\ClassDuty;
use App\Enums\Companion;
use App\Enums\StudentLevel;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'locale',
        'companion',
        'level',
        'cheers_seen_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'companion' => Companion::class,
            'level' => StudentLevel::class,
            'cheers_seen_at' => 'datetime',
        ];
    }

    /**
     * The voice that reads everything aloud for this user: their companion's, or a default one for
     * staff and for students who have not chosen yet.
     */
    public function speakingCompanion(): Companion
    {
        return $this->companion ?? Companion::default();
    }

    /**
     * Students who have not chosen yet get the level the app was built for before levels existed.
     */
    public function learningLevel(): StudentLevel
    {
        return $this->level ?? StudentLevel::Average;
    }

    /**
     * A student starts the journey by choosing a companion and a level.
     */
    public function mustChooseCompanion(): bool
    {
        return ! $this->role->canTeach() && ($this->companion === null || $this->level === null);
    }

    /**
     * Classes this user works in as staff, with their duty in the pivot (AM-043).
     */
    public function staffedClassrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'classroom_staff')
            ->withPivot('duty')
            ->withTimestamps();
    }

    /**
     * School leaders and anyone who teaches English to at least one class author lesson content;
     * a homeroom teacher who does not teach English does not (AM-043).
     */
    public function teachesEnglish(): bool
    {
        if ($this->role->seesEverything()) {
            return true;
        }

        // Asked by every authoring check on a page: one query per user per request.
        return once(fn () => $this->role->canTeach()
            && $this->staffedClassrooms()->wherePivot('duty', ClassDuty::EnglishTeacher->value)->exists());
    }

    /**
     * Classes this user is enrolled in as a student.
     */
    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class)->withTimestamps();
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    /**
     * Students who share at least one class with this user, this user excluded: classmates are
     * friends automatically (discovery Session 29).
     */
    public function isClassmateOf(User $other): bool
    {
        return $this->id !== $other->id
            && $this->classrooms()->whereIn('classrooms.id', $other->classrooms()->select('classrooms.id'))->exists();
    }

    /**
     * The grade a student studies in, taken from the class they were enrolled in.
     * Null for teachers and for students whose class has no grade set.
     */
    public function currentGrade(): ?int
    {
        return $this->classrooms()
            ->whereNotNull('classrooms.grade')
            ->orderByDesc('classrooms.grade')
            ->value('classrooms.grade');
    }
}
