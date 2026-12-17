<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@if (isset($status)) Error {{ $status }} @else @yield('title') @endif</title>
    <style>
        :root { color-scheme: light dark; }
        body { font: 1rem/1.5 system-ui, sans-serif; margin: 2rem 1rem; }
        main { max-width: 32rem; margin: auto; }
    </style>
</head>
<body>
    <main>
        @if (isset($status))
            <h1>Error {{ $status }}</h1>
            <p>{{ $status >= 500 ? 'The service could not complete your request. Please try again later.' : 'We could not complete your request.' }}</p>
            @if ($reference !== null)
                <p>Reference: {{ $reference }}</p>
            @endif
            <p><a href="/">Go home</a></p>
        @else
            <h1>@yield('code')</h1>
            <p>@yield('message')</p>
        @endif
    </main>
</body>
</html>
