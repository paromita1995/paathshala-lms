@props(['code', 'title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login">
<main>
    <section class="card pad stack">
        <p class="meta">Error {{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ isset($exception) && $code === '403' && $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : $slot }}</p>
        <p><a class="btn" href="{{ url('/') }}">Go to the dashboard</a></p>
    </section>
</main>
</body>
</html>
