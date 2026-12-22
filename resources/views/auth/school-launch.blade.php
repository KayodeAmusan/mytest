<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <title>Continue to Auracle Tutorials</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="auth-page">
    <section class="auth-card" aria-labelledby="launch-title">
        <div class="brand"><span class="brand-mark" aria-hidden="true">A</span><span>Auracle Tutorials<small>Secure school access</small></span></div>
        <span class="badge badge-success">Identity verified</span>
        <h1 id="launch-title" style="margin-top:1rem">Continue your learning</h1>
        <p class="lede">You are signing in securely from <strong>{{ $schoolName ?? 'your school portal' }}</strong>. Auracle receives only the minimum information needed to provide practice and progress reports.</p>
        <div class="card card-flat" style="margin:1.25rem 0">
            <div class="list-row"><span>Name</span><strong>{{ $displayName ?? 'School user' }}</strong></div>
            <div class="list-row"><span>Access</span><strong>{{ ucfirst($role ?? 'student') }}</strong></div>
            <div class="list-row"><span>School</span><strong>{{ $schoolName ?? 'School portal' }}</strong></div>
        </div>
        <form method="post" action="{{ $continueUrl ?? url('/launch/complete') }}">
            @csrf
            <input type="hidden" name="launch_token" value="{{ $launchToken ?? '' }}">
            <button class="button" style="width:100%" type="submit">Continue securely</button>
        </form>
        <p class="muted" style="font-size:.82rem;margin-top:1rem">This link is single-use and expires shortly. If it has expired, return to your school portal and open Past Questions again.</p>
    </section>
</main>
</body>
</html>
