<div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Assessment</th><th>Type</th><th>Due</th><th>Result</th><th>Submission</th></tr></thead>
    <tbody>
    @forelse ($assessments as $a)
        <tr><td>{{ $a['title'] }}</td><td>{{ $a['type'] }}</td><td>{{ $a['due']->format('d/m/Y') }}</td>
            <td @class(['text-danger fw-semibold' => $a['result'] === 'Not attempted'])>{{ $a['result'] }}</td>
            <td @class(['text-danger fw-semibold' => $a['submission']?->value === 'missing'])>{{ $a['submission']?->label() }}</td></tr>
    @empty
        <tr><td colspan="5" class="text-secondary">No assessments yet.</td></tr>
    @endforelse
    </tbody></table></div>
