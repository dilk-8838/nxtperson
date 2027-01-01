{{-- Shared by every error page (403, 404, 419, 429, 500, 503). Kept free of the database and built assets so it always renders. --}}
@php
    $code = trim($__env->yieldContent('code'));
    [$heading, $help] = [
        '403' => ['You cannot open this page', 'It belongs to another account or role. Sign in with the right account, or go back.'],
        '404' => ['We could not find that page', 'The link may be old, or the address may have a typing mistake.'],
        '419' => ['This page expired', 'For your safety, forms expire after a while. Go back, refresh the page and try again.'],
        '429' => ['Too many tries', 'Please wait a few minutes and try again.'],
        '503' => ['We will be right back', 'The site is being updated. Please try again in a few minutes.'],
    ][$code] ?? ['Something went wrong', 'Our side had a problem. Nothing you did caused it. Please try again in a few minutes.'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} | NxTPerson</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0c365b; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        main { max-width: 30rem; padding: 2rem 1.5rem; text-align: center; }
        .code { margin: 0; color: #007a51; font-size: .8rem; font-weight: 800; letter-spacing: .14em; }
        h1 { margin: .6rem 0; font-size: 1.9rem; line-height: 1.2; letter-spacing: -.02em; }
        p { color: #475569; line-height: 1.6; }
        nav { margin-top: 1.5rem; display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; }
        a { padding: .75rem 1.4rem; border-radius: 999px; border: 1px solid #cbd5e1; color: #0c365b; font-weight: 700; font-size: .9rem; text-decoration: none; }
        a.primary { background: #0c365b; border-color: #0c365b; color: #fff; }
    </style>
</head>
<body>
    <main>
        <p class="code">NXTPERSON · {{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $help }}</p>
        <nav>
            <a class="primary" href="/">Go to home</a>
            <a href="/contact">Contact us</a>
        </nav>
    </main>
</body>
</html>
