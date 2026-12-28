<?php

namespace App\Actions\Skills;

use App\Models\SkillExercise;
use App\Services\Uploads\TestFileStore;
use Illuminate\Support\Facades\DB;

class AddExercisePageImages
{
    /** Pages one exercise can hold. */
    public const MAX_PAGES = 20;

    public function __construct(private readonly TestFileStore $files) {}

    /**
     * Keep the pages of stored photos or PDFs as pictures. Hidden from students at first: a test
     * file often ends with its answer key.
     *
     * @param  list<string>  $paths  as returned by TestFileStore::store
     * @return int pages added
     */
    public function handle(SkillExercise $exercise, array $paths): int
    {
        $images = collect($paths)->flatMap(fn (string $path) => $this->files->pages($path));

        return DB::transaction(function () use ($exercise, $images) {
            $room = max(0, self::MAX_PAGES - $exercise->pageImages()->count());
            $last = (int) $exercise->pageImages()->max('number');

            foreach ($images->take($room)->values() as $index => $image) {
                $exercise->pageImages()->create(['number' => $last + $index + 1, 'image' => base64_encode($image)]);
            }

            return min($room, $images->count());
        });
    }
}
