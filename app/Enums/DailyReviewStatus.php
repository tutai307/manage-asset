<?php

namespace App\Enums;

enum DailyReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __("daily.review.status.{$this->value}");
    }
}
