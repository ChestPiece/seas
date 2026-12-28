<?php

namespace App\Enums;

enum RiskLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public static function fromScore(float $score, Category $category): self
    {
        return match (true) {
            $score < 35, $category === Category::AtRisk => self::High,
            $score < 60 => self::Medium,
            default => self::Low,
        };
    }
}
