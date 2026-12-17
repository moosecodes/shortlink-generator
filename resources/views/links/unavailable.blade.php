<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f6f7fb; --card: #ffffff; --border: #e3e6ee;
            --text: #111827; --muted: #4b5563; --brand: #e11d48; --brand-text: #ffffff;
            color-scheme: light dark;
        }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #0e1117; --card: #161a22; --border: #2a303c; --text: #f3f4f6; --muted: #9ca3af; --brand: #fe2c55; }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
            background: var(--bg); color: var(--text);
            font-family: Figtree, ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        main {
            width: 100%; max-width: 440px; padding: 40px 32px; text-align: center;
            background: var(--card); border: 1px solid var(--border); border-radius: 16px;
        }
        .brand { display: inline-flex; align-items: center; gap: 10px; color: var(--text); text-decoration: none; font-weight: 600; font-size: 18px; }
        .brand svg { width: 32px; height: 32px; }
        h1 { margin: 32px 0 8px; font-size: 24px; line-height: 1.3; font-weight: 600; }
        p { margin: 0 0 28px; color: var(--muted); line-height: 1.6; }
        .button {
            display: inline-block; padding: 10px 20px; border-radius: 8px; font-weight: 600;
            background: var(--brand); color: var(--brand-text); text-decoration: none;
        }
        .button:focus-visible, .brand:focus-visible { outline: 2px solid var(--brand); outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="{{ url('/') }}">
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <path d="M11.395 44.428C4.557 40.198 0 32.632 0 24 0 10.745 10.745 0 24 0a23.891 23.891 0 0113.997 4.502c-.2 17.907-11.097 33.245-26.602 39.926z" fill="#fe2c55"/>
                <path d="M14.134 45.885A23.914 23.914 0 0024 48c13.255 0 24-10.745 24-24 0-3.516-.756-6.856-2.115-9.866-4.659 15.143-16.608 27.092-31.75 31.751z" fill="#fe2c55"/>
            </svg>
            {{ config('app.name') }}
        </a>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a class="button" href="{{ url('/') }}">Go to {{ config('app.name') }}</a>
    </main>
</body>
</html>
