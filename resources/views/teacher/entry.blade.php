@extends('layouts.app')
@section('title', $spec['title'])
@section('content')
@if (! $section)
    <div class="card"><div class="card-body">You have no sections yet. The administrator assigns them.</div></div>
@else
@php $byAssessment = in_array($type, ['marks', 'submissions']); @endphp
@if ($result = session('import'))
    <div class="alert {{ $result['errors'] ? 'alert-warning' : 'alert-success' }} mb-0" role="status">
        <b>{{ $result['saved'] }} rows saved.</b>
        @if ($result['errors'])
            {{ count($result['errors']) }} rows were not saved. Correct them and upload again.
            <ul class="mb-0">@foreach (array_slice($result['errors'], 0, 100) as [$row, $message])<li>{{ $row }}: {{ $message }}</li>@endforeach</ul>
            @if (count($result['errors']) > 100)<div>Only the first 100 are listed.</div>@endif
        @endif
    </div>
@endif
<form class="d-flex flex-wrap gap-2 align-items-center">
    @include('teacher._section')
    @if ($byAssessment)
        <label class="visually-hidden" for="assessment">Assessment</label>
        <select class="form-select w-auto" id="assessment" name="assessment" onchange="this.form.submit()">
            @foreach ($assessments as $a)<option value="{{ $a->id }}" @selected($a->id === $assessment->id)>{{ $a->title }} (out of {{ $a->total_marks }})</option>@endforeach
        </select>
        <a href="{{ route('teacher.assessments.index', $section) }}">Manage assessments</a>
    @else
        <label class="visually-hidden" for="date">Date</label>
        <input class="form-control w-auto" type="date" id="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()">
    @endif
</form>
<div class="card"><form class="card-body d-flex flex-wrap gap-3 align-items-end" method="post" enctype="multipart/form-data" action="{{ route('teacher.import', [$section, $type]) }}">
    @csrf
    <div><label class="form-label fw-semibold" for="file">Upload a CSV or Excel file</label><input class="form-control" type="file" id="file" name="file" accept=".csv,.xlsx" required></div>
    <button class="btn btn-primary">Upload</button>
    <a class="btn btn-outline-primary" href="{{ route('teacher.template', [$section, $type]) }}">Download template</a>
    <span class="text-secondary w-100">Columns: {{ implode(', ', $spec['columns']) }}. A repeated upload updates the same records.</span>
</form></div>
@if ($byAssessment && ! $assessment)
    <div class="card"><div class="card-body">No {{ $type === 'submissions' ? 'assignments' : 'assessments' }} yet. <a href="{{ route('teacher.assessments.index', $section) }}">Add one first.</a></div></div>
@else
<form class="card" method="post" action="{{ route('teacher.entry.store', [$section, $type]) }}">
    @csrf
    <input type="hidden" name="{{ $byAssessment ? 'assessment' : 'date' }}" value="{{ $byAssessment ? $assessment->id : $date }}">
    <div class="card-body pb-2"><h2 class="mb-0">Enter by hand for {{ $byAssessment ? $assessment->title : \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h2></div>
    @php
        $selects = ['attendance' => ['status' => App\Enums\AttendanceStatus::cases()], 'submissions' => ['status' => App\Enums\SubmissionStatus::cases()], 'marks' => ['attempted' => null], 'lms' => []][$type];
        $fields = array_slice($spec['columns'], 2);
    @endphp
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Student ID</th><th>Name</th>@foreach ($fields as $f)<th>{{ ucfirst(str_replace('_', ' ', $f)) }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($students as $e)
            @php $saved = $existing[$e->id] ?? null; @endphp
            <tr><td>{{ $e->student->reg_no }}</td><td>{{ $e->student->user->name }}</td>
            @foreach ($fields as $f)
                @php
                    $raw = $saved?->getRawOriginal($f);
                    $value = $f === 'attempted' ? ($saved ? ($raw ? 'yes' : 'no') : '') : $raw;
                    $label = $e->student->reg_no.' '.str_replace('_', ' ', $f);
                @endphp
                <td>
                @if (array_key_exists($f, $selects))
                    <select class="form-select form-select-sm" name="rows[{{ $e->student->reg_no }}][{{ $f }}]" aria-label="{{ $label }}" style="min-width:110px">
                        <option value=""></option>
                        @foreach ($selects[$f] ? collect($selects[$f])->mapWithKeys(fn ($c) => [$c->value => $c->label()]) : ['yes' => 'Yes', 'no' => 'No'] as $k => $l)<option value="{{ $k }}" @selected($value === $k)>{{ $l }}</option>@endforeach
                    </select>
                @else
                    <input class="form-control form-control-sm" name="rows[{{ $e->student->reg_no }}][{{ $f }}]" aria-label="{{ $label }}" value="{{ str_ends_with($f, '_at') && $value ? str_replace(' ', 'T', substr($value, 0, 16)) : $value }}" style="min-width:90px"
                        type="{{ str_ends_with($f, '_at') ? 'datetime-local' : ($f === 'remarks' ? 'text' : 'number') }}" @if ($f === 'obtained_marks') step="0.01" min="0" max="{{ $assessment->total_marks }}" @elseif ($type === 'lms' && ! str_ends_with($f, '_at')) min="0" @endif>
                @endif
                </td>
            @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($fields) + 2 }}" class="text-center text-secondary py-4">No students are enrolled in this section.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-body d-flex flex-wrap gap-3 align-items-center"><button class="btn btn-primary">Save</button><span class="text-secondary">Empty rows are ignored. Save before you open another page.</span></div>
</form>
{{ $students->links() }}
@endif
@endif
@endsection
