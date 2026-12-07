<?php

namespace App\Livewire\Achievements;

use App\Actions\Progress\CalculateLearningStreak;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * AM-055: a student's profile as classmates see it: their companion, learning streak, badges and
 * the three they pinned. Never a mark or anything they wrote. Badges the student hid from the
 * class feed, or a teacher hid, are shown only to the student and to staff.
 */
class Profile extends Component
{
    #[Locked]
    public int $studentId;

    public function mount(User $user): void
    {
        Gate::authorize('viewProfile', $user);

        $this->studentId = $user->id;
    }

    public function render(CalculateLearningStreak $calculateStreak)
    {
        $viewer = auth()->user();
        $student = User::query()->findOrFail($this->studentId);
        $seesAll = $viewer->is($student) || $viewer->role->canTeach();

        $badges = $student->achievements()
            ->when(! $seesAll, fn ($q) => $q->where('hidden_by_student', false)->where('hidden_by_teacher', false))
            ->with('awarder:id,name')
            ->latest('earned_at')
            ->get();

        return view('livewire.achievements.profile', [
            'student' => $student,
            'own' => $viewer->is($student),
            'streak' => $calculateStreak->handle($student),
            'pinned' => $badges->whereNotNull('pinned_at')->sortBy('pinned_at')->values(),
            'badges' => $badges,
        ])->title(__('achievements.profile_title', ['name' => $student->name]));
    }
}
