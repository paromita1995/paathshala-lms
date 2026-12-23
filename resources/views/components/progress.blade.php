@props(['value'])
@if ($value->percent === null)
    <span class="meta">No published lessons yet</span>
@else
    <div class="progress">
        <div class="bar" role="progressbar" aria-label="Course progress" aria-valuenow="{{ $value->percent }}" aria-valuemin="0" aria-valuemax="100"><i style="width: {{ $value->percent }}%"></i></div>
        <span class="meta num">{{ $value->percent }}% ({{ $value->completed }} of {{ $value->published }} lessons)</span>
    </div>
@endif
