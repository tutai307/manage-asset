<?php

namespace App\Http\Controllers;

use App\Models\ExercisePageImage;
use App\Models\SkillExercise;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ExercisePageImageController extends Controller
{
    /**
     * Show one page of the original test: any page to whoever may edit the exercise, and the pages
     * chosen for students to whoever may open it.
     */
    public function __invoke(SkillExercise $exercise, ExercisePageImage $pageImage): Response
    {
        if (Gate::denies('update', $exercise)) {
            Gate::authorize('view', $exercise);
            abort_unless($pageImage->show_to_students, 404);
        }

        return response(base64_decode($pageImage->image), headers: [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
