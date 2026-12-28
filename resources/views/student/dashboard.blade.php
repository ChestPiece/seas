@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('content')
<form>@include('teacher._section')</form>
<div class="row g-3">@include('_score')</div>
<div class="row g-3">
    <div class="col-xl-6"><div class="card h-100"><div class="card-body pb-2"><h2 class="mb-0">Assessment Summary</h2></div>@include('_assessments')</div></div>
    <div class="col-xl-6"><div class="card h-100"><div class="card-body"><h2>Improvement Suggestions</h2>@include('_suggestions', ['canRead' => true])</div></div></div>
    <div class="col-lg-4">@include('_chart', ['title' => 'My Attendance per Week (%)', 'type' => 'line', 'data' => $attendanceTrend, 'max' => 100])</div>
    <div class="col-lg-4">@include('_chart', ['title' => 'My LMS Logins per Week', 'type' => 'line', 'data' => $logins])</div>
    <div class="col-lg-4">@include('_chart', ['title' => 'My Marks (%)', 'type' => 'bar', 'data' => $marks, 'max' => 100])</div>
</div>
@endsection
