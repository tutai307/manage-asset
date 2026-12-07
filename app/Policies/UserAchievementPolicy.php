<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;
use App\Models\UserAchievement;

/**
 * Badges are shared with classmates, who are friends automatically, and with the staff of the
 * owner's classes (discovery Session 29).
 */
class UserAchievementPolicy
{
    /**
     * Pin a badge to the profile or hide it from the class feed: the student who owns it.
     */
    public function manage(User $user, UserAchievement $achievement): bool
    {
        return $user->id === $achievement->user_id;
    }

    /**
     * React or cheer: a classmate, on a post still in the feed, in a class where congratulations
     * are on.
     */
    public function cheer(User $user, UserAchievement $achievement): bool
    {
        if ($user->role->canTeach() || $user->id === $achievement->user_id) {
            return false;
        }

        $achievement->loadMissing('user');

        return $achievement->in_feed && ! $achievement->hidden_by_student && ! $achievement->hidden_by_teacher
            && $user->classrooms()
                ->where('cheers_enabled', true)
                ->whereIn('classrooms.id', $achievement->user->classrooms()->select('classrooms.id'))
                ->exists();
    }

    /**
     * Hide a post from the class feed or show it again: staff of one of the owner's classes.
     */
    public function moderate(User $user, UserAchievement $achievement): bool
    {
        if (! $user->role->canTeach()) {
            return false;
        }

        return $user->role->seesEverything()
            || Classroom::query()
                ->visibleTo($user)
                ->whereHas('students', fn ($q) => $q->where('users.id', $achievement->user_id))
                ->exists();
    }
}
