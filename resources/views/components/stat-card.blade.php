@props(['label', 'value', 'detail' => null, 'trend' => null])
<article class="card stat-card">
    <span class="muted">{{ $label }}</span>
    <strong>{{ $value }}</strong>
    @if($trend)<span class="trend">{{ $trend }}</span>@elseif($detail)<small class="muted">{{ $detail }}</small>@endif
</article>
