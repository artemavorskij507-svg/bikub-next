@extends('layouts.account-shell')
@section('title', __('account_utility.notifications'))
@section('content')
<nav class="bkb-breadcrumbs"><a href="{{ route('account.dashboard') }}">{{ __('account_utility.account') }}</a><span>/</span><span>{{ __('account_utility.notifications') }}</span></nav>
<div class="bkb-page-header"><div><h1 class="bkb-page-title">{{ __('account_utility.notifications') }}</h1><p class="bkb-page-sub">{{ __('account_utility.notifications_sub') }}</p></div></div>
@forelse($notifications as $n)<div class="bkb-notif-row"><div class="bkb-notif-body"><div class="bkb-notif-title">{{ $n->data['title'] ?? __('account_utility.notification') }}</div><div style="color:var(--muted)">{{ $n->data['message'] ?? '' }}</div><div class="bkb-notif-time">{{ $n->created_at->diffForHumans() }}</div></div>@if(!$n->read_at)<form method="POST" action="{{ route('account.notifications.read', $n->id) }}">@csrf<button class="btn-secondary btn-sm">{{ __('account_utility.mark_read') }}</button></form>@endif</div>@empty<div class="bkb-empty bkb-card"><h2>{{ __('account_utility.no_notifications') }}</h2><p>{{ __('account_utility.no_notifications_help') }}</p></div>@endforelse
@if($notifications->hasPages())<div style="margin-top:1rem">{{ $notifications->links() }}</div>@endif
@endsection
