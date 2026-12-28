@extends('layouts.app')
@section('title', 'Run Engagement Analysis')
@section('content')
@if ($section)
<div class="d-flex flex-wrap gap-2 align-items-center"><form class="mw-100">@include('teacher._section')</form>@include('teacher._run')</div>
<div class="card"><div class="card-body"><h2>Last runs</h2>
    @forelse ($runs as $run)<div>{{ \Carbon\Carbon::parse($run->calculated_at)->format('d/m/Y H:i') }}: {{ $run->students }} students, average score {{ round($run->average, 1) }}</div>
    @empty<p class="text-secondary mb-0">No analysis yet.</p>@endforelse
</div></div>
@else
<div class="card"><div class="card-body">You have no sections yet. The administrator assigns them.</div></div>
@endif
<div class="card"><div class="card-body"><h2>How the category is decided</h2>
    <p>Attendance, LMS activity, assignment behavior, marks and quiz attempts give a score from 0 to 100. A trained classifier then picks the category. If a student has no data for one of the five, the score range decides instead.</p>
    @if ($metrics)
        <p class="mb-0"><b>{{ ucfirst(str_replace('_', ' ', $metrics['chosen_model'])) }}</b>: {{ round($metrics['test_accuracy'] * 100, 1) }}% accuracy on {{ $metrics['test_records'] }} test records.
        The training data is synthetic, so this figure does not describe real students.</p>
    @else
        <p class="mb-0">The classifier is not trained yet (synthetic training data is built in). Run <code>python ml/train.py</code>. Until then the score range decides.</p>
    @endif
</div></div>
@endsection
