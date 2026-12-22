@extends('layouts.app')
@section('title', 'Auracle operator dashboard')
@section('content')
<header class="page-head"><div><span class="eyebrow">Auracle operations</span><h1>Assessment network</h1><p class="lede">Commercial, learning and provider health across school tenants and public learners.</p></div><div class="cluster"><a class="button button-secondary" href="{{ route('operator.pricing') }}">Manage pricing</a><a class="button" href="{{ route('operator.integrations.edit') }}">Configure integrations</a></div></header>
<section class="grid grid-4">
    <x-stat-card label="Active paid learners" :value="$summary['active_learners'] ?? 0" :trend="$summary['learner_trend'] ?? null" />
    <x-stat-card label="Monthly billed" :value="$summary['monthly_billed'] ?? '₦0'" detail="School and public" />
    <x-stat-card label="Provider credits used" :value="$summary['credits_used'] ?? 0" :detail="($summary['credits_remaining'] ?? 0).' remaining'" />
    <x-stat-card label="Estimated gross margin" :value="($summary['gross_margin'] ?? 0).'%'" detail="Before support overhead" />
</section>
<div class="content-grid section">
    <section class="card"><div class="section-head"><h2>Schools</h2></div><div class="table-wrap"><table><thead><tr><th>School</th><th>Active</th><th>Attempts</th><th>Credits</th><th>Invoice</th></tr></thead><tbody>@forelse(($tenants ?? []) as $tenant)<tr><td><strong>{{ $tenant['name'] }}</strong></td><td>{{ $tenant['active_learners'] }}</td><td>{{ $tenant['attempts'] }}</td><td>{{ $tenant['credits_used'] }}</td><td><x-status-badge :status="$tenant['invoice_status'] ?? 'pending'" /></td></tr>@empty<tr><td colspan="5">No school tenants have been enabled.</td></tr>@endforelse</tbody></table></div></section>
    <aside class="stack">
        <section class="card"><h2>Provider health</h2><div class="list-row"><span>ALOC API</span><x-status-badge :status="$provider['status'] ?? 'active'" /></div><div class="list-row"><span>p95 latency</span><strong>{{ $provider['p95_latency'] ?? '—' }}</strong></div><div class="list-row"><span>429 rate</span><strong>{{ $provider['rate_limited_pct'] ?? '0%' }}</strong></div><div class="list-row"><span>Queue age</span><strong>{{ $provider['queue_age'] ?? '0s' }}</strong></div></section>
        @if(($alerts ?? []))<section class="notice notice-danger"><strong>Operations alerts</strong><ul>@foreach($alerts as $alert)<li>{{ $alert }}</li>@endforeach</ul></section>@endif
    </aside>
</div>
@endsection
