<?php

namespace App\Actions\Roleplay;

use App\Enums\MessageRole;
use App\Models\Conversation;
use App\Models\RoleplayScenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartRoleplay
{
    public function __construct(private readonly TranslateCompanionLine $translate) {}

    /**
     * Open a conversation with the scenario's scripted opening line, so the student hears the
     * companion's first line without waiting for a reply. A student whose level gets Vietnamese
     * help also gets the line's meaning as a subtitle.
     */
    public function handle(User $student, RoleplayScenario $scenario): Conversation
    {
        $translation = $student->learningLevel()->showsVietnameseHints()
            ? $this->translate->handle($scenario->opening_line)
            : null;

        return DB::transaction(function () use ($student, $scenario, $translation) {
            $conversation = Conversation::create([
                'user_id' => $student->id,
                'roleplay_scenario_id' => $scenario->id,
                'companion' => $student->companion,
            ]);

            $conversation->messages()->create([
                'role' => MessageRole::Assistant,
                'content' => $scenario->opening_line,
                'translation_vi' => $translation,
            ]);

            return $conversation;
        });
    }
}
