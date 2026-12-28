@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<div class="row g-3">
    @foreach ($counts as $resource => $count)
        <div class="col-6 col-xl-3"><div class="card kpi h-100"><div class="card-body">
            <div class="l">{{ ucfirst($resource) }}</div><div class="v">{{ $count }}</div>
            <a href="{{ route('admin.resource.index', $resource) }}">Manage {{ $resource }}</a>
        </div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-body">
    <h2>Set up a semester</h2>
    <ol class="mb-0">
        <li>Add the <a href="{{ route('admin.resource.index', 'semesters') }}">semester</a> and the <a href="{{ route('admin.resource.index', 'courses') }}">courses</a>.</li>
        <li>Add <a href="{{ route('admin.resource.index', 'teachers') }}">teachers</a> and <a href="{{ route('admin.resource.index', 'students') }}">students</a>.</li>
        <li>Create a <a href="{{ route('admin.resource.index', 'sections') }}">section</a>, then open its Students page to enroll students.</li>
    </ol>
</div></div>
@endsection
