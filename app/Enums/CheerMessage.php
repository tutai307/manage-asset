<?php

namespace App\Enums;

/**
 * The preset bilingual cheers a classmate can send on a badge: one per classmate per badge. There
 * is no free text, so nothing unkind can be written (discovery Session 29). The English sentence
 * is learning content and is always shown, whatever the interface language.
 */
enum CheerMessage: string
{
    case WellDone = 'well_done';
    case Amazing = 'amazing';
    case ProudOfYou = 'proud_of_you';
    case KeepItUp = 'keep_it_up';
    case YouRock = 'you_rock';
    case Superstar = 'superstar';
    case GreatJob = 'great_job';
    case SoCool = 'so_cool';
    case Inspiring = 'inspiring';
    case LetsGo = 'lets_go';

    public function english(): string
    {
        return __("achievements.cheer.{$this->value}", [], 'en');
    }

    public function vietnamese(): string
    {
        return __("achievements.cheer.{$this->value}", [], 'vi');
    }
}
