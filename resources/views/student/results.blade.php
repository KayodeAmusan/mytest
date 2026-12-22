@extends('layouts.app')
@section('title', 'Practice result')
@section('content')
<header class="page-head"><div><span class="eyebrow">Practice complete</span><h1>{{ $result['subject'] ?? 'Subject' }} result</h1><p class="lede">{{ strtoupper($result['exam_body'] ?? '') }} · {{ $result['completed_at'] ?? now()->format('d M Y, H:i') }}</p></div><div class="cluster"><a class="button button-secondary" href="{{ route('student.dashboard') }}">Back to dashboard</a><a class="button" href="{{ route('student.practice.new') }}">Practise again</a></div></header>
<section class="grid grid-4">
    <x-stat-card label="Score" :value="($result['score'] ?? 0).'%'" />
    <x-stat-card label="Correct" :value="($result['correct'] ?? 0).' / '.($result['total'] ?? 0)" />
    <x-stat-card label="Time used" :value="$result['duration'] ?? '0m'" />
    <x-stat-card label="Improvement" :value="$result['improvement'] ?? 'First attempt'" />
</section>
<div class="content-grid section">
    <section class="card"><h2>Topic performance</h2>@forelse(($result['topics'] ?? []) as $topic)<div class="stack" style="margin-bottom:1rem"><div class="cluster" style="justify-content:space-between"><strong>{{ $topic['name'] }}</strong><span>{{ $topic['accuracy'] }}%</span></div><div class="progress {{ $topic['accuracy'] >= 70 ? 'progress-green' : '' }}"><span style="--progress:{{ $topic['accuracy'] }}%"></span></div><small class="muted">{{ $topic['correct'] ?? 0 }} of {{ $topic['total'] ?? 0 }} correct</small></div>@empty<p class="muted">Topic analysis is not available for this attempt.</p>@endforelse</section>
    <aside class="card"><h2>Recommended next step</h2><p>{{ $result['recommendation'] ?? 'Complete another diagnostic to build a more accurate learning plan.' }}</p><div class="notice"><strong>Privacy note:</strong> Your parent and authorised teachers can see your score and topic trends, but not your raw answer sheet.</div></aside>
</div>
@endsection
