<?php

namespace App\Livewire\Achievements;

use App\Actions\Achievements\CheerAchievement;
use App\Enums\CheerMessage;
use App\Enums\CheerReaction;
use App\Enums\UserRole;
use App\Models\AchievementCheer;
use App\Models\Classroom;
use App\Models\UserAchievement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AM-054 / AM-056: the class feed of new badges. A student sees their classmates' badges and
 * congratulates them with an emoji or a preset cheer, never free text; the congratulations they
 * received and have not seen yet are listed on top. Staff open one class's feed, where they can
 * hide a post and turn congratulations off for the class.
 */
class Feed extends Component
{
    use WithPagination;

    public const PER_PAGE = 15;

    /** Set when staff open one class's feed; null for a student's own classes. */
    #[Locked]
    public ?int $classroomId = null;

    /** The student's previous visit: congratulations newer than this are listed as new. */
    #[Locked]
    public ?string $inboxSince = null;

    public function mount(?Classroom $classroom = null): void
    {
        $user = auth()->user();

        if ($classroom?->exists) {
            Gate::authorize('view', $classroom);
            $this->classroomId = $classroom->id;

            return;
        }

        abort_if($user->role->canTeach(), 404);

        $this->inboxSince = $user->cheers_seen_at?->toDateTimeString();
        $user->update(['cheers_seen_at' => now()]);
    }

    public function react(int $id, string $value, CheerAchievement $cheer): void
    {
        $this->congratulate($id, CheerReaction::tryFrom($value), $cheer);
    }

    public function cheer(int $id, string $value, CheerAchievement $cheer): void
    {
        $this->congratulate($id, CheerMessage::tryFrom($value), $cheer);
    }

    /**
     * Staff: hide a post from the class feed, or show it again.
     */
    public function moderate(int $id): void
    {
        $post = UserAchievement::query()->findOrFail($id);
        Gate::authorize('moderate', $post);

        $post->update(['hidden_by_teacher' => ! $post->hidden_by_teacher]);

        $this->dispatch('notify', message: __($post->hidden_by_teacher ? 'achievements.feed_post_hidden' : 'achievements.feed_post_shown'), type: 'success');
    }

    /**
     * Staff: turn classmates' reactions and cheers on or off for the class.
     */
    public function toggleCheers(): void
    {
        $classroom = Classroom::query()->findOrFail($this->classroomId);
        Gate::authorize('view', $classroom);

        $classroom->update(['cheers_enabled' => ! $classroom->cheers_enabled]);

        $this->dispatch('notify', message: __($classroom->cheers_enabled ? 'achievements.feed_cheers_on' : 'achievements.feed_cheers_off'), type: 'success');
    }

    public function render()
    {
        $user = auth()->user();
        $classroom = $this->classroomId ? Classroom::query()->withArchived()->find($this->classroomId) : null;
        $classrooms = $classroom ? collect([$classroom]) : $user->classrooms()->orderBy('classrooms.name')->get();

        $members = DB::table('classroom_user')
            ->join('users', 'users.id', '=', 'classroom_user.user_id')
            ->whereIn('classroom_user.classroom_id', $classrooms->pluck('id'))
            ->where('users.role', UserRole::Student->value)
            ->select('classroom_user.user_id', 'classroom_user.classroom_id')
            ->get();

        $posts = UserAchievement::query()
            ->whereIn('user_id', $members->pluck('user_id')->unique())
            ->where('in_feed', true)
            ->where('hidden_by_student', false)
            ->when(! $classroom, fn ($q) => $q->where('hidden_by_teacher', false))
            ->with(['user:id,name,companion', 'awarder:id,name', 'cheers.user:id,name'])
            ->latest('earned_at')
            ->latest('id')
            ->paginate(self::PER_PAGE);

        // Classmates in a class where congratulations are on: the ones the student may cheer.
        $enabled = $classrooms->where('cheers_enabled', true)->pluck('id');
        $cheerable = $members->whereIn('classroom_id', $enabled)->pluck('user_id')->flip();

        return view('livewire.achievements.feed', [
            'classroom' => $classroom,
            'classrooms' => $classrooms,
            'posts' => $posts,
            'cheerable' => $classroom ? collect() : $cheerable,
            'inbox' => $classroom ? collect() : $this->inbox($user->id),
        ])->title(__('achievements.feed_title'));
    }

    /**
     * Congratulations the student received since their previous visit.
     *
     * @return Collection<int, AchievementCheer>
     */
    private function inbox(int $userId): Collection
    {
        return AchievementCheer::query()
            ->whereHas('achievement', fn ($q) => $q->where('user_id', $userId))
            ->where('user_id', '!=', $userId)
            ->when($this->inboxSince, fn ($q, $since) => $q->where('created_at', '>', $since))
            ->with(['user:id,name', 'achievement'])
            ->latest()
            ->limit(30)
            ->get();
    }

    private function congratulate(int $id, CheerReaction|CheerMessage|null $choice, CheerAchievement $cheer): void
    {
        abort_if($choice === null, 422);

        $post = UserAchievement::query()->findOrFail($id);
        Gate::authorize('cheer', $post);

        $cheer->handle(auth()->user(), $post, $choice);
    }
}
