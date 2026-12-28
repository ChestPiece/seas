{{-- Needs $score. Optional $canRead shows the "Mark as read" button. --}}
@php $order = ['high' => 0, 'medium' => 1, 'low' => 2]; @endphp
@forelse (($score?->recommendations ?? collect())->sortBy(fn ($r) => [$r->is_read, $order[$r->priority->value]]) as $tip)
    <div class="d-flex gap-2 align-items-start py-2 border-bottom">
        <span class="tag {{ ['high' => 'ri', 'medium' => 'lo', 'low' => 'mo'][$tip->priority->value] }}">{{ $tip->priority->label() }}</span>
        <span @class(['flex-grow-1', 'text-secondary' => $tip->is_read])>{{ $tip->message }}</span>
        @if ($tip->is_read)<span class="small text-secondary">Read</span>
        @elseif ($canRead ?? false)<form method="post" action="{{ route('student.suggestions.read', $tip->id) }}">@csrf<button class="btn btn-sm btn-outline-primary text-nowrap">Mark as read</button></form>@endif
    </div>
@empty
    <p class="text-secondary mb-0">{{ $score ? 'No suggestions. Keep going.' : 'Suggestions appear after the first analysis.' }}</p>
@endforelse
