<?php

namespace Tests\Feature\Roleplay;

use App\Actions\Roleplay\StartRoleplay;
use App\Enums\MessageRole;
use App\Enums\StudentLevel;
use App\Livewire\Roleplay\ConversationPage;
use App\Models\Conversation;
use App\Models\RoleplayScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The companion speaks English only; students who get Vietnamese help read its meaning as a
 * separate subtitle.
 */
class EnglishOnlyCompanionTest extends TestCase
{
    use RefreshDatabase;

    private function studentAt(StudentLevel $level): User
    {
        return User::factory()->student()->create(['level' => $level, 'name' => 'Nguyễn Thị Lan']);
    }

    private function conversationFor(User $student): Conversation
    {
        $scenario = RoleplayScenario::factory()->create(['opening_line' => 'Hi! What games do you like?']);
        $conversation = Conversation::factory()->for($student)->for($scenario, 'scenario')->create();
        $conversation->messages()->create(['role' => MessageRole::Assistant, 'content' => 'Hi! What games do you like?']);

        return $conversation;
    }

    private static function aiSays(string $content): array
    {
        return ['choices' => [['message' => ['content' => $content]]]];
    }

    public function test_a_basic_student_gets_the_reply_with_a_separate_vietnamese_subtitle(): void
    {
        $student = $this->studentAt(StudentLevel::Basic);
        $conversation = $this->conversationFor($student);
        Http::fake(['openrouter.ai/*' => Http::response(self::aiSays(
            '{"english": "I like chess. Do you like it?", "vietnamese": "Mình thích cờ vua. Bạn có thích không?"}'
        ))]);

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $conversation])
            ->set('message', 'I like football.')
            ->call('send')
            ->assertDispatched('companion-replied', text: 'I like chess. Do you like it?', translation: 'Mình thích cờ vua. Bạn có thích không?', finished: false)
            ->assertSee('Mình thích cờ vua. Bạn có thích không?');

        $reply = $conversation->messages()->reorder()->latest('id')->first();
        $this->assertSame('I like chess. Do you like it?', $reply->content);
        $this->assertSame('Mình thích cờ vua. Bạn có thích không?', $reply->translation_vi);

        Http::assertSent(fn (Request $request) => str_contains($request->data()['messages'][0]['content'], '"vietnamese"')
            && ! str_contains($request->body(), 'Nguy')
            && ! str_contains($request->body(), $student->username));
    }

    public function test_a_good_student_gets_english_only_and_no_subtitle_is_asked_for(): void
    {
        $student = $this->studentAt(StudentLevel::Good);
        $conversation = $this->conversationFor($student);
        Http::fake(['openrouter.ai/*' => Http::response(self::aiSays('I like chess. Why do you like football?'))]);

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $conversation])
            ->set('message', 'I like football.')
            ->call('send')
            ->assertDispatched('companion-replied', text: 'I like chess. Why do you like football?', translation: null, finished: false);

        $this->assertNull($conversation->messages()->reorder()->latest('id')->first()->translation_vi);
        Http::assertSent(fn (Request $request) => ! str_contains($request->data()['messages'][0]['content'], '"vietnamese"'));
    }

    public function test_a_reply_that_mixes_in_vietnamese_words_is_asked_for_again(): void
    {
        $student = $this->studentAt(StudentLevel::Good);
        $conversation = $this->conversationFor($student);
        Http::fakeSequence('openrouter.ai/*')
            ->push(self::aiSays('I used to play cờ vua and đá cầu after school.'))
            ->push(self::aiSays('I used to play chess and shuttlecock kicking after school.'));

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $conversation])
            ->set('message', 'What did you play as a kid?')
            ->call('send')
            ->assertSet('error', null);

        $this->assertSame(
            'I used to play chess and shuttlecock kicking after school.',
            $conversation->messages()->reorder()->latest('id')->first()->content,
        );
        Http::assertSentCount(2);
    }

    public function test_a_reply_that_keeps_mixing_languages_is_never_shown(): void
    {
        $student = $this->studentAt(StudentLevel::Good);
        $conversation = $this->conversationFor($student);
        Http::fake(['openrouter.ai/*' => Http::response(self::aiSays('Let us play đá cầu!'))]);

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $conversation])
            ->set('message', 'What can we play?')
            ->call('send')
            ->assertSet('message', 'What can we play?')
            ->assertSee('Trợ lý đang bận, em thử lại sau nhé')
            ->assertDontSee('đá cầu');

        $this->assertSame(1, $conversation->messages()->count());
        Http::assertSentCount(2);
    }

    public function test_the_subtitle_is_hidden_once_the_student_moves_to_a_higher_level(): void
    {
        $student = $this->studentAt(StudentLevel::Excellent);
        $conversation = $this->conversationFor($student);
        $conversation->messages()->create(['role' => MessageRole::Assistant, 'content' => 'Nice to meet you!', 'translation_vi' => 'Rất vui được gặp bạn!']);

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $conversation])
            ->assertSee('Nice to meet you!')
            ->assertDontSee('Rất vui được gặp bạn!');
    }

    public function test_starting_a_role_play_translates_the_opening_line_for_a_basic_student_only(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(self::aiSays('Chào bạn! Bạn thích trò chơi nào?'))]);
        $scenario = RoleplayScenario::factory()->create(['opening_line' => 'Hi! What games do you like?']);

        $conversation = app(StartRoleplay::class)->handle($this->studentAt(StudentLevel::Basic), $scenario);

        $opening = $conversation->messages()->first();
        $this->assertSame('Hi! What games do you like?', $opening->content);
        $this->assertSame('Chào bạn! Bạn thích trò chơi nào?', $opening->translation_vi);
        Http::assertSent(fn (Request $request) => end($request->data()['messages'])['content'] === 'Hi! What games do you like?'
            && ! str_contains($request->body(), 'Nguy'));

        app(StartRoleplay::class)->handle($this->studentAt(StudentLevel::Good), $scenario);
        Http::assertSentCount(1);
    }

    public function test_a_failed_translation_still_starts_the_role_play(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['error' => 'overloaded'], 503)]);
        $scenario = RoleplayScenario::factory()->create(['opening_line' => 'Hi! What games do you like?']);

        $conversation = app(StartRoleplay::class)->handle($this->studentAt(StudentLevel::Basic), $scenario);

        $this->assertNull($conversation->messages()->first()->translation_vi);
    }
}
