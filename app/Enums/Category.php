<?php

namespace App\Enums;

enum Category: string
{
    case HighlyEngaged = 'highly_engaged';
    case ModeratelyEngaged = 'moderately_engaged';
    case LowEngaged = 'low_engaged';
    case AtRisk = 'at_risk';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** Score bands from section 2.3 of the proposal. */
    public static function fromScore(float $score): self
    {
        return match (true) {
            $score >= 75 => self::HighlyEngaged,
            $score >= 50 => self::ModeratelyEngaged,
            $score >= 35 => self::LowEngaged,
            default => self::AtRisk,
        };
    }

    public function badge(): string
    {
        return ['highly_engaged' => 'hi', 'moderately_engaged' => 'mo', 'low_engaged' => 'lo', 'at_risk' => 'ri'][$this->value];
    }

    public function color(): string
    {
        return ['highly_engaged' => '#16a34a', 'moderately_engaged' => '#2f6fd1', 'low_engaged' => '#f59e0b', 'at_risk' => '#dc2626'][$this->value];
    }
}
