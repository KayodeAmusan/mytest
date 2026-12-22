@extends('layouts.app')
@section('title', 'Request past-question access')
@section('content')
<header class="page-head"><div><span class="eyebrow">Access request</span><h1>Choose your exam preparation</h1><p class="lede">Your class teacher or school administrator will review this request. Approved access is billed to your school at its agreed monthly price.</p></div></header>
<form class="card stack" method="post" action="{{ $submitUrl ?? route('student.access.store') }}">
    @csrf
    <fieldset style="border:0;padding:0;margin:0">
        <legend class="legend">Exam bodies</legend>
        <p class="muted">Choose one or more examinations.</p>
        <div class="check-grid">
            @foreach(['jamb' => 'JAMB / UTME', 'waec' => 'WAEC / WASSCE', 'neco' => 'NECO SSCE'] as $value => $label)
                <label class="check-card"><input type="checkbox" name="exam_bodies[]" value="{{ $value }}" @checked(in_array($value, old('exam_bodies', [])))><span><strong>{{ $label }}</strong><small class="muted" style="display:block">Past questions and topic analytics</small></span></label>
            @endforeach
        </div>
    </fieldset>
    <div class="form-grid">
        <div class="field"><label for="target_date">Target examination date</label><input id="target_date" name="target_date" type="date" value="{{ old('target_date') }}"></div>
        <div class="field"><label for="monthly_price">Estimated monthly price</label><input id="monthly_price" value="{{ $formattedPrice ?? '₦500' }}" readonly aria-describedby="price-note"><small id="price-note">The final price is recorded when approval is granted.</small></div>
        <div class="field field-full"><label for="request_note">What do you want to improve?</label><textarea id="request_note" name="request_note" maxlength="1000" placeholder="For example: I want to improve Mathematics before JAMB.">{{ old('request_note') }}</textarea></div>
    </div>
    <div class="notice notice-warning"><strong>Approval does not happen automatically.</strong> Your school can reject the request or approve only selected examination bodies.</div>
    <div class="cluster"><button class="button" type="submit">Send request</button><a class="button button-secondary" href="{{ route('student.dashboard') }}">Cancel</a></div>
</form>
@endsection
