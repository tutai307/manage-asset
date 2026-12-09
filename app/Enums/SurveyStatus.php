<?php

namespace App\Enums;

enum SurveyStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return __("surveys.status.{$this->value}");
    }
}
