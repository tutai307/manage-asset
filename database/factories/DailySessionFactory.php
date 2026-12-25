<?php

namespace Database\Factories;

use App\Models\CurriculumUnit;
use App\Models\DailySession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailySession>
 */
class DailySessionFactory extends Factory
{
    /**
     * A round with one question of each format, in this order: choice, listen, order, record.
     */
    public function definition(): array
    {
        $base = ['hint' => null, 'audio' => null, 'explanation_vi' => null, 'source' => null];
        $questions = [
            ['key' => 'grammar:1', 'kind' => 'grammar', 'format' => 'choice', 'focus' => 'Present simple', 'ask' => 'grammar', 'prompt' => 'She ___ to school.', 'options' => ['go', 'goes'], 'answer' => 'goes', 'explanation_vi' => 'Chủ ngữ she cần động từ thêm -es.'] + $base,
            ['key' => 'pair:short_long_i:sheep', 'kind' => 'pronunciation', 'format' => 'listen', 'focus' => 'short_long_i', 'ask' => 'pair', 'prompt' => '', 'audio' => 'sheep', 'options' => ['ship', 'sheep'], 'answer' => 'sheep'] + $base,
            ['key' => 'order:1', 'kind' => 'grammar', 'format' => 'order', 'focus' => 'word_order', 'ask' => 'order', 'prompt' => 'Tôi đi học bằng xe đạp.', 'options' => ['bike', 'school', 'go', 'I', 'by', 'to'], 'answer' => 'I go to school by bike.'] + $base,
            ['key' => 'record', 'kind' => 'pronunciation', 'format' => 'record', 'focus' => 'read_aloud', 'ask' => 'record', 'prompt' => 'My school is big.', 'audio' => 'My school is big.', 'options' => [], 'answer' => ''] + $base,
        ];

        return [
            'user_id' => User::factory()->student(),
            'curriculum_unit_id' => CurriculumUnit::factory(),
            'questions' => $questions,
            'queue' => array_keys($questions),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['queue' => [], 'completed_at' => now()]);
    }
}
