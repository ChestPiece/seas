<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case OnTime = 'on_time';
    case Late = 'late';
    case Missing = 'missing';
    case Resubmitted = 'resubmitted';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
