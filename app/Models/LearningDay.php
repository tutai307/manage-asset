<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A day on which a student practised. Append-only: never updated or deleted.
 */
class LearningDay extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'day'];

    protected function casts(): array
    {
        return [
            'day' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
