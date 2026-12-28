@extends('layouts.app')
@section('title', 'Attendance')
@section('content')
<form>@include('teacher._section')</form>
<div class="row g-3">
    <div class="col-lg-5"><div class="card"><div class="card-body kpi"><div class="l">Classes attended (leave is not counted)</div><div class="v">{{ $attendance === null ? 'No data' : "$attendance%" }}</div></div></div>
        <div class="mt-3">@include('_chart', ['title' => 'Attendance per Week (%)', 'type' => 'line', 'data' => $attendanceTrend, 'max' => 100])</div></div>
    <div class="col-lg-7"><div class="card"><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
        @forelse ($records as $r)<tr><td>{{ $r->class_date->format('d/m/Y') }}</td><td><span class="tag {{ ['present' => 'hi', 'late' => 'lo', 'absent' => 'ri', 'leave' => 'no'][$r->status->value] }}">{{ $r->status->label() }}</span></td><td>{{ $r->remarks }}</td></tr>
        @empty<tr><td colspan="3" class="text-secondary">No attendance recorded yet.</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@endsection
