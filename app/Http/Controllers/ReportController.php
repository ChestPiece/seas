<?php

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\RiskLevel;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$type, $filters, $rows] = $this->report($request);
        $sections = $this->reports->sections($request->user())->get()->sortBy(fn ($s) => $s->label());
        $page = max(1, $request->integer('page', 1));

        return view('reports.index', [
            'type' => $type, 'filters' => $filters, 'columns' => ReportService::COLUMNS[$type],
            'rows' => (new LengthAwarePaginator($rows->forPage($page, self::PER_PAGE), $rows->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString(),
            'options' => [
                'semester' => $sections->pluck('semester.title', 'semester_id'),
                'course' => $sections->mapWithKeys(fn ($s) => [$s->course_id => $s->course->code.' '.$s->course->title]),
                'section' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->course->code.' '.$s->name.' ('.$s->semester->title.')']),
                'category' => collect(Category::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]),
                'risk' => collect(RiskLevel::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()]),
            ],
        ]);
    }

    public function export(Request $request, string $format)
    {
        [$type, , $rows] = $this->report($request);
        $columns = ReportService::COLUMNS[$type];
        $name = "seas-$type-report-".now()->format('Y-m-d').".$format";

        return match ($format) {
            'csv' => response()->streamDownload(fn () => $this->csv($columns, $rows), $name, ['Content-Type' => 'text/csv; charset=UTF-8']),
            'xlsx' => response()->streamDownload(fn () => $this->xlsx($columns, $rows), $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
            'pdf' => Pdf::loadView('reports.pdf', ['title' => ReportService::TYPES[$type].' engagement report', 'columns' => $columns, 'rows' => $rows])
                ->setPaper('a4', 'landscape')->download($name),
        };
    }

    private function report(Request $request): array
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ReportService::TYPES))],
            'semester' => ['nullable', 'integer'], 'course' => ['nullable', 'integer'], 'section' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::enum(Category::class)], 'risk' => ['nullable', Rule::enum(RiskLevel::class)],
            'student' => ['nullable', 'string', 'max:30'],
        ]);
        $type = $filters['type'] ?? 'section';
        unset($filters['type']);

        return [$type, $filters, $this->reports->rows($type, $filters, $request->user())];
    }

    private function csv(array $columns, Collection $rows): void
    {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8 names
        fputcsv($out, $columns, escape: '');
        foreach ($rows as $row) {
            // A leading quote stops Excel from running text such as "=1+1" as a formula.
            fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v, array_values($row)), escape: '');
        }
    }

    private function xlsx(array $columns, Collection $rows): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Report');
        foreach ([$columns, ...$rows->map(fn ($r) => array_values($r))] as $y => $line) {
            foreach ($line as $x => $value) {
                $sheet->setCellValueExplicit([$x + 1, $y + 1], $value, is_string($value) ? DataType::TYPE_STRING : ($value === null ? DataType::TYPE_NULL : DataType::TYPE_NUMERIC));
            }
        }
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        foreach (array_keys($columns) as $x) {
            $sheet->getColumnDimensionByColumn($x + 1)->setAutoSize(true);
        }
        (new Xlsx($book))->save('php://output');
    }
}
