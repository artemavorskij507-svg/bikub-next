@extends('layouts.account-shell')
@section('title', __('account_ui.support.create_title'))
@section('content')
<nav class="bkb-breadcrumbs"><a href="{{ route('account.dashboard') }}">{{ __('account_ui.common.account') }}</a><span>/</span><a href="{{ route('account.support.index') }}">{{ __('account_ui.support.title') }}</a><span>/</span><span>{{ __('account_ui.support.create_title') }}</span></nav>
<header class="bkb-page-header fade-up"><div><p class="bkb-eyebrow">{{ __('account_ui.support.eyebrow') }}</p><h1 class="bkb-page-title">{{ __('account_ui.support.create_title') }}</h1><p class="bkb-page-sub">{{ __('account_ui.support.create_subtitle') }}</p></div></header>
<section class="bkb-card fade-up fade-up-1" style="max-width:720px;padding:clamp(1rem,3vw,1.5rem)">
<form class="shell-form" method="post" action="{{ route('account.support.store') }}">@csrf
<label>{{ __('account_ui.support.order_label') }}
<select name="order_id"><option value="">{{ __('account_ui.support.order_none') }}</option>@foreach($orders as $ownedOrder)<option value="{{ $ownedOrder->id }}" @selected((string) old('order_id', $order?->id) === (string) $ownedOrder->id)>{{ $ownedOrder->order_number }} · {{ __('account_ui.support.status.'.$ownedOrder->status->value) }}</option>@endforeach</select></label>
@error('order_id')<p class="bkb-form-error">{{ $message }}</p>@enderror
<label>{{ __('account_ui.support.subject') }} *<input name="subject" required maxlength="255" placeholder="{{ __('account_ui.support.subject_placeholder') }}" value="{{ old('subject') }}"></label>
<label>{{ __('account_ui.support.category') }} *<select name="category" required>@foreach(['customer_question','delivery_issue','payment_issue','account_access','other'] as $category)<option value="{{ $category }}" @selected(old('category','customer_question')===$category)>{{ __('account_ui.support.categories.'.$category) }}</option>@endforeach</select></label>
<label>{{ __('account_ui.support.message') }} *<textarea name="summary" required rows="8" maxlength="5000" placeholder="{{ __('account_ui.support.message_placeholder') }}">{{ old('summary') }}</textarea></label>
@error('summary')<p class="bkb-form-error">{{ $message }}</p>@enderror
<div style="display:flex;gap:.75rem;flex-wrap:wrap"><button type="submit" class="btn-primary">{{ __('account_ui.support.submit') }}</button><a class="btn-secondary" href="{{ route('account.support.index') }}">{{ __('account_ui.support.cancel') }}</a></div>
</form></section>
@endsection
