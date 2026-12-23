@props(['title'])
@php($user = auth()->user())
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('dashboard') }}">{{ config('app.name') }}</a>
        <nav class="nav" aria-label="Main">
            @php($links = array_filter([
                ['Dashboard', route('dashboard'), request()->routeIs('dashboard')],
                ['Courses', route('courses.index'), request()->routeIs('courses.*', 'lessons.*', 'batches.*')],
                ['Live classes', route('live.index'), request()->routeIs('live.*')],
                $user->isStudent() ? ['My progress', route('progress'), request()->routeIs('progress')] : null,
                $user->isAdmin() ? ['Enrolments', route('enrolments.index'), request()->routeIs('enrolments.*')] : null,
                $user->isAdmin() ? ['Users', route('users.index'), request()->routeIs('users.*')] : null,
            ]))
            @foreach ($links as [$label, $url, $current])
                <a href="{{ $url }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="who">
            <span>{{ $user->name }} ({{ $user->role->value }})</span>
            <form method="post" action="{{ route('logout') }}">@csrf <button class="small">Sign out</button></form>
        </div>
    </div>
</header>
<main>
    <x-flash />
    {{ $slot }}
</main>
</body>
</html>
