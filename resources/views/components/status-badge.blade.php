@props(['status'])
@php
    $tone = match(strtolower($status)) {
        'active', 'approved', 'paid', 'completed' => 'success',
        'pending', 'requested', 'due' => 'warning',
        'rejected', 'failed', 'overdue', 'suspended' => 'danger',
        default => 'info',
    };
@endphp
<span {{ $attributes->class(['badge', 'badge-'.$tone]) }}>{{ ucfirst($status) }}</span>
