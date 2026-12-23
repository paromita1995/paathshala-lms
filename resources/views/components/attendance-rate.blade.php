@props(['value'])
<span class="num">{{ $value['percent'] === null ? 'No classes yet' : "{$value['percent']}% ({$value['present']} of {$value['held']})" }}</span>
