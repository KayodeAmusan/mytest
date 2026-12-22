@extends('layouts.app')
@section('title', 'Student dashboard')
@section('content')
@php
    $entitlement = $entitlement ?? null;
    $attempts = collect($attempts ?? []);
    $weakTopics = collect($weakTopics ?? []);
@endphp
<header class="page-head">
    <div><span class="eyebrow">Student dashboard</span><h1>Practise with purpose</h1><p class="lede">Complete past-question sessions and focus on the topics where improvement will matter most.</p></div>
    @if($entitlement)<a class="button" href="{{ route('student.practice.new') }}">Start practice</a>@elseif($isPublicLearner ?? false)<form method="POST" action="{{ route('student.subscribe') }}">@csrf<button class="button" type="submit">Pay with Flutterwave</button></form>@else<a class="button" href="{{ route('student.access.request') }}">Request access</a>@endif
</header>

@if(!$entitlement)
    <section class="notice notice-warning" aria-labelledby="access-needed"><strong id="access-needed">Past Questions is not active yet.</strong> @if($isPublicLearner ?? false)Subscribe directly for {{ $publicPrice ?? 'the displayed monthly price' }} using Flutterwave’s secure hosted checkout.@else Request WAEC, JAMB or NECO access for approval by your school.@endif</section>
@else
    <section class="notice"><strong>{{ strtoupper($entitlement['exam_body'] ?? 'Exam') }} access is active.</strong> {{ $entitlement['credits_remaining'] ?? 0 }} practice credits remain until {{ $entitlement['ends_at'] ?? 'the end of this billing period' }}.</section>
@endif

<section class="grid grid-4 section" aria-label="Performance summary">
    <x-stat-card label="Sessions completed" :value="$summary['completed'] ?? 0" detail="This billing period" />
    <x-stat-card label="Average score" :value="($summary['average_score'] ?? 0).'%'" :trend="$summary['score_trend'] ?? null" />
    <x-stat-card label="Practice time" :value="$summary['practice_time'] ?? '0m'" detail="Focused learning time" />
    <x-stat-card label="Current streak" :value="($summary['streak'] ?? 0).' '.(($summary['streak'] ?? 0) === 1 ? 'day' : 'days')" detail="Keep it going" />
</section>

<div class="content-grid section">
    <section class="card" aria-labelledby="recent-heading">
        <div class="section-head"><h2 id="recent-heading">Recent practice</h2></div>
        @forelse($attempts as $attempt)
            <div class="list-row">
                <div class="list-main"><strong>{{ $attempt['subject'] ?? 'Subject practice' }}</strong><small>{{ strtoupper($attempt['exam_body'] ?? '') }} · {{ $attempt['completed_at'] ?? 'In progress' }}</small></div>
                <div class="cluster"><strong>{{ $attempt['score'] ?? 0 }}%</strong><x-status-badge :status="$attempt['status'] ?? 'completed'" />@if($attempt['url'] ?? null)<a class="button button-secondary button-small" href="{{ $attempt['url'] }}">View</a>@endif</div>
            </div>
        @empty
            <div class="empty-state"><div class="icon" aria-hidden="true">✓</div><h3>Your practice history will appear here</h3><p class="muted">Start with a ten-question diagnostic to discover your priority topics.</p></div>
        @endforelse
    </section>
    <aside class="card" aria-labelledby="focus-heading">
        <h2 id="focus-heading">Topics to focus on</h2>
        @forelse($weakTopics as $topic)
            <div class="stack" style="margin-bottom:1rem">
                <div class="cluster" style="justify-content:space-between"><strong>{{ $topic['name'] }}</strong><span>{{ $topic['accuracy'] }}%</span></div>
                <div class="progress"><span style="--progress: {{ $topic['accuracy'] }}%"></span></div>
                <small class="muted">Based on {{ $topic['questions'] ?? 0 }} answered questions</small>
                <p class="study-advice">{{ $topic['advice'] ?? '' }}</p>
            </div>
        @empty
            <p class="muted">Complete a practice session to receive topic recommendations.</p>
        @endforelse
    </aside>
</div>
<div class="section"><a class="button button-secondary" href="{{ route('student.history') }}">View complete history</a></div>
@endsection
