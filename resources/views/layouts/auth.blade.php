<!doctype html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071a16">
    @include('partials.favicon')
    <title>@yield('title', 'Sign in') · MyTest by Auracle</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
<a class="skip-link" href="#auth-form">Skip to sign in</a>
<main class="auth-shell">
    <section class="auth-story" aria-labelledby="auth-story-title">
        <a class="auth-brand" href="{{ route('home') }}" aria-label="MyTest home"><span aria-hidden="true">A</span><strong>MyTest<small>by Auracle Technologies</small></strong></a>
        <div class="auth-story-copy">
            <span class="auth-kicker">@yield('story-kicker', 'Purposeful practice')</span>
            <h1 id="auth-story-title">@yield('story-title', 'Turn every practice session into a clearer study plan.')</h1>
            <p>@yield('story-copy', 'Secure access to Nigerian exam preparation, learning history and evidence-based study guidance.')</p>
            <ul class="auth-proof" aria-label="Platform benefits">
                <li><span aria-hidden="true">✓</span> WAEC, JAMB and NECO pathways</li>
                <li><span aria-hidden="true">✓</span> Progress history and topic guidance</li>
                <li><span aria-hidden="true">✓</span> Privacy-aware learner analytics</li>
            </ul>
        </div>
        <p class="auth-story-footer">© {{ date('Y') }} Auracle Technologies · <a href="{{ route('privacy') }}">Privacy</a></p>
    </section>
    <section class="auth-panel" id="auth-form" tabindex="-1">
        <div class="auth-panel-inner">
            <a class="auth-mobile-brand" href="{{ route('home') }}"><span aria-hidden="true">A</span><strong>MyTest</strong></a>
            @yield('content')
        </div>
    </section>
</main>
</body>
</html>
