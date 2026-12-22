@extends('layouts.app')
@section('title', 'Pricing management')
@section('content')
<header class="page-head"><div><span class="eyebrow">Auracle operations</span><h1>Pricing and allowances</h1><p class="lede">New prices apply only from their effective date. Existing invoice lines retain their original approved price.</p></div></header>
<div class="content-grid">
    <form class="card stack" method="post" action="{{ $submitUrl ?? url('/operator/pricing') }}">
        @csrf
        <h2>Create price version</h2>
        <div class="form-grid">
            <div class="field"><label for="audience">Audience</label><select id="audience" name="audience"><option value="school">School learner</option><option value="public">Public learner</option></select></div>
            <div class="field"><label for="amount">Monthly price (NGN)</label><input id="amount" name="amount" type="number" min="0" step="1" value="{{ old('amount', 500) }}" required></div>
            <div class="field"><label for="credit_allowance">Provider-credit allowance</label><input id="credit_allowance" name="credit_allowance" type="number" min="1" value="{{ old('credit_allowance', 100) }}" required></div>
            <div class="field"><label for="effective_from">Effective from</label><input id="effective_from" name="effective_from" type="date" value="{{ old('effective_from', now()->addDay()->format('Y-m-d')) }}" required></div>
            <div class="field field-full"><label for="note">Internal note</label><textarea id="note" name="note" maxlength="500" placeholder="Reason for this change"></textarea></div>
        </div>
        <button class="button" type="submit">Schedule price</button>
    </form>
    <aside class="card"><h2>Unit economics guardrail</h2><div class="list-row"><span>ALOC plan cost</span><strong>{{ $economics['provider_plan'] ?? 'Not configured' }}</strong></div><div class="list-row"><span>Estimated cost/learner</span><strong>{{ $economics['cost_per_learner'] ?? '—' }}</strong></div><div class="list-row"><span>Target gross margin</span><strong>{{ $economics['target_margin'] ?? '80%' }}</strong></div><div class="notice notice-warning"><strong>L3 explanations are excluded from the base allowance.</strong> Each explanation consumes substantially more provider credits and should use a separate add-on.</div></aside>
</div>
<section class="card section"><h2>Price history</h2><div class="table-wrap"><table><thead><tr><th>Audience</th><th>Price</th><th>Allowance</th><th>Effective from</th><th>Status</th></tr></thead><tbody>@foreach(($prices ?? []) as $price)<tr><td>{{ ucfirst($price['audience']) }}</td><td>{{ $price['formatted_amount'] }}</td><td>{{ $price['credit_allowance'] }} credits</td><td>{{ $price['effective_from'] }}</td><td><x-status-badge :status="$price['status']" /></td></tr>@endforeach</tbody></table></div></section>
@endsection
