<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_the_landing_page_with_both_sign_in_pages(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Nói tiếng Anh mỗi ngày, có người luyện cùng')
            ->assertSee(route('login'))
            ->assertSee(route('login.staff'));
    }

    public function test_a_signed_in_user_opening_the_address_of_the_site_goes_to_their_dashboard(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/')->assertRedirect(route('home'));
    }

    public function test_english_mode_shows_the_public_pages_in_english(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')
            ->assertSee('Speak English every day, with someone to practise with')
            ->assertDontSee('Nói tiếng Anh mỗi ngày');
    }

    public function test_a_guest_can_switch_language_on_the_landing_page_and_stay_there(): void
    {
        $this->from('/')->post(route('locale.switch', 'en'))->assertRedirect('/');

        $this->get('/')->assertSee('Teacher sign-in');
    }

    public function test_every_public_text_exists_in_both_languages_with_the_same_structure(): void
    {
        $this->assertSame(
            $this->shape(require lang_path('vi/landing.php')),
            $this->shape(require lang_path('en/landing.php')),
            'lang/vi/landing.php and lang/en/landing.php have different keys or list lengths',
        );
    }

    /**
     * The same array with every text replaced, so only keys and list lengths are compared.
     *
     * @param  array<array-key, mixed>  $texts
     * @return array<array-key, mixed>
     */
    private function shape(array $texts): array
    {
        return array_map(fn (mixed $value) => is_array($value) ? $this->shape($value) : 'text', $texts);
    }
}
