<?php

namespace App\Livewire\Skills;

use App\Actions\Skills\AddExercisePageImages;
use App\Models\ExercisePageImage;
use App\Models\SkillExercise;
use App\Services\Uploads\TestFileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * AM-069: the pages of the original test beside the editor. The teacher adds them and chooses
 * which ones students may see.
 */
class PageImages extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $exerciseId;

    /** @var list<UploadedFile> */
    public array $files = [];

    public function mount(): void
    {
        $this->exercise();
    }

    public function add(TestFileStore $store, AddExercisePageImages $addPageImages): void
    {
        $exercise = $this->exercise();

        $this->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.CreateExercise::MAX_FILES],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.CreateExercise::MAX_FILE_KB],
        ], attributes: ['files' => __('skills.files'), 'files.*' => __('skills.files')]);

        $paths = [];

        try {
            foreach ($this->files as $file) {
                $paths[] = $store->store($file);
            }

            if ($addPageImages->handle($exercise, $paths) === 0) {
                $this->addError('files', __('skills.pages_full', ['max' => AddExercisePageImages::MAX_PAGES]));
            }
        } catch (RuntimeException|\InvalidArgumentException $e) {
            report($e);
            $this->addError('files', __('skills.pages_failed'));
        } finally {
            $store->delete($paths);
        }

        $this->files = [];
    }

    public function toggle(int $pageImageId): void
    {
        $page = $this->page($pageImageId);
        $page->update(['show_to_students' => ! $page->show_to_students]);
    }

    public function remove(int $pageImageId): void
    {
        $this->page($pageImageId)->delete();
    }

    public function render()
    {
        return view('livewire.skills.page-images', ['pages' => $this->exercise()->pageImages()->listed()->get()]);
    }

    private function page(int $pageImageId): ExercisePageImage
    {
        return $this->exercise()->pageImages()->listed()->findOrFail($pageImageId);
    }

    private function exercise(): SkillExercise
    {
        $exercise = SkillExercise::findOrFail($this->exerciseId);
        Gate::authorize('update', $exercise);

        return $exercise;
    }
}
