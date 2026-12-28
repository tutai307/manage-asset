<?php

namespace App\Livewire;

use App\Actions\Achievements\BuildBadgeStats;
use App\Actions\Daily\BuildDailyPath;
use App\Actions\Progress\BuildStreakRace;
use App\Actions\Progress\BuildStudentProgram;
use App\Actions\Progress\BuildTeachingStats;
use App\Actions\Progress\CalculateLearningStreak;
use App\Enums\Achievement;
use App\Enums\MessageRole;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\Mistake;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    /** Staff dashboard: narrow the statistics to one class; empty for every class. */
    #[Url(as: 'class')]
    public ?int $classroom = null;

    public function render(CalculateLearningStreak $calculateStreak)
    {
        $user = auth()->user();

        if ($user->can('viewAny', Classroom::class)) {
            return view('livewire.dashboard.teacher', $this->teacherData($user))
                ->title(__('nav.dashboard'));
        }

        return view('livewire.dashboard.student', $this->studentData($user, $calculateStreak, app(BuildStudentProgram::class)))
            ->title(__('nav.dashboard'));
    }

    private function studentData(User $student, CalculateLearningStreak $calculateStreak, BuildStudentProgram $buildProgram): array
    {
        $studentTurns = fn ($query) => $query->where('role', MessageRole::Student->value);
        $program = $buildProgram->handle($student);

        return [
            'streak' => $calculateStreak->handle($student),
            'race' => app(BuildStreakRace::class)->handle($student),
            // AM-053: the latest badges, a door to the collection.
            'latestBadges' => $student->achievements()->latest('earned_at')->latest('id')->limit(4)->get(),
            'badgeCount' => $student->achievements()->where('achievement', '!=', Achievement::TeacherAward->value)->count(),
            // AM-042: the Global Success programme comes first; topics are extra practice.
            'program' => $program,
            // AM-066: the short daily round, while it is switched on.
            'dailyDone' => config('features.daily_practice') ? app(BuildDailyPath::class)->finishedToday($student) : null,
            // AM-068: mistakes to try again today.
            'mistakesDue' => Mistake::query()->where('user_id', $student->id)->due()->count(),
            'stats' => [
                'units' => $program['doneCount'],
                'words' => $program['units']->sum('known'),
                'exercises' => $student->exerciseAttempts()->distinct()->count('skill_exercise_id'),
                'roleplays' => $student->conversations()->count(),
            ],
            // AM-028: what the teacher is waiting for, nearest due date first.
            'pendingAssignments' => Assignment::query()
                ->whereIn('classroom_id', $student->classrooms()->select('classrooms.id'))
                ->whereDoesntHave('exercise.attempts', fn ($q) => $q->where('user_id', $student->id))
                ->with('exercise:id,title_en,title_vi,skill')
                ->orderByRaw('case when due_at is null then 1 else 0 end')
                ->orderBy('due_at')
                ->limit(3)
                ->get(),
            'recentConversations' => $student->conversations()
                ->with('scenario.topic')
                ->withCount(['messages as student_turns' => $studentTurns])
                ->latest('updated_at')
                ->limit(3)
                ->get(),
            'suggestedTopics' => Topic::query()
                ->published()
                ->whereDoesntHave('roleplayScenarios.conversations', fn ($q) => $q->where('user_id', $student->id))
                ->withCount('sentencePatterns')
                ->orderBy('sort_order')
                ->limit(3)
                ->get(),
        ];
    }

    private function teacherData(User $teacher): array
    {
        $studentIds = DB::table('classroom_user')
            ->whereIn('classroom_id', Classroom::query()->visibleTo($teacher)->select('id'))
            ->select('user_id');

        return [
            'stats' => app(BuildTeachingStats::class)->handle($teacher, $this->classroom),
            'badgeStats' => app(BuildBadgeStats::class)->handle($teacher, $this->classroom),
            'recentActivity' => Conversation::query()
                ->whereIn('user_id', $studentIds)
                ->with(['user', 'scenario.topic'])
                ->withCount(['messages as student_turns' => fn ($q) => $q->where('role', MessageRole::Student->value)])
                ->latest('updated_at')
                ->limit(6)
                ->get(),
        ];
    }
}
