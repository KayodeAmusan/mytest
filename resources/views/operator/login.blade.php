@extends('layouts.auth')
@section('title', 'Operator sign in')
@section('story-kicker', 'Auracle operations')
@section('story-title', 'Run the assessment network with confidence.')
@section('story-copy', 'Manage providers, pricing, payments and school usage from one protected workspace.')
@section('content')
<span class="auth-eyebrow">Protected workspace</span>
<h2>Welcome back</h2>
<p class="auth-intro">Sign in with your authorised Auracle operator account.</p>
@if($errors->any())<div class="notice notice-danger" role="alert" tabindex="-1">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('operator.login.submit') }}" class="auth-form">@csrf
    <div class="field"><label for="operator_email">Email address</label><input id="operator_email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" inputmode="email" autofocus></div>
    <div class="field"><label for="operator_password">Password</label><input id="operator_password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="button auth-submit" type="submit">Sign in to operations <span aria-hidden="true">→</span></button>
</form>
<div class="auth-security-note"><span aria-hidden="true">⌁</span><p><strong>Secure operator access</strong><small>Credentials are encrypted in transit. Sessions expire automatically.</small></p></div>
<a class="auth-back" href="{{ route('home') }}">← Return to MyTest</a>
@endsection
