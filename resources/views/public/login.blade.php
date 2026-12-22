@extends('layouts.auth')
@section('title', 'Learner sign in')
@section('story-kicker', 'Independent learner')
@section('story-title', 'Continue from where you stopped—not from the beginning.')
@section('story-copy', 'Your practice history, score trends and recommended study priorities stay together across devices.')
@section('content')
<span class="auth-eyebrow">Learner account</span>
<h2>Sign in to practise</h2>
<p class="auth-intro">Use the email and password connected to your MyTest account.</p>
@if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="notice notice-danger" role="alert" tabindex="-1">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('public.login.submit') }}" class="auth-form">@csrf
    <div class="field"><label for="learner_email">Email address</label><input id="learner_email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" inputmode="email" autofocus></div>
    <div class="field"><label for="learner_password">Password</label><input id="learner_password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="button auth-submit" type="submit">Continue to MyTest <span aria-hidden="true">→</span></button>
</form>
<p class="auth-create">New to MyTest? <a href="{{ route('public.register') }}">Create an independent learner account</a></p>
<a class="auth-back" href="{{ route('home') }}">← Return to the home page</a>
@endsection
