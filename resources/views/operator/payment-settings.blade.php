@extends('layouts.app')
@section('title', 'Flutterwave settings')
@section('content')
<header class="page-head"><div><span class="eyebrow">Payments</span><h1>Flutterwave configuration</h1><p class="lede">Keys are encrypted at rest and are never displayed after saving.</p></div></header>
<section class="card" style="max-width:760px">
    <div class="notice {{ $configured ? '' : 'notice-danger' }}"><strong>Status:</strong> {{ $configured ? 'Configured' : 'Not configured' }}</div>
    <form method="POST" action="{{ route('operator.payments.update') }}" class="stack">@csrf @method('PUT')
        <label>Mode<select name="mode" required><option value="test" @selected($mode === 'test')>Test</option><option value="live" @selected($mode === 'live')>Live</option></select></label>
        <label>Public key<input type="password" name="public_key" autocomplete="new-password" placeholder="Leave blank to keep the stored key"><small class="muted">Optional for hosted Standard checkout.</small></label>
        <label>Secret key<input type="password" name="secret_key" autocomplete="new-password" placeholder="Leave blank to keep the stored key"></label>
        <label>Webhook secret hash<input type="password" name="webhook_secret" autocomplete="new-password" placeholder="Leave blank to keep the stored secret"></label>
        <button class="button" type="submit">Save encrypted settings</button>
    </form>
    <p class="muted">Configure Flutterwave’s webhook URL as <code>{{ url('/api/v1/webhooks/flutterwave') }}</code> and use the same secret hash entered above.</p>
</section>
@endsection
