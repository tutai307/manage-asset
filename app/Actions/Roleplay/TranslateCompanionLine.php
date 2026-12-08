<?php

namespace App\Actions\Roleplay;

use App\Exceptions\AiUnavailableException;
use App\Services\Ai\OpenRouterClient;

class TranslateCompanionLine
{
    public function __construct(private readonly OpenRouterClient $ai) {}

    /**
     * The Vietnamese meaning of one English line, for the subtitle. Only the line itself is sent.
     * A missing subtitle never blocks the conversation, so a provider failure gives null.
     */
    public function handle(string $english): ?string
    {
        try {
            $answer = $this->ai->chat([
                ['role' => 'system', 'content' => 'Translate the English line into natural, simple Vietnamese for a 12-year-old student. Answer with the Vietnamese translation only, no quotes and no notes.'],
                ['role' => 'user', 'content' => $english],
            ], maxTokens: 200, temperature: 0.2);
        } catch (AiUnavailableException) {
            return null;
        }

        return filled(trim($answer)) ? mb_substr(trim($answer), 0, 500) : null;
    }
}
