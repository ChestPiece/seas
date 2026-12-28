<?php

namespace App\Services;

class RecommendationService
{
    /**
     * Turns weak indicators into suggestions.
     *
     * @param  array  $raw  counts sent to Python, plus 'open_quizzes' and 'missing_tasks' (titles)
     * @param  array<string, float|null>  $indicators
     * @return array<int, array{message: string, priority: string}>
     */
    public function for(array $raw, array $indicators): array
    {
        $out = [];
        $add = function (string $message, ?float $value) use (&$out) {
            $out[] = ['message' => mb_substr($message, 0, 255), 'priority' => $value < 40 ? 'high' : ($value < 60 ? 'medium' : 'low')];
        };

        if (($indicators['attendance'] ?? 100) < 80) {
            $add("Improve attendance. You attended {$raw['attended']} of {$raw['classes']} classes; aim for 80% or more.", $indicators['attendance']);
        }
        foreach ($raw['missing_tasks'] as $title) {
            $add("Submit $title. It is recorded as missing.", $indicators['assignments']);
        }
        foreach ($raw['open_quizzes'] as $title) {
            $add("Attempt $title. No attempt is recorded.", $indicators['quizzes']);
        }
        $target = self::lectureTarget();
        if ($raw['weeks'] && $raw['lecture_views'] < $target * $raw['weeks']) {
            $average = round($raw['lecture_views'] / $raw['weeks'], 1);
            $add("Watch pending lectures. You view about $average lectures a week; the target is $target.", 100 * $average / $target);
        }
        if (($indicators['marks'] ?? 100) < 50) {
            $add('Revise weak topics and contact the teacher. Total marks are below 50%.', $indicators['marks']);
        }

        return $out;
    }

    private static function lectureTarget(): int
    {
        static $target;

        return $target ??= json_decode(file_get_contents(base_path('ml/config.json')), true)['weekly_targets']['lecture_views'];
    }
}
