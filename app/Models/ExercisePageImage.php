<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One page of the original test, as a picture. Students see only the pages a teacher chose.
 */
class ExercisePageImage extends Model
{
    use HasFactory;

    protected $fillable = ['skill_exercise_id', 'number', 'image', 'show_to_students'];

    protected $hidden = ['image'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'show_to_students' => 'boolean',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(SkillExercise::class, 'skill_exercise_id');
    }

    /**
     * Without the picture itself, which is large: for lists.
     */
    public function scopeListed(Builder $query): void
    {
        $query->select(['id', 'skill_exercise_id', 'number', 'show_to_students'])->orderBy('number')->orderBy('id');
    }
}
