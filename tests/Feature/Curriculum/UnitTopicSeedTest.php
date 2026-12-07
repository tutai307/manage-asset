<?php

namespace Tests\Feature\Curriculum;

use App\Enums\TopicStatus;
use App\Models\CurriculumUnit;
use App\Models\RoleplayScenario;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\CurriculumUnitSeeder;
use Database\Seeders\UnitFocusSeeder;
use Database\Seeders\UnitTopicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The speaking practice that ships for every unit, and the command that drafts it.
 */
class UnitTopicSeedTest extends TestCase
{
    use RefreshDatabase;

    private function seedUnits(): void
    {
        $this->seed(CurriculumUnitSeeder::class);
        $this->seed(UnitFocusSeeder::class);
    }

    public function test_every_unit_ships_with_published_speaking_practice(): void
    {
        $this->seedUnits();
        $this->seed(UnitTopicSeeder::class);

        $this->assertSame(48, Topic::whereNotNull('curriculum_unit_id')->count());
        $this->assertSame(0, Topic::where('status', TopicStatus::Draft->value)->count(), 'shipped practice is ready to use');

        Topic::with(['sentencePatterns', 'roleplayScenarios'])->get()->each(function (Topic $topic) {
            $this->assertGreaterThanOrEqual(6, $topic->sentencePatterns->count(), "{$topic->slug} has too few sentences");
            $this->assertGreaterThanOrEqual(1, $topic->roleplayScenarios->count(), "{$topic->slug} has no situation");
        });

        RoleplayScenario::all()->each(function (RoleplayScenario $scenario) {
            $this->assertNotEmpty($scenario->opening_line);
            $this->assertNotEmpty($scenario->situation_vi);
        });
    }

    public function test_a_unit_with_its_own_pack_is_left_alone_and_re_seeding_adds_nothing(): void
    {
        $this->seedUnits();
        $unit = CurriculumUnit::where('grade', 6)->where('number', 1)->firstOrFail();
        $draft = Topic::factory()->create(['curriculum_unit_id' => $unit->id, 'status' => TopicStatus::Draft, 'title_vi' => 'Bản nháp của cô Hoa']);

        $this->seed(UnitTopicSeeder::class);
        $this->seed(UnitTopicSeeder::class);

        $this->assertSame(48, Topic::whereNotNull('curriculum_unit_id')->count());
        $this->assertSame([$draft->id], $unit->topics()->pluck('id')->all());
        $this->assertSame('Bản nháp của cô Hoa', $draft->fresh()->title_vi);
    }

    public function test_the_command_writes_a_seed_file_and_sends_no_student_data(): void
    {
        CurriculumUnit::factory()->create(['grade' => 7, 'number' => 2, 'title_en' => 'Healthy Living', 'title_vi' => 'Sống khoẻ', 'focus_en' => 'Talk about healthy habits.']);
        User::factory()->student()->create(['name' => 'Nguyễn Thị Riêng', 'username' => 'hs.nguyenthirieng']);

        $patterns = array_map(fn ($i) => ['english' => "I sleep eight hours, number {$i}.", 'vietnamese' => "Mình ngủ tám tiếng, số {$i}.", 'note_vi' => null], range(1, 10));
        $scenario = ['title_en' => 'At the doctor', 'title_vi' => 'Ở phòng khám', 'situation_vi' => 'Em đi khám.', 'situation_en' => 'You see a doctor.', 'ai_role' => 'a doctor', 'student_role' => 'a patient', 'opening_line' => 'Hello, how do you feel?'];
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'description_vi' => 'Luyện nói về thói quen tốt.', 'description_en' => 'Talk about good habits.',
            'patterns' => $patterns, 'scenarios' => [$scenario, $scenario],
        ])]]]])]);

        $path = storage_path('framework/testing/unit_topics_'.uniqid().'.php');
        File::ensureDirectoryExists(dirname($path));

        try {
            $this->artisan('curriculum:build-topic-seed', ['--path' => $path])->assertSuccessful();

            $seed = require $path;
            $this->assertSame(['7-2'], array_keys($seed));
            $this->assertCount(10, $seed['7-2']['patterns']);
            $this->assertSame('a doctor', $seed['7-2']['scenarios'][0]['ai_role']);
        } finally {
            File::delete($path);
        }

        $this->assertSame(0, Topic::count(), 'the drafts are rolled back; only the file is kept');
        Http::assertSent(fn (Request $request) => ! str_contains($request->body(), 'Riêng') && ! str_contains($request->body(), 'nguyenthirieng'));
    }
}
