<?php

namespace Tests\Feature\Skills;

use App\Livewire\Skills\EditExercise;
use App\Livewire\Skills\PageImages;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\ExercisePageImage;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-069: the pages of the original test, for the teacher and, page by page, for students.
 */
class PageImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private SkillExercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->teacher = User::factory()->englishTeacher()->create();
        $this->exercise = SkillExercise::factory()->create(['owner_id' => $this->teacher->id]);
        $this->student = User::factory()->student()->create();
        $classroom = Classroom::factory()->taughtBy($this->teacher)->create();
        $classroom->students()->attach($this->student);
        Assignment::factory()->for($this->exercise, 'exercise')->for($classroom)->create();
    }

    private function pages()
    {
        return Livewire::actingAs($this->teacher)->test(PageImages::class, ['exerciseId' => $this->exercise->id]);
    }

    public function test_a_photo_is_kept_in_the_database_hidden_and_shown_once_chosen(): void
    {
        $this->pages()->set('files', [UploadedFile::fake()->image('de.jpg', 300, 400)])->call('add')->assertHasNoErrors();

        $page = ExercisePageImage::sole();
        $this->assertStringStartsWith("\xFF\xD8", base64_decode($page->image));
        $this->assertSame([], Storage::disk('local')->allFiles('exercise-sources'));

        $url = route('exercises.page', [$this->exercise, $page]);
        $this->actingAs($this->teacher)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->student)->get($url)->assertNotFound();
        $this->get(route('exercises.show', $this->exercise))->assertDontSee(__('skills.pages_title'));

        $this->pages()->call('toggle', $page->id);
        $this->actingAs($this->student)->get($url)->assertOk();
        $this->get(route('exercises.show', $this->exercise))->assertSee(__('skills.pages_title'));
    }

    public function test_each_page_of_a_pdf_becomes_a_picture(): void
    {
        Process::fake(function ($process) {
            foreach (['page-01.jpg', 'page-02.jpg'] as $name) {
                file_put_contents(dirname(end($process->command)).'/'.$name, $name);
            }

            return Process::result();
        });

        $this->pages()->set('files', [UploadedFile::fake()->createWithContent('de.pdf', "%PDF-1.4\n%fake\n")])->call('add')->assertHasNoErrors();

        $this->assertSame(['page-01.jpg', 'page-02.jpg'], ExercisePageImage::orderBy('number')->get()->map(fn ($page) => base64_decode($page->image))->all());
        $this->assertSame([], Storage::disk('local')->allFiles('exercise-sources'));
    }

    public function test_a_pdf_that_cannot_be_drawn_is_reported_to_the_teacher(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'broken', exitCode: 1)]);

        $this->pages()->set('files', [UploadedFile::fake()->createWithContent('de.pdf', "%PDF-1.4\n%fake\n")])->call('add')->assertHasErrors('files');

        $this->assertDatabaseCount('exercise_page_images', 0);
    }

    public function test_only_people_who_may_open_the_exercise_see_its_pages_and_only_its_editors_change_them(): void
    {
        $page = ExercisePageImage::factory()->shown()->for($this->exercise, 'exercise')->create();
        $url = route('exercises.page', [$this->exercise, $page]);

        $this->get($url)->assertRedirect();
        $this->actingAs(User::factory()->student()->create())->get($url)->assertNotFound();
        $this->actingAs($this->teacher)->get(route('exercises.page', [SkillExercise::factory()->create(), $page]))->assertNotFound();
        Livewire::actingAs($this->student)->test(PageImages::class, ['exerciseId' => $this->exercise->id])->assertForbidden();

        $foreign = ExercisePageImage::factory()->create();
        $this->pages()->call('remove', $page->id);
        $this->assertModelMissing($page);

        $this->expectException(ModelNotFoundException::class);
        $this->pages()->call('remove', $foreign->id);
    }

    public function test_the_editor_takes_only_quotes_that_are_in_the_text(): void
    {
        $this->exercise->update(['passage' => 'Lan’s class is big.  She likes it.']);
        $this->exercise->questions()->create(['type' => 'gap_fill', 'prompt' => 'Her class is ___.', 'answer' => 'big', 'sort_order' => 1]);

        $editor = Livewire::actingAs($this->teacher)->test(EditExercise::class, ['exercise' => $this->exercise])
            ->assertSeeLivewire(PageImages::class)
            ->set('questions.0.passage_quote', 'Her class is small.')->call('save')
            ->assertHasErrors('questions.0.passage_quote');

        $editor->set('questions.0.passage_quote', "Lan's class is big. She likes it.")->call('save')->assertHasNoErrors();
        $this->assertSame('Lan’s class is big.  She likes it.', $this->exercise->questions()->sole()->passage_quote);
    }
}
