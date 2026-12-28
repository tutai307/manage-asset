<?php

namespace Tests\Feature\Skills;

use App\Enums\ExerciseSource;
use App\Enums\QuestionType;
use App\Livewire\Skills\CreateExercise;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReadExerciseFromUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function reply(array $payload): array
    {
        return ['choices' => [['message' => ['content' => json_encode($payload)]]]];
    }

    /**
     * The first call transcribes the test; the second works out its answers.
     */
    private function fakeReading(array $payload, ?array $answers = null): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push($this->reply($payload))
            ->push($this->reply($answers ?? $this->solvedTest()))]);
    }

    private function readTest(): array
    {
        return [
            'title_en' => 'Unit 3 quiz', 'title_vi' => 'Kiểm tra Unit 3',
            'instructions_en' => 'Answer all questions.', 'instructions_vi' => 'Làm tất cả các câu.',
            'passage' => null,
            'questions' => [
                ['type' => 'multiple_choice', 'prompt' => 'She ___ to school every day.', 'options' => ['A. go', 'B. goes', 'C. going'], 'answer' => 'goes', 'answer_from_key' => true, 'needs_check' => false],
                ['type' => 'pronunciation', 'prompt' => 'Choose the word with a different sound.', 'options' => ['b[oo]k', 'l[oo]k', 'f[oo]d'], 'answer' => 'f[oo]d', 'answer_from_key' => true, 'needs_check' => false],
                ['type' => 'reorder', 'prompt' => 'school / go / I / to', 'answer' => 'I go to school', 'answer_from_key' => true, 'needs_check' => false],
                // The model's answer is not among its options: kept, but marked for the teacher.
                ['type' => 'multiple_choice', 'prompt' => 'He ___ a doctor.', 'options' => ['is', 'are'], 'answer' => 'am', 'answer_from_key' => true, 'needs_check' => false],
                // An underlined-part question whose options lost their [marks].
                ['type' => 'pronunciation', 'prompt' => 'Choose the word whose underlined part is pronounced differently.', 'options' => ['hat', 'cake', 'map'], 'answer' => 'cake', 'answer_from_key' => true, 'needs_check' => false],
                ['type' => 'crossword', 'prompt' => 'Fill in the crossword'],
            ],
            'skipped' => ['Part D: listen to the recording (no script)'],
            'looks_like_textbook' => false,
        ];
    }

    private function solvedTest(): array
    {
        return ['answers' => [
            ['n' => 1, 'answer' => 'goes', 'sure' => true],
            ['n' => 2, 'answer' => 'f[oo]d', 'sure' => true],
            ['n' => 3, 'answer' => 'I go to school.', 'sure' => true],
            ['n' => 4, 'answer' => 'is', 'sure' => true],
            ['n' => 5, 'answer' => 'cake', 'sure' => true],
        ]];
    }

    /**
     * A test with no answer key: every answer comes from the solver.
     */
    private function unkeyedTest(): array
    {
        return [...$this->readTest(), 'passage' => 'Lan lives in Hue. She walks to school.', 'questions' => [
            ['type' => 'multiple_choice', 'prompt' => 'She ___ to school every day.', 'options' => ['A. go', 'B. goes', 'C. going'], 'answer' => 'go', 'answer_from_key' => false],
            ['type' => 'true_false', 'prompt' => 'Lan lives in Hanoi.', 'answer' => 'True', 'answer_from_key' => false],
            ['type' => 'pronunciation', 'prompt' => 'Choose the word with a different sound.', 'options' => ['b[oo]k', 'l[oo]k', 'f[oo]d'], 'answer' => 'b[oo]k', 'answer_from_key' => false],
            ['type' => 'rewrite', 'prompt' => 'My bag is lighter than your bag. (Your bag is ...)', 'answer' => 'Your bag is heavy.', 'answer_from_key' => false],
            ['type' => 'gap_fill', 'prompt' => 'They ___ (play) football now.', 'answer' => 'play', 'answer_from_key' => false],
        ]];
    }

    private function upload(User $teacher, array $files, bool $confirm = true)
    {
        return Livewire::actingAs($teacher)
            ->test(CreateExercise::class)
            ->set('grade', 7)
            ->set('skill', 'language')
            ->set('method', 'upload')
            ->set('files', $files)
            ->set('confirmOwn', $confirm)
            ->set('confirmNoStudents', $confirm);
    }

    public function test_a_photo_of_the_teachers_test_becomes_a_draft_they_own_with_doubtful_questions_marked(): void
    {
        $teacher = User::factory()->englishTeacher()->create();
        $this->fakeReading($this->readTest());

        $this->upload($teacher, [UploadedFile::fake()->image('de-kiem-tra.jpg', 1200, 1600)])
            ->call('readUpload')
            ->assertHasNoErrors()
            ->assertRedirect();

        $exercise = SkillExercise::with('questions')->sole();
        $this->assertSame($teacher->id, $exercise->owner_id);
        $this->assertSame(ExerciseSource::Upload, $exercise->source);
        $this->assertSame('Kiểm tra Unit 3', $exercise->title_vi);
        $this->assertCount(5, $exercise->questions);

        [$choice, $sound, $reorder, $wrong, $unmarked] = $exercise->questions->all();
        $this->assertTrue($unmarked->needs_check);
        $this->assertSame(['go', 'goes', 'going'], $choice->options, 'the A./B./C. letters are stripped');
        $this->assertFalse($choice->needs_check);
        $this->assertSame(QuestionType::Pronunciation, $sound->type);
        $this->assertFalse($reorder->needs_check);
        $this->assertTrue($wrong->needs_check);

        $this->assertContains('Part D: listen to the recording (no script)', $exercise->source_files['skipped']);
        $this->assertContains('Fill in the crossword', $exercise->source_files['skipped'], 'an unknown type is reported, not dropped silently');
        Storage::disk('local')->assertExists($exercise->source_files['files'][0]);
    }

    public function test_only_the_image_is_sent_never_the_teachers_name(): void
    {
        $teacher = User::factory()->englishTeacher()->create(['name' => 'Nguyễn Thị Hoa', 'username' => 'gv.nguyenthihoa']);
        $this->fakeReading($this->readTest());

        $this->upload($teacher, [UploadedFile::fake()->image('de.png')])->call('readUpload');

        Http::assertSent(function (Request $request) {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return str_contains($body, 'data:image/jpeg;base64,')
                && str_contains($body, 'never invent')
                && str_contains($body, 'the complete correct sentence, including any beginning the test gives')
                && ! str_contains($body, 'Nguyễn Thị Hoa')
                && ! str_contains($body, 'gv.nguyenthihoa')
                && ! str_contains($body, 'de.png');
        });
        Http::assertSentCount(2);
        Http::assertNotSent(function (Request $request) {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return str_contains($body, 'Nguyễn Thị Hoa') || str_contains($body, 'gv.nguyenthihoa') || str_contains($body, 'de.png');
        });
    }

    public function test_answers_the_test_does_not_print_are_worked_out_by_the_stronger_model(): void
    {
        config(['services.openrouter.vision_model' => 'vision/model', 'services.openrouter.answer_model' => 'answer/model']);
        $this->fakeReading($this->unkeyedTest(), ['answers' => [
            // A letter, as a key gives it, becomes the option's text.
            ['n' => 1, 'answer' => 'B', 'explanation_vi' => 'Chủ ngữ số ít, thì hiện tại đơn.', 'sure' => true],
            ['n' => 2, 'answer' => 'F', 'sure' => true],
            // The word without its [marks] still means the option.
            ['n' => 3, 'answer' => 'food', 'sure' => true],
            ['n' => 4, 'answer' => 'Your bag is heavier than my bag.', 'accepted_answers' => ['heavier than my bag'], 'sure' => true],
            ['n' => 5, 'answer' => 'are playing', 'sure' => false],
        ]]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')])
            ->call('readUpload')
            ->assertHasNoErrors();

        [$choice, $statement, $sound, $rewrite, $gap] = SkillExercise::with('questions')->sole()->questions->all();

        $this->assertSame('goes', $choice->answer);
        $this->assertFalse($choice->needs_check);
        $this->assertSame('Chủ ngữ số ít, thì hiện tại đơn.', $choice->explanation_vi);
        $this->assertSame('False', $statement->answer);
        $this->assertSame('f[oo]d', $sound->answer);
        $this->assertFalse($sound->needs_check);
        $this->assertSame('Your bag is heavier than my bag.', $rewrite->answer);
        $this->assertContains('heavier than my bag', $rewrite->accepted_answers);
        $this->assertSame('are playing', $gap->answer);
        $this->assertTrue($gap->needs_check, 'an answer the solver was unsure of is marked');

        Http::assertSent(function (Request $request) {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $request['model'] === 'answer/model'
                && $request['reasoning']['effort'] === 'medium'
                && ! isset($request['temperature'])
                && str_contains($body, 'Lan lives in Hue.')
                && str_contains($body, 'Options: go | goes | going')
                && ! str_contains($body, 'base64');
        });
    }

    public function test_a_key_the_stronger_model_disagrees_with_is_kept_but_marked(): void
    {
        $this->fakeReading($this->readTest(), ['answers' => [
            ['n' => 1, 'answer' => 'going', 'sure' => true],
            ['n' => 2, 'answer' => 'f[oo]d', 'sure' => true],
        ]]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')])->call('readUpload');

        [$choice, $sound] = SkillExercise::with('questions')->sole()->questions->all();
        $this->assertSame('goes', $choice->answer, "the test's own key wins");
        $this->assertTrue($choice->needs_check);
        $this->assertFalse($sound->needs_check);
    }

    public function test_when_the_answers_cannot_be_worked_out_the_transcription_still_stands_with_its_guesses_marked(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push($this->reply($this->unkeyedTest()))
            ->push([], 503)]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')])
            ->call('readUpload')
            ->assertHasNoErrors();

        $questions = SkillExercise::with('questions')->sole()->questions;
        $this->assertCount(5, $questions);
        $this->assertSame('go', $questions[0]->answer);
        $this->assertTrue($questions->every->needs_check);
    }

    public function test_the_photo_is_re_encoded_without_its_metadata_and_shrunk(): void
    {
        $this->fakeReading($this->readTest());

        // A JPEG carrying an EXIF block (where phones keep GPS position and camera details).
        $image = imagecreatetruecolor(3000, 1500);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0".str_repeat('GPS-SECRET', 10);
        $withExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $withExif);

        $this->upload(User::factory()->englishTeacher()->create(), [$file])->call('readUpload');

        $stored = Storage::disk('local')->get(SkillExercise::sole()->source_files['files'][0]);
        $this->assertStringNotContainsString('GPS-SECRET', $stored);
        [$width, $height] = getimagesizefromstring($stored);
        $this->assertSame([2000, 1000], [$width, $height]);
    }

    public function test_both_confirmations_are_required_and_nothing_is_sent_without_them(): void
    {
        Http::fake();

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')], confirm: false)
            ->call('readUpload')
            ->assertHasErrors(['confirmOwn', 'confirmNoStudents']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('skill_exercises', 0);
    }

    public function test_photos_and_a_pdf_cannot_be_mixed(): void
    {
        Http::fake();

        $this->upload(User::factory()->englishTeacher()->create(), [
            UploadedFile::fake()->image('page1.jpg'),
            UploadedFile::fake()->create('de.pdf', 100, 'application/pdf'),
        ])->call('readUpload')->assertHasErrors('files');

        Http::assertNothingSent();
    }

    public function test_other_file_types_are_refused(): void
    {
        Http::fake();

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->create('de.docx', 50)])
            ->call('readUpload')
            ->assertHasErrors('files.0');

        Http::assertNothingSent();
    }

    public function test_the_quote_is_kept_only_when_it_is_in_the_passage_and_the_pages_are_kept_hidden(): void
    {
        $this->fakeReading($this->unkeyedTest(), ['answers' => [
            ['n' => 1, 'answer' => 'goes', 'passage_quote' => 'She goes to school.', 'sure' => true],
            ['n' => 2, 'answer' => 'False', 'passage_quote' => 'Lan lives in Hue.', 'sure' => true],
        ]]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg', 300, 400)])->call('readUpload');

        $exercise = SkillExercise::with('questions')->sole();
        $this->assertNull($exercise->questions[0]->passage_quote);
        $this->assertSame('Lan lives in Hue.', $exercise->questions[1]->passage_quote);
        $this->assertFalse($exercise->pageImages()->sole()->show_to_students);
    }

    public function test_a_pdf_is_sent_as_a_file(): void
    {
        $this->fakeReading($this->readTest());

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->createWithContent('de.pdf', "%PDF-1.4\n%fake test\n")])
            ->call('readUpload')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $request) => str_contains(json_encode($request->data()), 'data:application\/pdf;base64,'));
    }

    public function test_an_ai_failure_stores_nothing_and_keeps_no_file(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response([], 503)]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')])
            ->call('readUpload')
            ->assertSee(__('skills.upload_failed'));

        $this->assertDatabaseCount('skill_exercises', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('exercise-sources'));
    }

    public function test_a_test_with_no_readable_question_says_so(): void
    {
        $this->fakeReading([...$this->readTest(), 'questions' => []]);

        $this->upload(User::factory()->englishTeacher()->create(), [UploadedFile::fake()->image('de.jpg')])
            ->call('readUpload')
            ->assertSee(__('skills.upload_empty'));

        $this->assertDatabaseCount('skill_exercises', 0);
    }

    public function test_a_page_that_looks_like_the_textbook_is_flagged_in_the_editor(): void
    {
        $teacher = User::factory()->englishTeacher()->create();
        $this->fakeReading([...$this->readTest(), 'looks_like_textbook' => true]);

        $this->upload($teacher, [UploadedFile::fake()->image('de.jpg')])->call('readUpload');

        $this->actingAs($teacher)
            ->get(route('exercises.edit', SkillExercise::sole()))
            ->assertOk()
            ->assertSee(__('skills.looks_like_textbook'))
            ->assertSee(__('skills.original'));
    }

    public function test_only_the_owner_can_open_the_original_file(): void
    {
        $teacher = User::factory()->englishTeacher()->create();
        $this->fakeReading($this->readTest());
        $this->upload($teacher, [UploadedFile::fake()->image('de.jpg')])->call('readUpload');
        $exercise = SkillExercise::sole();

        $this->actingAs($teacher)->get(route('exercises.source', [$exercise, 0]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($teacher)->get(route('exercises.source', [$exercise, 5]))->assertNotFound();
        $this->actingAs(User::factory()->englishTeacher()->create())->get(route('exercises.source', [$exercise, 0]))->assertForbidden();
        $this->actingAs(User::factory()->student()->create())->get(route('exercises.source', [$exercise, 0]))->assertForbidden();
    }
}
