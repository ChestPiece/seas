<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class SpreadsheetReader
{
    private const MAX_ROWS = 20000;

    /**
     * Reads a CSV or XLSX file whose first row holds the column names.
     *
     * @param  string[]  $columns  names that must be present
     * @return array<string, array<string, string>> "Row 2" => [column => text]
     */
    public static function rows(UploadedFile $file, array $columns): array
    {
        try {
            $lines = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? self::xlsx($file) : self::csv($file);
        } catch (\Throwable) {
            self::fail('The file could not be read. Save it again as CSV or XLSX.');
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $lines[0] ?? []);
        if ($missing = array_diff($columns, $header)) {
            self::fail('Missing columns: '.implode(', ', $missing).'. Download the template to see the right format.');
        }
        if (count($lines) > self::MAX_ROWS) {
            self::fail('The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.');
        }

        $rows = [];
        foreach (array_slice($lines, 1, null, true) as $i => $line) {
            $line = array_map(fn ($v) => trim((string) $v), $line);
            if (implode('', $line) === '') {
                continue;
            }
            foreach ($columns as $column) {
                $rows['Row '.($i + 1)][$column] = $line[array_search($column, $header, true)] ?? '';
            }
        }

        return $rows;
    }

    private static function csv(UploadedFile $file): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $file->get());
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        // Excel writes ";" instead of "," in some regions.
        $first = strtok($text, "\n");
        $separator = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);
        $lines = [];
        while (($line = fgetcsv($handle, null, $separator, '"', '')) !== false) {
            $lines[] = $line;
        }

        return $lines;
    }

    private static function xlsx(UploadedFile $file): array
    {
        $reader = new Xlsx;
        $reader->setReadDataOnly(true);

        return $reader->load($file->getRealPath())->getActiveSheet()->toArray(null, false, false);
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
