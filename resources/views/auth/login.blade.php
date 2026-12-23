<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="login">
<main>
    <div>
        <h1>{{ config('app.name') }}</h1>
        <p class="sub">Sign in to open your courses and live classes.</p>
    </div>
    @if (session('error'))<div class="notice bad" role="alert">{{ session('error') }}</div>@endif
    <form class="card pad stack" method="post" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <button class="primary" data-busy="Signing in…">Sign in</button>
    </form>
    @if (config('lms.show_demo_accounts') && ! app()->isProduction())
        <div class="card pad stack">
            <h2>Demo accounts</h2>
            <p class="meta">The password is <code>Password123</code>. Choose an account to fill in the form.</p>
            <div class="accounts">
                @foreach (['admin' => 'Admin', 'riya' => 'Lead instructor', 'arjun' => 'Batch instructor', 'ananya' => 'Student', 'meera' => 'Student (moved batch)', 'sourav' => 'Student (other course)'] as $account => $label)
                    <button type="button" class="small" onclick="email.value='{{ $account }}@lms.test'; password.value='Password123'">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    @endif
</main>
</body>
</html>
