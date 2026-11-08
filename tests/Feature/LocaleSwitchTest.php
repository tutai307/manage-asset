<?php

namespace Tests\Feature;

use App\Livewire\Teachers\Index;
use App\Models\RoleplayScenario;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\StarterTopicSeeder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_vietnamese_by_default(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập')->assertDontSee('Sign in');
    }

    public function test_guest_switches_the_interface_to_english(): void
    {
        $this->from(route('login'))
            ->post(route('locale.switch', 'en'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))->assertSee('Sign in')->assertDontSee('Đăng nhập');
    }

    public function test_guest_switches_back_to_vietnamese(): void
    {
        $this->post(route('locale.switch', 'en'));
        $this->post(route('locale.switch', 'vi'));

        $this->get(route('login'))->assertSee('Đăng nhập');
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $this->post('/locale/fr')->assertNotFound();

        $this->get(route('login'))->assertSee('Đăng nhập');
    }

    public function test_signed_in_users_choice_is_saved_to_their_account(): void
    {
        $student = User::factory()->student()->create(['locale' => null]);

        $this->actingAs($student)->post(route('locale.switch', 'en'));

        $this->assertDatabaseHas('users', ['id' => $student->id, 'locale' => 'en']);
    }

    public function test_saved_preference_applies_in_a_new_session(): void
    {
        $student = User::factory()->student()->create(['locale' => 'en']);

        $this->actingAs($student)->get(route('topics.index'))->assertSee('Topics')->assertDontSee('Chủ đề');
    }

    public function test_english_interface_shows_no_vietnamese_topic_or_scenario_text(): void
    {
        $this->seed(StarterTopicSeeder::class);
        $student = User::factory()->student()->create(['locale' => 'en']);
        $shopping = Topic::where('slug', 'shopping')->firstOrFail();

        $this->actingAs($student)
            ->get(route('topics.show', $shopping))
            ->assertOk()
            ->assertSee('Ask about prices, sizes and colours, and buy things in a shop.')
            ->assertDontSee('Mua sắm')
            ->assertDontSee('Hỏi giá, hỏi cỡ và màu sắc')
            ->assertSee('You go into a clothes shop and want to buy a T-shirt')
            ->assertDontSee('Em vào cửa hàng quần áo');
    }

    public function test_vietnamese_interface_shows_vietnamese_topic_and_scenario_text(): void
    {
        $this->seed(StarterTopicSeeder::class);
        $student = User::factory()->student()->create(['locale' => 'vi']);
        $shopping = Topic::where('slug', 'shopping')->firstOrFail();

        $this->actingAs($student)
            ->get(route('topics.show', $shopping))
            ->assertOk()
            ->assertSee('Mua sắm')
            ->assertSee('Hỏi giá, hỏi cỡ và màu sắc')
            ->assertSee('Em vào cửa hàng quần áo');
    }

    public function test_english_text_falls_back_to_vietnamese_when_missing(): void
    {
        $student = User::factory()->student()->create(['locale' => 'en']);
        $topic = Topic::factory()->create(['description_vi' => 'Chỉ có tiếng Việt', 'description_en' => null]);
        RoleplayScenario::factory()->for($topic)->create(['situation_vi' => 'Tình huống tiếng Việt', 'situation_en' => null]);

        $this->actingAs($student)
            ->get(route('topics.show', $topic))
            ->assertSee('Chỉ có tiếng Việt')
            ->assertSee('Tình huống tiếng Việt');
    }

    public function test_every_starter_topic_and_scenario_has_english_text(): void
    {
        $this->seed(StarterTopicSeeder::class);

        $this->assertSame(0, Topic::whereNull('description_en')->count());
        $this->assertSame(0, RoleplayScenario::whereNull('situation_en')->count());
    }

    public function test_every_translation_key_exists_in_both_languages(): void
    {
        foreach ($this->interfaceTranslationFiles() as $file) {
            $vi = array_keys(Arr::dot(require lang_path("vi/{$file}.php")));
            $en = array_keys(Arr::dot(require lang_path("en/{$file}.php")));

            $this->assertEqualsCanonicalizing($vi, $en, "lang/{vi,en}/{$file}.php keys differ");
        }
    }

    public function test_every_translation_uses_the_same_placeholders_in_both_languages(): void
    {
        $placeholders = function (string $text): array {
            preg_match_all('/:[a-zA-Z_]+/', $text, $matches);

            return array_values(array_unique(array_map('strtolower', $matches[0])));
        };

        foreach ($this->interfaceTranslationFiles() as $file) {
            $en = Arr::dot(require lang_path("en/{$file}.php"));

            foreach (Arr::dot(require lang_path("vi/{$file}.php")) as $key => $text) {
                $this->assertEqualsCanonicalizing($placeholders($text), $placeholders($en[$key]), "{$file}.{$key}");
            }
        }
    }

    public function test_a_language_button_on_an_expired_page_reloads_that_page(): void
    {
        $response = $this->renderExpiredToken('/locale/en', ['HTTP_REFERER' => url('/topics')]);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(url('/topics'), $response->headers->get('Location'));
    }

    public function test_other_forms_still_refuse_an_expired_token(): void
    {
        $this->assertSame(419, $this->renderExpiredToken('/logout')->getStatusCode());
    }

    public function test_the_language_buttons_keep_their_token_check(): void
    {
        $this->assertNotContains('locale/*', app(ValidateCsrfToken::class)->getExcludedPaths());
    }

    public function test_signing_out_keeps_the_language_on_the_sign_in_page(): void
    {
        $student = User::factory()->student()->create(['locale' => 'en']);

        $this->actingAs($student)->post(route('logout'));

        $this->get(route('login'))->assertSee('Sign in')->assertDontSee('Đăng nhập');
    }

    public function test_the_next_student_on_a_shared_computer_gets_their_own_language(): void
    {
        $this->actingAs(User::factory()->student()->create(['locale' => 'en']))->post(route('logout'));

        $this->actingAs(User::factory()->student()->create(['locale' => 'vi']))
            ->get(route('topics.index'))
            ->assertSee('Chủ đề');
    }

    public function test_a_failed_form_check_is_in_vietnamese(): void
    {
        Lang::setLocale('vi');

        foreach (['accepted', 'after', 'array', 'boolean', 'date', 'email', 'exists', 'file', 'image', 'in', 'mimes', 'uploaded', 'url'] as $rule) {
            $this->assertNotSame(trans("validation.{$rule}", [], 'en'), trans("validation.{$rule}"), $rule);
        }
    }

    public function test_page_links_are_in_vietnamese(): void
    {
        User::factory()->teacher()->count(21)->create();

        $this->actingAs(User::factory()->admin()->create(['locale' => 'vi']))
            ->get(route('teachers.index'))
            ->assertSee('Hiển thị')
            ->assertDontSee('Showing');
    }

    public function test_a_refused_page_is_in_vietnamese(): void
    {
        $this->actingAs(User::factory()->student()->create(['locale' => 'vi']))
            ->get(route('classrooms.index'))
            ->assertForbidden()
            ->assertSee('Bạn không có quyền thực hiện thao tác này.');
    }

    public function test_passwords_shown_once_are_protected_from_a_language_switch(): void
    {
        $teacher = User::factory()->teacher()->create(['locale' => 'vi']);

        Livewire::actingAs(User::factory()->admin()->create(['locale' => 'vi']))
            ->test(Index::class)
            ->assertDontSeeHtml('data-leave-warning')
            ->call('resetPassword', $teacher->id)
            ->assertSeeHtml('data-leave-warning');
    }

    /**
     * The test environment skips the token check, so hand its failure to the handler directly.
     *
     * @param  array<string, string>  $server
     */
    private function renderExpiredToken(string $path, array $server = []): Response
    {
        $request = Request::create($path, 'POST', server: $server);
        $request->setLaravelSession(app('session.store'));
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
        $this->app->instance('request', $request);

        return app(ExceptionHandler::class)->render($request, new TokenMismatchException);
    }

    /**
     * Interface text only: framework-owned files are translated as far as the app needs them.
     *
     * @return list<string>
     */
    private function interfaceTranslationFiles(): array
    {
        return collect(glob(lang_path('vi/*.php')))
            ->map(fn (string $path) => basename($path, '.php'))
            ->reject(fn (string $file) => in_array($file, ['validation', 'pagination'], true))
            ->values()
            ->all();
    }
}
