{{-- Needs $title, $type, $data (labels, values). Optional $max. --}}
<div class="card h-100"><div class="card-body">
    <h2>{{ $title }}</h2>
    @if ($data['values'])
        <div class="chart"><canvas role="img" aria-label="{{ $title }}: {{ collect($data['labels'])->zip($data['values'])->map(fn ($p) => $p[0].' '.$p[1])->implode(', ') }}"
            data-chart="{{ $type }}" data-name="{{ $title }}" data-labels="{{ json_encode($data['labels']) }}" data-values="{{ json_encode($data['values']) }}" @isset($max) data-max="{{ $max }}" @endisset></canvas></div>
    @else
        <p class="text-secondary mb-0">No data yet.</p>
    @endif
</div></div>
@once @push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/charts.js') }}"></script>
@endpush @endonce
