@extends('layouts.app')
@section('title', $def['title'])
@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center">
    <form class="d-flex gap-2 me-auto" role="search">
        <input class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Search" aria-label="Search {{ strtolower($def['title']) }}">
        <button class="btn btn-outline-primary">Search</button>
    </form>
    <a class="btn btn-primary" href="{{ route('admin.resource.create', $resource) }}">Add {{ $def['singular'] }}</a>
</div>
<div class="card"><div class="table-responsive">
    <table class="table align-middle">
        <thead><tr>@foreach ($def['columns'] as $label => $path)<th scope="col">{{ $label }}</th>@endforeach<th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($def['columns'] as $path)
                    @php($value = data_get($row, $path))
                    <td>{{ match (true) {
                        $value instanceof DateTimeInterface => $value->format('d/m/Y'),
                        $value instanceof App\Enums\Role => $value->label(),
                        is_bool($value) => $value ? 'Yes' : 'No',
                        default => $value,
                    } }}</td>
                @endforeach
                <td class="text-end text-nowrap">
                    @if ($resource === 'sections')<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.enrollments.index', $row) }}">Students</a>@endif
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.resource.edit', [$resource, $row->id]) }}">Edit</a>
                    <form class="d-inline" method="post" action="{{ route('admin.resource.destroy', [$resource, $row->id]) }}"
                          onsubmit="return confirm(this.dataset.confirm)" data-confirm="Delete this record? {{ $def['delete'] ?? '' }} This cannot be undone.">
                        @csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($def['columns']) + 1 }}" class="text-center text-secondary py-4">{{ $q === '' ? 'Nothing here yet.' : "No match for \"$q\"." }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
{{ $rows->links() }}
@endsection
