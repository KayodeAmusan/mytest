@extends('layouts.app')
@section('title', 'Start practice')
@section('content')
<header class="page-head"><div><span class="eyebrow">Past questions</span><h1>Choose a focused practice</h1><p class="lede">Start small, see the gaps, and use your history to decide what to study next.</p></div></header>
@if(!$hasEntitlement)
    <section class="notice notice-warning"><strong>Access is not active.</strong> Request approval or complete your subscription before starting a session.</section>
@else
<section class="card form-card" aria-labelledby="setup-heading">
    <h2 id="setup-heading">Practice details</h2>
    <form method="POST" action="{{ route('student.practice.store') }}" class="form-grid">
        @csrf
        <div class="field"><label for="exam_type">Exam body</label><select id="exam_type" name="exam_type" required>@foreach($examBodies as $body)<option value="{{ strtolower($body) }}">{{ strtoupper($body) }}</option>@endforeach</select></div>
        <div class="field"><label for="subject">Subject</label><input id="subject" name="subject" required maxlength="96" placeholder="e.g. Mathematics" autocomplete="off"><small>Use the subject name used by your exam body.</small></div>
        <div class="field field-full"><label for="preset">Session length</label><select id="preset" name="preset" required><option value="micro_test_10">Quick diagnostic · 10 questions</option><option value="jamb_standard_40">Standard practice · 40 questions</option><option value="jamb_english_60">JAMB English · 60 questions</option><option value="waec_standard_50">WAEC standard · 50 questions</option></select><small>Start with ten questions when you are checking a new topic. Full multi-subject UTME sittings will appear after subjects are configured together.</small></div>
        <div class="field-full cluster"><button class="button" type="submit">Start practice</button><a class="button button-secondary" href="{{ route('student.dashboard') }}">Cancel</a></div>
    </form>
</section>
@endif
@endsection
