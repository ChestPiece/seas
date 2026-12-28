@extends('layouts.app')
@section('title', 'Teacher Dashboard')
@section('content')
@if (! $section)
    <div class="card"><div class="card-body">You have no sections yet. The administrator assigns them.</div></div>
@else
<div class="d-flex flex-wrap gap-2 align-items-center">
    <form class="me-auto mw-100">@include('teacher._section')</form>
    @include('teacher._run')
</div>
<div class="row g-3">
    @foreach (['Total Students' => $total, 'Average Engagement Score' => $averageScore ?? '-', 'Average Attendance' => $averageAttendance === null ? '-' : "$averageAttendance%", 'At Risk Students' => $categories['at_risk']] as $label => $value)
        <div class="col-6 col-xl-3"><div class="card kpi h-100"><div class="card-body"><div class="l">{{ $label }}</div><div class="v" @if ($loop->last) style="color:#b91c1c" @endif>{{ $value }}</div></div></div></div>
    @endforeach
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-body">
        <h2>Engagement Categories</h2>
        @if (array_sum($categories))
            @php $cases = App\Enums\Category::cases(); @endphp
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div style="width:170px;height:170px"><canvas role="img" aria-label="Students per category, listed beside the chart" data-chart="doughnut" data-name="Students"
                    data-labels="{{ json_encode(array_map(fn ($c) => $c->label(), $cases)) }}" data-values="{{ json_encode(array_values($categories)) }}" data-colors="{{ json_encode(array_map(fn ($c) => $c->color(), $cases)) }}"></canvas></div>
                <div class="flex-grow-1">@foreach ($cases as $c)<div class="d-flex align-items-center gap-2 my-2"><i style="width:12px;height:12px;border-radius:3px;background:{{ $c->color() }}"></i>{{ $c->label() }}<b class="ms-auto">{{ $categories[$c->value] }}</b></div>@endforeach</div>
            </div>
            <div class="small text-secondary mt-2">Last analysis {{ $calculatedAt->format('d/m/Y H:i') }}</div>
        @else
            <p class="text-secondary mb-0">No analysis yet. Enter or upload data, then run the engagement analysis.</p>
        @endif
    </div></div></div>
    <div class="col-lg-7">@include('_chart', ['title' => 'Weekly LMS Logins (Section Average)', 'type' => 'line', 'data' => $logins])</div>
    <div class="col-lg-6">@include('_chart', ['title' => 'Weekly Attendance (%)', 'type' => 'line', 'data' => $attendanceTrend, 'max' => 100])</div>
    <div class="col-lg-6">@include('_chart', ['title' => 'Average Marks per Assessment (%)', 'type' => 'bar', 'data' => $marks, 'max' => 100])</div>
</div>
<div class="card"><div class="card-body pb-2"><h2 class="mb-0">Risk Alerts ({{ $alerts->count() }})</h2></div><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Student ID</th><th>Name</th><th>Score</th><th>Attendance</th><th>Missing Assignments</th><th>Category</th><th>Risk</th><th><span class="visually-hidden">Open</span></th></tr></thead>
    <tbody>
    @forelse ($alerts as $e)
        <tr><td>{{ $e->student->reg_no }}</td><td>{{ $e->student->user->name }}</td><td><b>{{ $e->latestScore->score }}</b></td>
            <td>{{ isset($e->latestScore->indicators['attendance']) ? round($e->latestScore->indicators['attendance']).'%' : '-' }}</td><td>{{ $missing[$e->id] }}</td>
            <td><span class="tag {{ $e->latestScore->category->badge() }}">{{ $e->latestScore->category->label() }}</span></td><td>{{ $e->latestScore->risk_level->label() }}</td>
            <td><a href="{{ route('teacher.student', $e) }}">View<span class="visually-hidden"> {{ $e->student->user->name }}</span></a></td></tr>
    @empty
        <tr><td colspan="8" class="text-secondary">No weak students found.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="card"><div class="card-body"><h2>Inactive Students ({{ $inactive->count() }})</h2>
    <p class="text-secondary">No LMS login in the last {{ config('seas.inactive_days') }} days of recorded activity.</p>
    <ul class="mb-0">@foreach ($inactive as $e)<li><a href="{{ route('teacher.student', $e) }}">{{ $e->student->reg_no }} {{ $e->student->user->name }}</a>, last login {{ isset($lastLogins[$e->id]) ? $lastLogins[$e->id]->format('d/m/Y') : 'never' }}</li>@endforeach</ul>
</div></div>
@endif
@endsection
