{{-- Score gauge and breakdown. Needs $score (may be null). --}}
@php $r = 64; $c = 2 * M_PI * $r; @endphp
<div class="col-lg-4"><div class="card h-100"><div class="card-body text-center">
    <h2 class="text-start">Engagement Score</h2>
    @if ($score)
        <svg width="170" height="170" role="img" aria-label="Score {{ $score->score }} out of 100">
            <circle cx="85" cy="85" r="{{ $r }}" stroke="#e5e7eb" stroke-width="16" fill="none"/>
            <circle cx="85" cy="85" r="{{ $r }}" stroke="{{ $score->category->color() }}" stroke-width="16" fill="none" stroke-dasharray="{{ $c * $score->score / 100 }} {{ $c }}" transform="rotate(-90 85 85)"/>
            <text x="85" y="92" text-anchor="middle" font-size="32" font-weight="700" fill="#1f2937">{{ round($score->score) }}</text>
            <text x="85" y="112" text-anchor="middle" font-size="12" fill="#5b6472">out of 100</text>
        </svg>
        <div class="mt-1"><span class="tag {{ $score->category->badge() }}">{{ $score->category->label() }}</span></div>
        @php $band = App\Enums\Category::fromScore($score->score); @endphp
        @if ($band !== $score->category)<div class="small text-secondary mt-1">Score band: {{ $band->label() }}. The classifier chose the category above.</div>@endif
        <div class="small text-secondary mt-2">Last calculated {{ $score->calculated_at->format('d/m/Y H:i') }}</div>
    @else
        <p class="text-secondary text-start mb-0">No score yet. It appears after the teacher runs the engagement analysis.</p>
    @endif
</div></div></div>
<div class="col-lg-8"><div class="card h-100"><div class="card-body">
    <h2>Score Breakdown</h2>
    @foreach (['attendance' => 'Attendance', 'lms' => 'LMS Activity', 'assignments' => 'Assignment Behavior', 'marks' => 'Assessment Marks', 'quizzes' => 'Quiz Attempts'] as $key => $label)
        @php $value = $score?->indicators[$key] ?? null; @endphp
        <div class="my-3"><div class="d-flex justify-content-between mb-1"><span>{{ $label }}</span><b>{{ $value === null ? 'No data' : round($value).'%' }}</b></div>
            <div class="progress" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ round($value ?? 0) }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $value ?? 0 }}%"></div></div></div>
    @endforeach
</div></div></div>
