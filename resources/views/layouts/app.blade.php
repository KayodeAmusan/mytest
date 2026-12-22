<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        $brand = $brand ?? [];
        $primary = preg_match('/^#[0-9a-fA-F]{6}$/', $brand['primary_color'] ?? '') ? $brand['primary_color'] : '#10B981';
        $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', $brand['secondary_color'] ?? '') ? $brand['secondary_color'] : '#2563EB';
        $brandName = $brand['school_name'] ?? 'Auracle Tutorials';
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Auracle Tutorials assessment and learning analytics portal">
    @include('partials.favicon')
    <title>@yield('title', 'Learning dashboard') · {{ config('app.name', 'Auracle Tutorials') }}</title>
    <style>:root{--brand-primary:{{ $primary }};--brand-secondary:{{ $secondary }}}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="app-shell">
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="{{ $brandName }} dashboard">
                <span class="brand-mark" aria-hidden="true">A</span>
                <span class="brand-copy">{{ $brandName }}<small>Auracle Assessment Hub</small></span>
            </a>
            <nav class="topnav" aria-label="Primary navigation">
                @foreach(($navigation ?? []) as $item)
                    <a href="{{ $item['url'] }}" @if($item['active'] ?? false) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true">{{ strtoupper(substr($viewer['name'] ?? 'A', 0, 1)) }}</span>
                <div><strong>{{ $viewer['name'] ?? 'Auracle user' }}</strong><small>{{ $viewer['role'] ?? 'Learner' }}</small></div>
            </div>
            <button class="mobile-menu-button" type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-navigation"><span class="sr-only">Open navigation</span><span aria-hidden="true">☰</span></button>
        </div>
        <nav id="mobile-navigation" class="mobile-nav" data-mobile-nav aria-label="Mobile navigation" hidden>@foreach(($navigation ?? []) as $item)<a href="{{ $item['url'] }}" @if($item['active'] ?? false) aria-current="page" @endif>{{ $item['label'] }}</a>@endforeach</nav>
    </header>
    <main id="main-content" class="page" tabindex="-1">
        @if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="notice notice-danger" role="alert">{{ session('error') }}</div>@endif
        @if($errors->any())
            <div class="notice notice-danger" role="alert" tabindex="-1">
                <strong>Please correct the following:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="footer">© {{ date('Y') }} Auracle Technologies · Learning activity is private and shared only with authorised users. <a href="{{ url('/privacy') }}">Privacy</a></footer>
</div>
</body>
</html>
