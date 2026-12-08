<?php

namespace App\Actions\Roleplay;

use App\Enums\MessageRole;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\RoleplayTurnLimitReachedException;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\Ai\OpenRouterClient;
use App\Services\Ai\VietnameseLetters;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        $withSubtitle = $conversation->user->learningLevel()->showsVietnameseHints();

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($conversation, $withSubtitle)]];

        foreach ($history as $message) {
            $messages[] = ['role' => $message->role->apiRole(), 'content' => $message->content];
        }

        $messages[] = ['role' => MessageRole::Student->apiRole(), 'content' => $text];

        $reply = $this->reply($messages, $withSubtitle);

        return DB::transaction(function () use ($conversation, $text, $reply) {
            $conversation->messages()->create(['role' => MessageRole::Student, 'content' => $text]);
            $conversation->touch();

            return $conversation->messages()->create([
                'role' => MessageRole::Assistant,
                'content' => $reply['english'],
                'translation_vi' => $reply['vietnamese'],
            ]);
        });
    }

    /**
     * The companion speaks English only. A reply that slips Vietnamese words in is asked for once
     * more; if it still mixes the two languages, it is never shown.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{english: string, vietnamese: ?string}
     *
     * @throws AiUnavailableException
     */
    private function reply(array $messages, bool $withSubtitle): array
    {
        for ($attempt = 1; ; $attempt++) {
            // Vietnamese costs many tokens, so the subtitle needs a bigger budget.
            $answer = $this->ai->chat($messages, maxTokens: $withSubtitle ? 400 : 150);
            $reply = $withSubtitle ? $this->decode($answer) : ['english' => trim($answer), 'vietnamese' => null];

            if (! VietnameseLetters::appearIn($reply['english'])) {
                return $reply;
            }

            if ($attempt === 2) {
                Log::warning('Companion reply kept mixing in Vietnamese', ['answer' => mb_substr($answer, 0, 300)]);

                throw new AiUnavailableException('The companion reply was not English only.');
            }

            $messages[] = ['role' => 'assistant', 'content' => $answer];
            $messages[] = ['role' => 'system', 'content' => 'Your last reply contained Vietnamese words. Write it again with English words only: name Vietnamese games, food and places in English, with no Vietnamese accents.'];
        }
    }

    /**
     * @return array{english: string, vietnamese: ?string}
     *
     * @throws AiUnavailableException
     */
    private function decode(string $answer): array
    {
        $json = trim(preg_replace('/^```(?:json)?|```$/m', '', $answer));
        $payload = json_decode($json, true);

        if (is_array($payload) && filled($payload['english'] ?? null)) {
            return [
                'english' => trim((string) $payload['english']),
                'vietnamese' => filled($payload['vietnamese'] ?? null) ? trim((string) $payload['vietnamese']) : null,
            ];
        }

        // The model answered in plain English instead of JSON: keep the reply, without a subtitle.
        if (! str_contains($answer, '{')) {
            return ['english' => trim($answer), 'vietnamese' => null];
        }

        Log::warning('Companion reply could not be parsed', ['answer' => mb_substr($answer, 0, 300)]);

        throw new AiUnavailableException('The companion reply could not be parsed.');
    }

    /**
     * Only the scenario, the topic and the student's chosen level are sent to the provider — never
     * the student's name or account.
     */
    private function systemPrompt(Conversation $conversation, bool $withSubtitle): string
    {
        $scenario = $conversation->scenario;
        $patterns = $scenario->topic->sentencePatterns->pluck('english')->implode("\n- ");

        // AM-024: the cartoon character colours the tone; the scenario role still decides what is said.
        $character = $conversation->companion
            ? "\nYou are {$conversation->companion->personality()} Keep this personality in every reply, while playing the role below.\n"
            : '';

        // AM-041: the level the student chose sets length, difficulty and how mistakes are handled.
        $level = $conversation->user->learningLevel()->conversationGuidance();

        // AM-059: weaker students read the Vietnamese meaning as a subtitle, kept apart from the English.
        $format = $withSubtitle
            ? 'Answer with JSON only, no markdown fence: {"english": "<your reply, which is read aloud>", "vietnamese": "<its natural Vietnamese meaning, shown as a subtitle>"}'
            : 'Answer with your reply only.';

        return <<<PROMPT
        You are a friendly English conversation partner for Vietnamese lower-secondary students (age 11-15, CEFR A1-A2).
        {$character}
        Role-play situation: {$scenario->title_en}.
        You play: {$scenario->ai_role}. The student plays: {$scenario->student_role}.

        Rules:
        - Stay in your role for the whole conversation.
        - Your personality changes how you speak, never the level: keep to the level below and to the situation.
        - Your reply is read aloud: plain sentences only, no emojis, no markdown.
        - Speak English only. Never put a Vietnamese word in your English, even for Vietnamese things: say them in English ("chess", "shuttlecock kicking", "rice noodle soup", "Lunar New Year") and write names without Vietnamese accents ("Hanoi", "Tet", "Ha Long Bay").
        - If the student writes in Vietnamese, answer in English and gently invite them to try in English.
        - Usually end with a question to keep the conversation going.
        {$level}
        - Use vocabulary a 12-year-old learner knows. Prefer these useful sentences when natural:
        - {$patterns}
        - The setting is Vietnam: use dong for prices (e.g. "150,000 dong"), and places and food a Vietnamese student knows, named in English.
        - If the student writes something off-topic, rude or unsafe, do not engage with it. Politely bring the conversation back to the situation.
        - Never ask for or mention personal information such as full name, address, phone number or school.

        {$format}
        PROMPT;
    }
}
