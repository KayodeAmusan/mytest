@extends('layouts.auth')
@section('title', 'Create learner account')
@section('story-kicker', 'Independent learner access')
@section('story-title', 'Build exam confidence, one focused session at a time.')
@section('story-copy', 'Practise Nigerian past questions, track improvement and turn weak topics into a clear study plan.')
@section('content')
<span class="auth-eyebrow">Create an account</span>
<h2>Start practising</h2>
<p class="auth-intro">Access opens immediately. If the learner is under 18, we notify their parent or guardian and provide controls to suspend access or request deletion.</p>
@if($errors->any())<div class="notice notice-danger" role="alert" tabindex="-1"><strong>Please check the form.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="auth-form" method="post" action="{{ route('public.register.submit') }}">@csrf
    <div class="form-grid">
        <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required></div>
        <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required></div>
        <div class="field"><label for="email">Learner email address</label><input id="email" name="email" value="{{ old('email') }}" type="email" autocomplete="email" inputmode="email" required></div>
        <div class="field"><label for="date_of_birth">Date of birth</label><input id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" type="date" required></div>
        <div class="field"><label for="guardian_name">Parent/guardian name <span class="muted">(under 18)</span></label><input id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}" autocomplete="name"></div>
        <div class="field"><label for="guardian_email">Parent/guardian email <span class="muted">(under 18)</span></label><input id="guardian_email" name="guardian_email" value="{{ old('guardian_email') }}" type="email" autocomplete="email" inputmode="email"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required><small>Use at least 12 characters.</small></div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></div>
    </div>
    <label class="check-card"><input type="checkbox" name="guardian_contact_acknowledged" value="1" @checked(old('guardian_contact_acknowledged'))><span>For a learner under 18, I confirm the guardian email is accurate and understand Auracle will notify them about this account.</span></label>
    <label class="check-card"><input type="checkbox" name="privacy_notice_acknowledged" value="1" required @checked(old('privacy_notice_acknowledged'))><span>I have read the <a href="{{ route('privacy') }}">privacy notice</a> and understand how learning activity is used.</span></label>
    <button class="button auth-submit" type="submit">Create account and continue <span aria-hidden="true">→</span></button>
</form>
<p class="auth-switch">Already registered? <a href="{{ route('public.login') }}">Sign in</a></p>
@endsection
