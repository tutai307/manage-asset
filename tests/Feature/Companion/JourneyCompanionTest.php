<?php

namespace Tests\Feature\Companion;

use App\Actions\Roleplay\ReviewRoleplay;
use App\Enums\Companion;
use App\Enums\MessageRole;
use App\Enums\StudentLevel;
use App\Enums\SupportLevel;
use App\Livewire\Companion\ChooseCompanionPage;
use App\Livewire\Roleplay\ConversationPage;
use App\Livewire\Topics\Show as TopicPage;
use App\Models\Conversation;
use App\Models\RoleplayScenario;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class JourneyCompanionTest extends TestCase
{
    use RefreshDatabase;

    private function conversationFor(User $student): Conversation
    {
        $scenario = RoleplayScenario::factory()->create(['ai_role' => 'shop assistant']);
        $conversation = Conversation::factory()->for($student)->for($scenario, 'scenario')->create(['companion' => Companion::Miu]);
        $conversation->messages()->create(['role' => MessageRole::Assistant, 'content' => 'Hello! Can I help you?']);

        return $conversation;
    }

    private function fakeAi(string $content): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => $content]]]])]);
    }

    public function test_a_new_student_chooses_a_companion_and_a_level_before_anything_else(): void
    {
        $student = User::factory()->student()->withoutCompanion()->create();

        $this->actingAs($student)->get(route('home'))->assertRedirect(route('companion.edit'));
        $this->actingAs($student)->get(route('topics.index'))->assertRedirect(route('companion.edit'));

        $this->actingAs($student)->get(route('companion.edit'))
            ->assertOk()
            ->assertSee(__('companions.journey_welcome'))
            ->assertSee(Companion::Oli->name())
            ->assertSee(StudentLevel::Basic->label())
            ->assertSee(StudentLevel::Excellent->label());

        Livewire::actingAs($student)
            ->test(ChooseCompanionPage::class)
            ->set('companion', 'dino')
            ->set('level', 'good')
            ->call('save')
            ->assertRedirect(route('home'));

        $student->refresh();
        $this->assertSame(Companion::Dino, $student->companion);
        $this->assertSame(StudentLevel::Good, $student->level);

        $this->actingAs($student)->get(route('home'))->assertOk();
    }

    public function test_a_student_can_switch_companion_and_level_later(): void
    {
        $student = User::factory()->student()->create(['companion' => Companion::Miu, 'level' => StudentLevel::Basic]);

        Livewire::actingAs($student)
            ->test(ChooseCompanionPage::class)
            ->assertSet('companion', 'miu')
            ->assertSet('level', 'basic')
            ->set('companion', 'robo')
            ->set('level', 'excellent')
            ->call('save')
            ->assertRedirect(route('companion.edit'));

        $this->assertSame(Companion::Robo, $student->fresh()->companion);
        $this->assertSame(StudentLevel::Excellent, $student->fresh()->level);
    }

    public function test_both_choices_are_required_and_must_be_known(): void
    {
        $student = User::factory()->student()->withoutCompanion()->create();

        Livewire::actingAs($student)
            ->test(ChooseCompanionPage::class)
            ->set('companion', 'pikachu')
            ->call('save')
            ->assertHasErrors(['companion', 'level']);

        $this->assertNull($student->fresh()->companion);
    }

    public function test_staff_are_never_asked_and_cannot_choose(): void
    {
        $teacher = User::factory()->teacher()->withoutCompanion()->create();

        $this->actingAs($teacher)->get(route('home'))->assertOk();
        $this->actingAs($teacher)->get(route('companion.edit'))->assertForbidden();
    }

    public function test_every_page_reads_aloud_in_the_students_companion_voice_at_their_speed(): void
    {
        $student = User::factory()->student()->create(['companion' => Companion::Oli, 'level' => StudentLevel::Basic]);
        $teacher = User::factory()->teacher()->withoutCompanion()->create();

        $this->actingAs($student)->get(route('home'))
            ->assertSee('data-speech-url="'.e(Companion::Oli->speechUrl()).'"', false)
            ->assertSee('data-speech-rate="0.8"', false)
            ->assertSee(__('companions.journey_menu'));

        $this->actingAs($teacher)->get(route('home'))
            ->assertSee('data-speech-url="'.e(Companion::default()->speechUrl()).'"', false)
            ->assertDontSee(__('companions.journey_menu'));
    }

    public function test_the_role_play_follows_the_students_level_without_their_name(): void
    {
        $basic = User::factory()->student()->create(['name' => 'Nguyễn Văn An', 'level' => StudentLevel::Basic]);
        $this->fakeAi('Hi! Do you want a T-shirt?');

        Livewire::actingAs($basic)
            ->test(ConversationPage::class, ['conversation' => $this->conversationFor($basic)])
            ->set('message', 'I want buy shirt.')
            ->call('send');

        Http::assertSent(function (Request $request) {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return str_contains($body, 'ONE very short sentence')
                && str_contains($body, 'Never correct mistakes')
                && ! str_contains($body, 'Nguyễn Văn An');
        });

        $excellent = User::factory()->student()->create(['level' => StudentLevel::Excellent]);
        $this->fakeAi('Sure. Which colour would you like, and why?');

        Livewire::actingAs($excellent)
            ->test(ConversationPage::class, ['conversation' => $this->conversationFor($excellent)])
            ->set('message', 'I want buy shirt.')
            ->call('send');

        Http::assertSent(fn (Request $request) => str_contains(json_encode($request->data()), 'Small tip: we say'));
    }

    public function test_the_review_marks_more_strictly_at_a_higher_level(): void
    {
        $student = User::factory()->student()->create(['level' => StudentLevel::Excellent]);
        $conversation = $this->conversationFor($student);
        $conversation->messages()->create(['role' => MessageRole::Student, 'content' => 'I want buy shirt.']);
        $conversation->messages()->create(['role' => MessageRole::Student, 'content' => 'Blue, please.']);

        $this->fakeAi(json_encode([
            'sentences' => [
                ['original' => 'I want buy shirt.', 'is_good' => false, 'better_en' => 'I want to buy a shirt.', 'note_vi' => 'Thêm "to" và "a".', 'note_en' => 'Add "to" and "a".'],
                ['original' => 'Blue, please.', 'is_good' => true, 'better_en' => null, 'note_vi' => null, 'note_en' => null],
            ],
            'summary_vi' => 'Tốt lắm.',
            'summary_en' => 'Well done.',
        ]));

        app(ReviewRoleplay::class)->handle($conversation);

        Http::assertSent(fn (Request $request) => str_contains(json_encode($request->data()), 'Mark every grammar or word-choice mistake as not good'));
    }

    public function test_hints_lose_their_vietnamese_from_the_good_level_on(): void
    {
        $student = User::factory()->student()->create(['level' => StudentLevel::Good]);
        $this->fakeAi('{"english": "How much is it?", "vietnamese": "Cái này bao nhiêu tiền?"}');

        Livewire::actingAs($student)
            ->test(ConversationPage::class, ['conversation' => $this->conversationFor($student)])
            ->call('suggest')
            ->assertSet('hint.english', 'How much is it?')
            ->assertSet('hint.vietnamese', '');
    }

    public function test_sentence_patterns_open_with_the_support_of_the_level(): void
    {
        $topic = Topic::factory()->create();

        foreach ([
            [StudentLevel::Basic, SupportLevel::Full],
            [StudentLevel::Good, SupportLevel::Partial],
            [StudentLevel::Excellent, SupportLevel::EnglishOnly],
        ] as [$level, $support]) {
            Livewire::actingAs(User::factory()->student()->create(['level' => $level]))
                ->test(TopicPage::class, ['topic' => $topic])
                ->assertSet('supportLevel', $support);
        }
    }
}
