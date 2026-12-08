<?php

namespace App\Enums;

/**
 * What a staff member does in one class (AM-043). Rights in a class come from the duty, not from
 * the account role: an English teacher teaches and manages the class, a homeroom teacher who does
 * not teach English only looks at the students' progress and scores.
 */
enum ClassDuty: string
{
    case EnglishTeacher = 'english_teacher';
    case Homeroom = 'homeroom';

    public function label(): string
    {
        return __("classrooms.duties.{$this->value}");
    }
}
