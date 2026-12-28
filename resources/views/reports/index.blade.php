@extends('layouts.app')
@section('title', 'Engagement Reports')
@section('content')
@php
    $tags = collect(App\Enums\Category::cases())->mapWithKeys(fn ($c) => [$c->label() => $c->badge()]);
    $query = array_filter($filters) + ['type' => $type];
@endphp
<div class="card"><form class="card-body">
    <h2>Filters</h2>
    <div class="row g-2">
        <div class="col-6 col-lg-2"><label class="form-label" for="type">Report type</label><select class="form-select" id="type" name="type">@foreach (App\Services\ReportService::TYPES as $k => $l)<option value="{{ $k }}" @selected($k === $type)>{{ $l }}</option>@endforeach</select></div>
        @foreach (['semester' => 'Semester', 'course' => 'Course', 'section' => 'Section', 'category' => 'Category', 'risk' => 'Risk level'] as $name => $label)
            <div class="col-6 col-lg-2"><label class="form-label" for="{{ $name }}">{{ $label }}</label><select class="form-select" id="{{ $name }}" name="{{ $name }}"><option value="">All</option>
                @foreach ($options[$name] as $k => $l)<option value="{{ $k }}" @selected((string) $k === (string) ($filters[$name] ?? ''))>{{ $l }}</option>@endforeach</select></div>
        @endforeach
        <div class="col-6 col-lg-2"><label class="form-label" for="student">Student ID</label><input class="form-control" id="student" name="student" value="{{ $filters['student'] ?? '' }}" maxlength="30"></div>
        <div class="col-12 col-lg-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Apply</button><a class="btn btn-outline-primary" href="{{ route('reports', ['type' => $type]) }}">Clear</a></div>
    </div>
</form></div>
<div class="card">
    <div class="card-body pb-2 d-flex flex-wrap gap-2 align-items-center"><h2 class="mb-0 me-auto">{{ App\Services\ReportService::TYPES[$type] }} report ({{ $rows->total() }} rows)</h2>
        @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $format => $label)<a class="btn btn-outline-primary" href="{{ route('reports.export', ['format' => $format] + $query) }}">Export {{ $label }}</a>@endforeach</div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
        @forelse ($rows as $row)<tr>@foreach ($row as $c => $v)<td>@if ($c === 'Category' && isset($tags[$v]))<span class="tag {{ $tags[$v] }}">{{ $v }}</span>@else{{ $v ?? '-' }}@endif</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($columns) }}" class="text-secondary">No records match these filters.</td></tr>@endforelse
    </tbody></table></div>
</div>
{{ $rows->links() }}
@endsection
