<?php

namespace App\Actions\Achievements;

use App\Enums\Achievement;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Facades\DB;

/**
 * AM-056: badges on the staff dashboard: how many the students of the viewer's classes earned, how
 * many students have one, and which badges are earned most.
 */
class BuildBadgeStats
{
    /** Badges listed in "earned most". */
    public const TOP = 6;

    /**
     * @return array{total: int, students: int, studentCount: int, week: int, top: list<array{badge: Achievement, count: int}>}
     */
    public function handle(User $viewer, ?int $classroomId = null): array
    {
        $classes = Classroom::query()->visibleTo($viewer)
            ->when($classroomId, fn ($q, $id) => $q->whereKey($id))
            ->select('id');

        $studentIds = DB::table('classroom_user')
            ->join('users', 'users.id', '=', 'classroom_user.user_id')
            ->whereIn('classroom_user.classroom_id', $classes)
            ->where('users.role', UserRole::Student->value)
            ->distinct()
            ->pluck('classroom_user.user_id');

        $badges = UserAchievement::query()->whereIn('user_id', $studentIds);

        return [
            'total' => (clone $badges)->count(),
            'students' => (clone $badges)->distinct()->count('user_id'),
            'studentCount' => $studentIds->count(),
            'week' => (clone $badges)->where('earned_at', '>=', now()->subDays(7))->count(),
            'top' => (clone $badges)
                ->selectRaw('achievement, count(distinct user_id) as holders')
                ->groupBy('achievement')
                ->orderByDesc('holders')
                ->orderBy('achievement')
                ->limit(self::TOP)
                ->get()
                ->map(fn ($row) => ['badge' => $row->achievement, 'count' => (int) $row->holders])
                ->all(),
        ];
    }
}
