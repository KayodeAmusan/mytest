@extends('layouts.app')
@section('title', 'Parent dashboard')
@section('content')
@php($children = collect($children ?? []))
<header class="page-head"><div><span class="eyebrow">Parent dashboard</span><h1>Your children’s learning activity</h1><p class="lede">See practice participation, progress and topics that may need encouragement. Only children linked to your verified parent account appear here.</p></div></header>
@forelse($children as $child)
    <section class="card section" aria-labelledby="child-{{ $loop->index }}">
        <div class="section-head"><div><h2 id="child-{{ $loop->index }}">{{ $child['name'] }}</h2><span class="muted">{{ $child['school'] ?? '' }} · {{ $child['class'] ?? '' }}</span></div><x-status-badge :status="$child['entitlement_status'] ?? 'pending'" /></div>
        <div class="grid grid-4">
            <x-stat-card label="Sessions this month" :value="$child['sessions'] ?? 0" />
            <x-stat-card label="Average score" :value="($child['average_score'] ?? 0).'%'" />
            <x-stat-card label="Practice time" :value="$child['practice_time'] ?? '0m'" />
            <x-stat-card label="Last active" :value="$child['last_active'] ?? 'No activity'" />
        </div>
        <div class="content-grid section">
            <div><h3>Progress by subject</h3>@foreach(($child['subjects'] ?? []) as $subject)<div class="list-row"><div class="list-main"><strong>{{ $subject['name'] }}</strong><small>{{ $subject['attempts'] ?? 0 }} sessions completed</small></div><div style="min-width:150px"><div class="cluster" style="justify-content:space-between"><span>{{ $subject['accuracy'] }}%</span><small>{{ $subject['trend'] ?? '' }}</small></div><div class="progress"><span style="--progress:{{ $subject['accuracy'] }}%"></span></div></div></div>@endforeach</div>
            <aside class="notice {{ empty($child['weak_topics']) ? '' : 'notice-warning' }}"><strong>{{ empty($child['weak_topics']) ? 'Learning is on track' : 'Suggested focus' }}</strong><p>{{ empty($child['weak_topics']) ? 'Keep encouraging consistent weekly practice.' : implode(', ', $child['weak_topics']) }}</p><small>Teachers use the same topic trends when planning support.</small></aside>
        </div>
    </section>
@empty
    <section class="card empty-state"><div class="icon" aria-hidden="true">↗</div><h2>No linked learner yet</h2><p class="muted">Return to your school portal and confirm that your parent account is linked to your child.</p></section>
@endforelse
@endsection
