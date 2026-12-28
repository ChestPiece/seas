@extends('layouts.app')
@section('title', 'Section Students')
@section('content')
<p class="mb-0"><b>{{ $section->label() }}</b>, taught by {{ $section->teacher->user->name }}. <a href="{{ route('admin.resource.index', 'sections') }}">All sections</a></p>
<form method="post" class="card" action="{{ route('admin.enrollments.store', $section) }}">@csrf
    <div class="card-body">
        <label class="form-label fw-semibold" for="reg_nos">Student IDs to enroll</label>
        <textarea class="form-control mb-2" id="reg_nos" name="reg_nos" rows="3" required placeholder="BC250210001, BC250210002">{{ $errors->any() ? old('reg_nos') : '' }}</textarea>
        <div class="d-flex align-items-center gap-3"><button class="btn btn-primary">Enroll</button><span class="text-secondary">Separate IDs with a comma, space or new line.</span></div>
    </div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Student ID</th><th>Name</th><th>Enrolled on</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
    <tbody>
    @forelse ($enrollments as $e)
        <tr><td>{{ $e->student->reg_no }}</td><td>{{ $e->student->user->name }}</td><td>{{ $e->enrolled_on->format('d/m/Y') }}</td>
            <td class="text-end"><form method="post" action="{{ route('admin.enrollments.destroy', $e) }}" onsubmit="return confirm('Remove this student? Their records in this section are deleted. This cannot be undone.')">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
    @empty
        <tr><td colspan="4" class="text-center text-secondary py-4">No students enrolled yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
@endsection
