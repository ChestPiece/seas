@extends('layouts.app')
@section('title', 'My Sections')
@section('content')
<div class="card"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Course</th><th>Section</th><th>Semester</th><th>Students</th><th>Assessments</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
    @forelse ($sections as $s)
        <tr><td>{{ $s->course->code }} {{ $s->course->title }}</td><td>{{ $s->name }}</td><td>{{ $s->semester->title }}</td><td>{{ $s->enrollments_count }}</td><td>{{ $s->assessments_count }}</td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.dashboard', ['section' => $s->id]) }}">Dashboard</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.assessments.index', $s) }}">Assessments</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('reports', ['section' => $s->id]) }}">All students</a></td></tr>
    @empty
        <tr><td colspan="6" class="text-secondary">You have no sections yet. The administrator assigns them.</td></tr>
    @endforelse
    </tbody></table></div></div>
@endsection
