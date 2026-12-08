<?php

namespace App\Actions\Roleplay;

use App\Enums\MessageRole;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\RoleplayTurnLimitReachedException;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\Ai\OpenRouterClient;
use Illuminate\Support\Facades\DB;

class SendRoleplayMessage
{
    public function __construct(private readonly OpenRouterClient $ai) {}

    /**
     * Send the student's message to the AI and store both sides of the exchange.
     *
     * The AI is called before anything is written: if it fails, nothing is stored and the student
     * can retry the same message.
     *
     * @throws AiUnavailableException
     * @throws RoleplayTurnLimitReachedException
     */
    public function handle(Conversation $conversation, string $text): ConversationMessage
    {
        if ($conversation->hasReachedTurnLimit()) {
            throw new RoleplayTurnLimitReachedException;
        }

        $conversation->loadMissing(['scenario.topic.sentencePatterns', 'user']);
        $history = $conversation->messages()->get();

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($conversation)]];

        foreach ($history as $message) {
            $messages[] = ['role' => $message->role->apiRole(), 'content' => $message->content];
        }

        $messages[] = ['role' => MessageRole::Student->apiRole(), 'content' => $text];

        $reply = $this->ai->chat($messages, maxTokens: 150);

        return DB::transaction(function () use ($conversation, $text, $reply) {
            $conversation->messages()->create(['role' => MessageRole::Student, 'content' => $text]);
            $conversation->touch();

            return $conversation->messages()->create(['role' => MessageRole::Assistant, 'content' => $reply]);
        });
    }

    /**
     * Only the scenario, the topic and the student's chosen level are sent to the provider — never
     * the student's name or account.
     */
    private function systemPrompt(Conversation $conversation): string
    {
        $scenario = $conversation->scenario;
        $patterns = $scenario->topic->sentencePatterns->pluck('english')->implode("\n- ");

        // AM-024: the cartoon character colours the tone; the scenario role still decides what is said.
        $character = $conversation->companion
            ? "\nYou are {$conversation->companion->personality()} Keep this personality in every reply, while playing the role below.\n"
            : '';

        // AM-041: the level the student chose sets length, difficulty and how mistakes are handled.
        $level = $conversation->user->learningLevel()->conversationGuidance();

        return <<<PROMPT
        You are a friendly English conversation partner for Vietnamese lower-secondary students (age 11-15, CEFR A1-A2).
        {$character}
        Role-play situation: {$scenario->title_en}.
        You play: {$scenario->ai_role}. The student plays: {$scenario->student_role}.

        Rules:
        - Stay in your role for the whole conversation.
        - Your personality changes how you speak, never the level: keep to the level below and to the situation.
        - Your reply is read aloud: plain sentences only, no emojis, no markdown.
        - Reply in English only, then usually ask a question to keep the conversation going.
        {$level}
        - Use vocabulary a 12-year-old learner knows. Prefer these useful sentences when natural:
        - {$patterns}
        - The setting is Vietnam: use dong for prices (e.g. "150,000 dong"), and places and food a Vietnamese student knows.
        - If the student writes something off-topic, rude or unsafe, do not engage with it. Politely bring the conversation back to the situation.
        - Never ask for or mention personal information such as full name, address, phone number or school.
        PROMPT;
    }
}
