@extends('layouts.app')
@section('title', ($row ? 'Edit ' : 'Add ').$def['singular'])
@section('content')
<form method="post" class="card" style="max-width:720px" action="{{ $row ? route('admin.resource.update', [$resource, $row->id]) : route('admin.resource.store', $resource) }}">
    @csrf @if ($row) @method('put') @endif
    <div class="card-body row g-3">
        @foreach ($def['fields'] as $name => $field)
            @php
                $isAccount = isset($def['role']) && in_array($name, ['name', 'email', 'status']);
                $current = $name === 'password' ? '' : data_get($isAccount ? $row?->user : $row, $name);
                $current = $current instanceof DateTimeInterface ? $current->format('Y-m-d') : (is_bool($current) ? (int) $current : $current);
                $value = $name === 'password' ? '' : old($name, $current);
            @endphp
            <div class="{{ $field['type'] === 'textarea' ? 'col-12' : 'col-md-6' }}">
                <label class="form-label fw-semibold" for="{{ $name }}">{{ $field['label'] }}</label>
                @if ($field['type'] === 'select')
                    <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}">
                        @foreach ($field['options'] as $key => $label)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $label }}</option>@endforeach
                    </select>
                @elseif ($field['type'] === 'textarea')
                    <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" rows="3">{{ $value }}</textarea>
                @else
                    <input class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $value }}"
                           @required(in_array('required', $field['rules'], true)) @if ($name === 'password') autocomplete="new-password" @endif>
                @endif
                @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        @endforeach
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary">Save</button>
            <a class="btn btn-outline-primary" href="{{ route('admin.resource.index', $resource) }}">Cancel</a>
        </div>
    </div>
</form>
@if (($enrollments ?? collect())->isNotEmpty())
<div class="card" style="max-width:720px"><div class="card-body"><h2>Enrolled sections</h2>
    <ul class="mb-0">@foreach ($enrollments as $e)<li>{{ $e->section->label() }}: {{ $e->latestScore ? $e->latestScore->score.' ('.$e->latestScore->category->label().')' : 'no score yet' }}</li>@endforeach</ul>
</div></div>
@endif
@endsection
