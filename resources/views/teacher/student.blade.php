@extends('layouts.app')
@section('title', $enrollment->student->user->name)
@section('content')
<p class="mb-0"><b>{{ $enrollment->student->reg_no }}</b>, {{ $enrollment->section->label() }}. Attendance {{ $attendance === null ? '-' : "$attendance%" }}, last login {{ $lastLogin?->format('d/m/Y') ?? 'never' }}.
    <a href="{{ route('teacher.dashboard', ['section' => $enrollment->section_id]) }}">Back to dashboard</a></p>
<div class="row g-3">@include('_score')</div>
<div class="card"><div class="card-body"><h2>Suggestions sent to the student</h2>@include('_suggestions')</div></div>
<div class="card"><div class="card-body pb-2"><h2 class="mb-0">Assessment Summary</h2></div>@include('_assessments')</div>
<div class="row g-3">
    <div class="col-lg-6">@include('_chart', ['title' => 'Attendance per Week (%)', 'type' => 'line', 'data' => $attendanceTrend, 'max' => 100])</div>
    <div class="col-lg-6">@include('_chart', ['title' => 'LMS Logins per Week', 'type' => 'line', 'data' => $logins])</div>
</div>
@endsection
