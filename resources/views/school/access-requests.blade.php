@extends('layouts.app')
@section('title', 'Access approvals')
@section('content')
<header class="page-head"><div><span class="eyebrow">School approvals</span><h1>Past Questions requests</h1><p class="lede">Approve only learners you are authorised to manage. The effective price and invoice impact are shown before confirmation.</p></div><span class="badge badge-info">{{ $seatUsage ?? 0 }} of {{ $seatCap ?? '∞' }} seats used</span></header>
<section class="card"><div class="table-wrap"><table><thead><tr><th>Learner</th><th>Class</th><th>Requested access</th><th>Monthly price</th><th>Requested</th><th>Action</th></tr></thead><tbody>
@forelse(($requests ?? []) as $request)
<tr><td><strong>{{ $request['learner'] }}</strong></td><td>{{ $request['class'] }}</td><td>{{ strtoupper(implode(', ', $request['exam_bodies'] ?? [])) }}</td><td>{{ $request['formatted_price'] ?? '₦500' }}</td><td>{{ $request['requested_at'] }}</td><td><div class="cluster"><form method="post" action="{{ $request['approve_url'] ?? url('/school/access-requests/'.$request['id'].'/approve') }}">@csrf<button class="button button-small" type="submit" data-confirm="Approve this learner at the displayed monthly price?">Approve</button></form><form method="post" action="{{ $request['reject_url'] ?? url('/school/access-requests/'.$request['id'].'/reject') }}">@csrf<button class="button button-secondary button-small" type="submit">Reject</button></form></div></td></tr>
@empty<tr><td colspan="6">There are no pending requests within your assigned classes.</td></tr>@endforelse
</tbody></table></div></section>
<section class="notice notice-warning section"><strong>Approval creates financial responsibility.</strong> Class teachers can approve only when the school administrator has enabled delegated approval and the monthly seat cap has capacity. Every decision is audited.</section>
@endsection
