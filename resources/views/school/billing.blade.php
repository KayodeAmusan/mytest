@extends('layouts.app')
@section('title', 'School billing')
@section('content')
<header class="page-head"><div><span class="eyebrow">School administration</span><h1>Past Questions billing</h1><p class="lede">Charges come from approved active learner entitlements—not logins or unfinished requests. Every line retains the price that was approved.</p></div><a class="button button-secondary" href="{{ url('/school/billing/export') }}">Export invoice CSV</a></header>
<section class="grid grid-4">
    <x-stat-card label="Billable learners" :value="$summary['billable_learners'] ?? 0" detail="Current billing cycle" />
    <x-stat-card label="Pending requests" :value="$summary['pending_requests'] ?? 0" detail="Awaiting approval" />
    <x-stat-card label="Current invoice" :value="$summary['invoice_total'] ?? '₦0'" :detail="$summary['billing_period'] ?? 'This month'" />
    <x-stat-card label="Monthly seat cap" :value="$summary['seat_cap'] ?? 'Not set'" detail="Teacher approvals stop at this cap" />
</section>
<section class="card section"><div class="section-head"><div><h2>Invoice preview</h2><p class="muted">Finalised invoices are immutable and remain available for reconciliation.</p></div><x-status-badge :status="$invoice['status'] ?? 'pending'" /></div><div class="table-wrap"><table><thead><tr><th>Learner</th><th>Class</th><th>Exam access</th><th>Approved by</th><th>Active from</th><th>Amount</th></tr></thead><tbody>@forelse(($invoice['lines'] ?? []) as $line)<tr><td>{{ $line['learner'] }}</td><td>{{ $line['class'] }}</td><td>{{ strtoupper(implode(', ', $line['exam_bodies'] ?? [])) }}</td><td>{{ $line['approver'] }}</td><td>{{ $line['active_from'] }}</td><td><strong>{{ $line['amount'] }}</strong></td></tr>@empty<tr><td colspan="6">There are no billable entitlements in this period.</td></tr>@endforelse</tbody><tfoot><tr><th colspan="5">Total</th><th>{{ $invoice['total'] ?? '₦0' }}</th></tr></tfoot></table></div></section>
<section class="notice notice-warning section"><strong>Financial control:</strong> A class teacher may approve access only when your school has enabled teacher approvals and the monthly seat cap has not been reached. School administrators can suspend future renewals without deleting learning history.</section>
@endsection
