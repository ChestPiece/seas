<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\SubmissionStatus;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\LmsActivity;
use App\Models\Section;
use App\Models\Submission;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/** Validates and saves teacher data. File uploads and manual entry both come through here. */
class ImportService
{
    public const TYPES = [
        'attendance' => [
            'title' => 'Attendance', 'model' => Attendance::class, 'key' => 'class_date',
            'columns' => ['reg_no', 'class_date', 'status', 'remarks'],
        ],
        'marks' => [
            'title' => 'Marks', 'model' => AssessmentResult::class, 'key' => 'assessment_id',
            'columns' => ['reg_no', 'assessment', 'obtained_marks', 'attempted'],
        ],
        'lms' => [
            'title' => 'LMS Activity', 'model' => LmsActivity::class, 'key' => 'activity_date',
            'columns' => ['reg_no', 'activity_date', 'logins', 'lecture_views', 'study_minutes', 'activity_count', 'last_login_at'],
        ],
        'submissions' => [
            'title' => 'Submissions', 'model' => Submission::class, 'key' => 'assessment_id',
            'columns' => ['reg_no', 'assessment', 'status', 'submitted_at'],
        ],
    ];

    /** Columns that say which record a row is about. A row with nothing else filled in is skipped. */
    private const IDENTITY = ['reg_no', 'class_date', 'activity_date', 'assessment'];

    /** @param array<string, array<string, string>> $rows row name => column => text */
    public function import(string $type, Section $section, array $rows): ImportResult
    {
        $spec = self::TYPES[$type];
        $enrollments = $section->enrollments()->with('student')->get()->mapWithKeys(fn ($e) => [strtoupper($e->student->reg_no) => $e->id]);
        $assessments = $section->assessments->keyBy(fn ($a) => mb_strtolower($a->title));

        $good = $errors = [];
        foreach ($rows as $name => $row) {
            if (implode('', array_diff_key($row, array_flip(self::IDENTITY))) === '') {
                continue;
            }
            try {
                $enrollmentId = $enrollments[strtoupper($row['reg_no'])]
                    ?? throw new InvalidArgumentException("Student {$row['reg_no']} is not enrolled in this section.");
                $assessment = isset($row['assessment'])
                    ? $assessments[mb_strtolower($row['assessment'])] ?? throw new InvalidArgumentException("Assessment \"{$row['assessment']}\" does not exist in this section.")
                    : null;
                $data = ['enrollment_id' => $enrollmentId] + match ($type) {
                    'attendance' => $this->attendance($row, $section),
                    'marks' => $this->marks($row, $assessment),
                    'lms' => $this->lms($row, $section),
                    'submissions' => $this->submission($row, $assessment),
                };
                $good[$enrollmentId.'|'.$data[$spec['key']]] = $data;
            } catch (InvalidArgumentException $e) {
                $errors[] = [(string) $name, $e->getMessage()];
            }
        }

        DB::transaction(function () use ($good, $spec) {
            foreach (array_chunk(array_values($good), 500) as $chunk) {
                $spec['model']::upsert($chunk, ['enrollment_id', $spec['key']]);
            }
        });

        return new ImportResult(count($good), $errors);
    }

    private function attendance(array $row, Section $section): array
    {
        return [
            'class_date' => $this->day($row, 'class_date', $section),
            'status' => $this->choice($row, 'status', AttendanceStatus::class),
            'remarks' => mb_substr($row['remarks'], 0, 150) ?: null,
        ];
    }

    private function marks(array $row, Assessment $assessment): array
    {
        $attempted = match (strtolower($row['attempted'])) {
            '', 'yes', 'y', '1', 'true' => true,
            'no', 'n', '0', 'false' => false,
            default => throw new InvalidArgumentException('attempted must be yes or no.'),
        };
        $marks = $attempted ? $row['obtained_marks'] : '0';
        if (! is_numeric($marks) || $marks < 0 || $marks > $assessment->total_marks) {
            throw new InvalidArgumentException("obtained_marks must be a number from 0 to {$assessment->total_marks}.");
        }

        return ['assessment_id' => $assessment->id, 'obtained_marks' => round((float) $marks, 2), 'attempted' => $attempted];
    }

    private function lms(array $row, Section $section): array
    {
        $data = ['activity_date' => $this->day($row, 'activity_date', $section)];
        foreach (['logins' => 1000, 'lecture_views' => 1000, 'study_minutes' => 1440, 'activity_count' => 10000] as $column => $max) {
            $value = $row[$column] === '' ? '0' : $row[$column];
            if (! ctype_digit($value) || (int) $value > $max) {
                throw new InvalidArgumentException("$column must be a whole number from 0 to $max.");
            }
            $data[$column] = (int) $value;
        }

        return $data + ['last_login_at' => $this->moment($row, 'last_login_at')?->format('Y-m-d H:i:s')];
    }

    private function submission(array $row, Assessment $assessment): array
    {
        if ($assessment->type->value !== 'assignment') {
            throw new InvalidArgumentException("\"$assessment->title\" is not an assignment.");
        }
        $status = $this->choice($row, 'status', SubmissionStatus::class);

        return [
            'assessment_id' => $assessment->id,
            'status' => $status,
            'submitted_at' => $status === 'missing' ? null : $this->moment($row, 'submitted_at')?->format('Y-m-d H:i:s'),
        ];
    }

    private function choice(array $row, string $column, string $enum): string
    {
        $value = str_replace([' ', '-'], '_', strtolower($row[$column]));

        return $enum::tryFrom($value)?->value
            ?? throw new InvalidArgumentException("$column must be one of: ".implode(', ', array_column($enum::cases(), 'value')).'.');
    }

    private function day(array $row, string $column, Section $section): string
    {
        $date = $this->moment($row, $column) ?? throw new InvalidArgumentException("$column is empty.");
        if ($date->isFuture()) {
            throw new InvalidArgumentException("$column is in the future.");
        }
        if ($date->lt($section->semester->start_date) || $date->gt($section->semester->end_date)) {
            throw new InvalidArgumentException("$column is outside the semester dates.");
        }

        return $date->toDateString();
    }

    private function moment(array $row, string $column): ?CarbonImmutable
    {
        $text = $row[$column];
        if ($text === '') {
            return null;
        }
        if (is_numeric($text) && $text > 36526 && $text < 73051) { // Excel date numbers for 2000 to 2099
            return CarbonImmutable::parse(ExcelDate::excelToDateTimeObject((float) $text)->format('Y-m-d H:i:s'));
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $day) {
            foreach (['', ' H:i', ' H:i:s', '\TH:i'] as $time) {
                $date = \DateTimeImmutable::createFromFormat('!'.$day.$time, $text);
                // getLastErrors() is false when clean, so 31/02 and similar overflow dates are refused.
                if ($date && ! \DateTimeImmutable::getLastErrors() && (int) $date->format('Y') >= 2000) {
                    return CarbonImmutable::parse($date->format('Y-m-d H:i:s'));
                }
            }
        }
        throw new InvalidArgumentException("$column \"$text\" is not a valid date. Use YYYY-MM-DD.");
    }
}
