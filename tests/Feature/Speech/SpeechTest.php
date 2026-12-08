<?php

namespace Tests\Feature\Speech;

use App\Enums\Companion;
use App\Models\RoleplayScenario;
use App\Models\UnitVocabulary;
use App\Models\User;
use App\Services\Speech\PiperSynthesizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class SpeechTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/speech-'.uniqid());
        config([
            'speech.piper_binary' => "{$this->root}/piper/piper",
            'speech.voices_path' => "{$this->root}/voices",
            'speech.cache_path' => "{$this->root}/cache",
        ]);

        File::ensureDirectoryExists("{$this->root}/piper");
        File::put("{$this->root}/piper/piper", '');

        foreach (Companion::cases() as $companion) {
            File::ensureDirectoryExists("{$this->root}/voices");
            File::put("{$this->root}/voices/{$companion->voice()['model']}.onnx", '');
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    /**
     * Stand in for Piper: write a short WAV for every JSON line it is given.
     */
    private function fakePiper(): void
    {
        Process::fake(function (PendingProcess $process) {
            foreach (array_filter(explode("\n", (string) $process->input)) as $line) {
                $job = json_decode($line, true);
                File::put($job['output_file'], $this->wav(22050));
            }

            return Process::result();
        });
    }

    private function wav(int $sampleRate): string
    {
        $data = str_repeat("\x00\x10", 400);

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, $sampleRate, $sampleRate * 2, 2, 16)
            .'data'.pack('V', strlen($data)).$data;
    }

    public function test_a_clip_is_made_once_and_then_served_from_the_cache(): void
    {
        $this->fakePiper();
        $student = User::factory()->student()->create();

        $first = $this->actingAs($student)->get(route('speech', ['companion' => 'oli', 't' => 'There is a big library.']));
        $first->assertOk();
        $this->assertSame('audio/wav', $first->headers->get('Content-Type'));
        $this->assertStringContainsString('immutable', $first->headers->get('Cache-Control'));

        $this->actingAs($student)->get(route('speech', ['companion' => 'oli', 't' => '  There is a **big** library. ']))->assertOk();

        Process::assertRanTimes(fn (PendingProcess $process) => in_array('--json-input', $process->command, true), 1);
    }

    public function test_piper_is_given_the_text_and_never_the_students_name(): void
    {
        $this->fakePiper();
        $student = User::factory()->student()->create(['name' => 'Trần Thị Bình', 'username' => 'hs.tranthibinh']);

        $this->actingAs($student)->get(route('speech', ['companion' => 'miu', 't' => 'Hello!']))->assertOk();

        Process::assertRan(function (PendingProcess $process) {
            $sent = json_encode($process->command, JSON_UNESCAPED_UNICODE).$process->input;

            return str_contains($sent, '"text":"Hello!"')
                && str_contains($sent, 'en_US-hfc_female-medium.onnx')
                && ! str_contains($sent, 'Trần Thị Bình')
                && ! str_contains($sent, 'hs.tranthibinh');
        });
    }

    public function test_each_companion_keeps_its_own_pitch(): void
    {
        $this->fakePiper();
        $speech = app(PiperSynthesizer::class);

        $rate = fn (string $file) => unpack('V', substr(File::get($file), 24, 4))[1];

        $this->assertSame((int) round(22050 * 1.1), $rate($speech->clip(Companion::Miu, 'Hello!')));
        $this->assertSame((int) round(22050 * 0.94), $rate($speech->clip(Companion::Dino, 'Hello!')));
        $this->assertSame(22050, $rate($speech->clip(Companion::Oli, 'Hello!')));

        Process::assertRan(fn (PendingProcess $process) => in_array('1.1', $process->command, true)
            && str_contains(implode(' ', $process->command), 'en_GB-alba-medium'));
    }

    public function test_every_clip_starts_and_ends_with_silence_so_no_sound_is_swallowed(): void
    {
        $this->fakePiper();
        $wav = File::get(app(PiperSynthesizer::class)->clip(Companion::Oli, 'school'));

        $lead = (int) round(22050 * PiperSynthesizer::LEAD_SILENCE) * 2;
        $tail = (int) round(22050 * PiperSynthesizer::TAIL_SILENCE) * 2;
        $data = substr($wav, 44);

        $this->assertSame(strlen($data), unpack('V', substr($wav, 40, 4))[1]);
        $this->assertSame($lead + 800 + $tail, strlen($data));
        $this->assertSame(str_repeat("\0", $lead), substr($data, 0, $lead));
        $this->assertSame(str_repeat("\x00\x10", 400), substr($data, $lead, 800));
        $this->assertSame(str_repeat("\0", $tail), substr($data, -$tail));
    }

    public function test_without_piper_the_page_is_told_the_voice_is_unavailable(): void
    {
        File::delete("{$this->root}/piper/piper");
        Process::fake();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('speech', ['companion' => 'miu', 't' => 'Hello!']))
            ->assertStatus(503);

        Process::assertNothingRan();
    }

    public function test_guests_and_overlong_texts_are_refused(): void
    {
        Process::fake();

        $this->get(route('speech', ['companion' => 'miu', 't' => 'Hello!']))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->student()->create())
            ->getJson(route('speech', ['companion' => 'miu', 't' => str_repeat('a', config('speech.max_characters') + 1)]))
            ->assertUnprocessable();

        $this->getJson(route('speech', ['companion' => 'pikachu', 't' => 'Hello!']))->assertNotFound();

        Process::assertNothingRan();
    }

    public function test_warming_makes_every_lesson_clip_once_for_each_companion(): void
    {
        $this->fakePiper();
        UnitVocabulary::factory()->create(['word' => 'library']);
        RoleplayScenario::factory()->create(['opening_line' => 'Hello! Can I help you?']);

        $this->artisan('speech:warm', ['--companion' => ['robo']])->assertSuccessful();

        $speech = app(PiperSynthesizer::class);
        $this->assertFileExists($speech->cacheFile(Companion::Robo, 'library'));
        $this->assertFileExists($speech->cacheFile(Companion::Robo, 'Hello! Can I help you?'));
        $this->assertFileDoesNotExist($speech->cacheFile(Companion::Miu, 'library'));

        // A second run finds nothing missing and does not start Piper again.
        $this->artisan('speech:warm', ['--companion' => ['robo']])->assertSuccessful();
        Process::assertRanTimes(fn () => true, 1);
    }
}
