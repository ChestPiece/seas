@extends('layouts.app')
@section('title', 'My Courses')
@section('content')
@if ($enrollments->isEmpty())
    <div class="card"><div class="card-body">You are not enrolled in any section yet. Contact the administrator.</div></div>
@else
<div class="card"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Course</th><th>Section</th><th>Semester</th><th>Teacher</th><th>Score</th><th>Category</th></tr></thead>
    <tbody>@foreach ($enrollments as $e)
        <tr><td><a href="{{ route('student.dashboard', ['section' => $e->section_id]) }}">{{ $e->section->course->code }} {{ $e->section->course->title }}</a></td><td>{{ $e->section->name }}</td><td>{{ $e->section->semester->title }}</td><td>{{ $e->section->teacher->user->name }}</td>
            <td>{{ $e->latestScore?->score ?? '-' }}</td><td>@if ($e->latestScore)<span class="tag {{ $e->latestScore->category->badge() }}">{{ $e->latestScore->category->label() }}</span>@else No score yet @endif</td></tr>
    @endforeach</tbody></table></div></div>
@endif
@endsection
