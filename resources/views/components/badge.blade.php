@props(['value'])
@php($tone = match ($value->value) {
    'active', 'present' => 'good',
    'live' => 'live',
    'scheduled' => 'info',
    'cancelled', 'absent' => 'bad',
    'partial', 'unverified', 'inactive', 'draft' => 'warn',
    default => '',
})
<span class="badge {{ $tone }}">{{ ucfirst($value->value) }}</span>
