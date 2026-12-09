<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One answer inside a survey response. Append-only, like its response.
 */
class SurveyAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'survey_response_id',
        'survey_question_id',
        'value',
        'other',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public function response(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class, 'survey_response_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }
}
