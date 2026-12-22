@extends('layouts.app')
@section('title', 'Integrations')
@section('content')
<header class="page-head"><div><span class="eyebrow">Platform settings</span><h1>Integrations</h1><p class="lede">Connect assessment content and payments without exposing credentials after they are saved.</p></div></header>
<section class="integration-grid" aria-label="Integration settings">
    <article class="card integration-card">
        <div class="integration-heading"><div class="integration-icon" aria-hidden="true">A</div><div><span class="eyebrow">Assessment content</span><h2>ALOC</h2></div><x-status-badge :status="$aloc['enabled'] && $aloc['configured'] ? 'active' : 'pending'" /></div>
        <p class="muted">Provides WAEC, JAMB and NECO questions. The API key is encrypted and is never returned to the browser.</p>
        <form method="POST" action="{{ route('operator.integrations.aloc') }}" class="stack">@csrf @method('PUT')
            <div class="field"><label for="aloc_base_url">API base URL</label><input id="aloc_base_url" name="base_url" type="url" value="{{ old('base_url', $aloc['base_url']) }}" required inputmode="url"></div>
            <div class="field"><label for="aloc_api_key">API key</label><div class="secret-field"><input id="aloc_api_key" name="api_key" type="password" autocomplete="new-password" placeholder="{{ $aloc['configured'] ? 'Stored securely — enter only to replace' : 'Paste your ALOC API key' }}"><button type="button" class="secret-toggle" data-secret-toggle="aloc_api_key" aria-label="Show API key">Show</button></div><small>Leaving this empty preserves the stored key.</small></div>
            <label class="switch-row"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $aloc['enabled']))><span><strong>Enable ALOC for new practice sessions</strong><small>Turn this on only after saving a valid key.</small></span></label>
            <button class="button" type="submit">Save ALOC configuration</button>
        </form>
        @if($aloc['updated_at'])<p class="settings-meta">Last updated {{ $aloc['updated_at'] }}</p>@endif
    </article>

    <article class="card integration-card">
        <div class="integration-heading"><div class="integration-icon integration-icon-wave" aria-hidden="true">F</div><div><span class="eyebrow">Payments</span><h2>Flutterwave</h2></div><x-status-badge :status="$flutterwave['configured'] ? 'active' : 'pending'" /></div>
        <p class="muted">Collects independent learner subscriptions. Card details remain with Flutterwave.</p>
        <form method="POST" action="{{ route('operator.integrations.flutterwave') }}" class="stack">@csrf @method('PUT')
            <div class="field"><label for="flutterwave_mode">Mode</label><select id="flutterwave_mode" name="mode" required><option value="test" @selected(old('mode', $flutterwave['mode']) === 'test')>Test</option><option value="live" @selected(old('mode', $flutterwave['mode']) === 'live')>Live</option></select></div>
            @foreach([['public_key','Public key'],['secret_key','Secret key'],['webhook_secret','Webhook secret hash']] as [$field,$label])
                <div class="field"><label for="{{ $field }}">{{ $label }}</label><div class="secret-field"><input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" placeholder="{{ $flutterwave['configured'] ? 'Stored securely — enter only to replace' : 'Enter '.$label }}"><button type="button" class="secret-toggle" data-secret-toggle="{{ $field }}" aria-label="Show {{ strtolower($label) }}">Show</button></div></div>
            @endforeach
            <button class="button" type="submit">Save Flutterwave configuration</button>
        </form>
        <div class="integration-note"><strong>Webhook URL</strong><code>{{ url('/api/v1/webhooks/flutterwave') }}</code><span>Use the same secret hash in your Flutterwave dashboard.</span></div>
        @if($flutterwave['updated_at'])<p class="settings-meta">Last updated {{ $flutterwave['updated_at'] }}</p>@endif
    </article>
</section>
@endsection
