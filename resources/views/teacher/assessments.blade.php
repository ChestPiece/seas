@extends('layouts.app')
@section('title', 'Assessments')
@section('content')
<p class="mb-0"><b>{{ $section->label() }}</b></p>
<form method="post" class="card" action="{{ $editing ? route('teacher.assessments.update', $editing) : route('teacher.assessments.store', $section) }}">
    @csrf @if ($editing) @method('put') @endif
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label fw-semibold" for="title">Title</label><input class="form-control" id="title" name="title" value="{{ old('title', $editing?->title) }}" maxlength="100" required></div>
        <div class="col-md-2"><label class="form-label fw-semibold" for="type">Type</label><select class="form-select" id="type" name="type">@foreach (App\Enums\AssessmentType::cases() as $t)<option value="{{ $t->value }}" @selected(old('type', $editing?->type->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label fw-semibold" for="total_marks">Total marks</label><input class="form-control" id="total_marks" name="total_marks" type="number" step="0.01" min="1" max="999" value="{{ old('total_marks', $editing?->total_marks) }}" required></div>
        <div class="col-md-2"><label class="form-label fw-semibold" for="due_date">Due date</label><input class="form-control" id="due_date" name="due_date" type="date" value="{{ old('due_date', $editing?->due_date->toDateString()) }}" required></div>
        <div class="col-md-3"><button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add assessment' }}</button> @if ($editing)<a class="btn btn-outline-primary" href="{{ route('teacher.assessments.index', $section) }}">Cancel</a>@endif</div>
    </div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Title</th><th>Type</th><th>Total marks</th><th>Due date</th><th>Results entered</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
    @forelse ($assessments as $a)
        <tr><td>{{ $a->title }}</td><td>{{ $a->type->label() }}</td><td>{{ $a->total_marks }}</td><td>{{ $a->due_date->format('d/m/Y') }}</td><td>{{ $a->results_count }}</td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit={{ $a->id }}">Edit</a>
            <form class="d-inline" method="post" action="{{ route('teacher.assessments.destroy', $a) }}" onsubmit="return confirm('Delete this assessment with all its marks and submissions? This cannot be undone.')">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty
        <tr><td colspan="6" class="text-center text-secondary py-4">No assessments yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
@endsection
