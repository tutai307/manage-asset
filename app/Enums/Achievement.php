<?php

namespace App\Enums;

/**
 * Every badge a student can earn. A badge is earned when its metric (counted by
 * App\Actions\Achievements\MeasureAchievements) reaches its target, and is never taken back.
 * The teacher badge is the only one given by a person, with a preset reason.
 */
enum Achievement: string
{
    // Learning streak: the longest run of consecutive learning days, ever.
    case Streak3 = 'streak_3';
    case Streak7 = 'streak_7';
    case Streak14 = 'streak_14';
    case Streak30 = 'streak_30';

    // Words marked as known on the flashcards, and the flashcard games.
    case Words50 = 'words_50';
    case Words150 = 'words_150';
    case Words400 = 'words_400';
    case Words1000 = 'words_1000';
    case ThreeStars = 'three_stars';
    case Lightning = 'lightning';

    // Role-play calls with at least one student message.
    case FirstCall = 'first_call';
    case Calls10 = 'calls_10';
    case Calls30 = 'calls_30';
    case Calls100 = 'calls_100';
    case PerfectCall = 'perfect_call';

    // Listening, reading and writing exercises.
    case ListeningAce = 'listening_ace';
    case ReadingAce = 'reading_ace';
    case WritingAce = 'writing_ace';

    // Improvement and finishing work, so that effort counts, not only strong marks.
    case SelfBeat = 'self_beat';
    case UnitClear = 'unit_clear';
    case OnTime = 'on_time';

    // Cheering classmates on, and being cheered.
    case Cheerleader = 'cheerleader';
    case Loved = 'loved';

    // Ten calls with one companion.
    case BuddyMiu = 'buddy_miu';
    case BuddyRobo = 'buddy_robo';
    case BuddyDino = 'buddy_dino';
    case BuddyOli = 'buddy_oli';

    // Shown only as a question mark until earned.
    case Comeback = 'comeback';
    case AllRounder = 'all_rounder';
    case WeekendWarrior = 'weekend_warrior';

    // Given by a teacher with a preset reason (App\Enums\AwardReason).
    case TeacherAward = 'teacher_award';

    public function name(): string
    {
        return __("achievements.badge.{$this->value}.name");
    }

    /**
     * How to earn it, shown in the collection and in the pop-up.
     */
    public function how(): string
    {
        return __("achievements.badge.{$this->value}.how");
    }

    /**
     * What the companion says in the pop-up: learning content, so always English.
     */
    public function cheer(): string
    {
        return __("achievement_lines.badge.{$this->value}", [], 'en');
    }

    public function group(): AchievementGroup
    {
        return match ($this) {
            self::Streak3, self::Streak7, self::Streak14, self::Streak30 => AchievementGroup::Streak,
            self::Words50, self::Words150, self::Words400, self::Words1000, self::ThreeStars, self::Lightning => AchievementGroup::Words,
            self::FirstCall, self::Calls10, self::Calls30, self::Calls100, self::PerfectCall => AchievementGroup::Speaking,
            self::ListeningAce, self::ReadingAce, self::WritingAce => AchievementGroup::Skills,
            self::SelfBeat, self::UnitClear, self::OnTime => AchievementGroup::Effort,
            self::Cheerleader, self::Loved => AchievementGroup::Friends,
            self::BuddyMiu, self::BuddyRobo, self::BuddyDino, self::BuddyOli => AchievementGroup::Companion,
            self::Comeback, self::AllRounder, self::WeekendWarrior => AchievementGroup::Secret,
            self::TeacherAward => AchievementGroup::Teacher,
        };
    }

    public function tier(): AchievementTier
    {
        return match ($this) {
            self::Streak3, self::Words50, self::FirstCall, self::Lightning, self::UnitClear,
            self::Cheerleader, self::WeekendWarrior => AchievementTier::Bronze,
            self::Streak7, self::Words150, self::Calls10, self::ThreeStars, self::SelfBeat, self::OnTime,
            self::Loved, self::BuddyMiu, self::BuddyRobo, self::BuddyDino, self::BuddyOli,
            self::AllRounder => AchievementTier::Silver,
            self::Streak14, self::Words400, self::Calls30, self::PerfectCall, self::ListeningAce,
            self::ReadingAce, self::WritingAce, self::Comeback, self::TeacherAward => AchievementTier::Gold,
            self::Streak30, self::Words1000, self::Calls100 => AchievementTier::Diamond,
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Streak3 => '🌱',
            self::Streak7 => '🔥',
            self::Streak14 => '☄️',
            self::Streak30 => '🌋',
            self::Words50 => '🐣',
            self::Words150 => '📚',
            self::Words400 => '🧠',
            self::Words1000 => '🐉',
            self::ThreeStars => '🌟',
            self::Lightning => '⚡',
            self::FirstCall => '📞',
            self::Calls10 => '🎙️',
            self::Calls30 => '🎤',
            self::Calls100 => '👑',
            self::PerfectCall => '💎',
            self::ListeningAce => '🎧',
            self::ReadingAce => '🔍',
            self::WritingAce => '✍️',
            self::SelfBeat => '🚀',
            self::UnitClear => '🏁',
            self::OnTime => '⏰',
            self::Cheerleader => '📣',
            self::Loved => '💖',
            self::BuddyMiu => '🐱',
            self::BuddyRobo => '🤖',
            self::BuddyDino => '🦖',
            self::BuddyOli => '🦉',
            self::Comeback => '🦸',
            self::AllRounder => '🎯',
            self::WeekendWarrior => '🛡️',
            self::TeacherAward => '🏅',
        };
    }

    /**
     * The metric this badge is measured on, and the value that earns it. Null for the teacher badge.
     *
     * @return array{0: string, 1: int}|null
     */
    public function goal(): ?array
    {
        return match ($this) {
            self::Streak3 => ['longest_streak', 3],
            self::Streak7 => ['longest_streak', 7],
            self::Streak14 => ['longest_streak', 14],
            self::Streak30 => ['longest_streak', 30],
            self::Words50 => ['known_words', 50],
            self::Words150 => ['known_words', 150],
            self::Words400 => ['known_words', 400],
            self::Words1000 => ['known_words', 1000],
            self::ThreeStars => ['three_star_units', 5],
            self::Lightning => ['fast_match', 1],
            self::FirstCall => ['calls', 1],
            self::Calls10 => ['calls', 10],
            self::Calls30 => ['calls', 30],
            self::Calls100 => ['calls', 100],
            self::PerfectCall => ['perfect_call', 1],
            self::ListeningAce => ['listening_aces', 5],
            self::ReadingAce => ['reading_aces', 5],
            self::WritingAce => ['writing_aces', 5],
            self::SelfBeat => ['self_beat', 1],
            self::UnitClear => ['units_done', 1],
            self::OnTime => ['on_time', 5],
            self::Cheerleader => ['cheers_given', 10],
            self::Loved => ['cheers_received', 20],
            self::BuddyMiu => ['calls_miu', 10],
            self::BuddyRobo => ['calls_robo', 10],
            self::BuddyDino => ['calls_dino', 10],
            self::BuddyOli => ['calls_oli', 10],
            self::Comeback => ['comeback', 1],
            self::AllRounder => ['all_rounder', 1],
            self::WeekendWarrior => ['weekend', 1],
            self::TeacherAward => null,
        };
    }

    public function isSecret(): bool
    {
        return $this->group() === AchievementGroup::Secret;
    }

    /**
     * Badges with a yes-or-no goal show no progress bar.
     */
    public function showsProgress(): bool
    {
        return ($this->goal()[1] ?? 1) > 1;
    }

    /**
     * @return list<self> every badge a student earns by practising
     */
    public static function earnable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $badge) => $badge->goal() !== null));
    }
}
