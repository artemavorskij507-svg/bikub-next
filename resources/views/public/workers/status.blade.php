<x-public-worker.shell :title="__('bikube.worker_apply.status_card_title').' · BiKuBe'">
    <section class="hero reveal" style="min-height:auto;padding:clamp(20px,4vw,34px)">
        <span class="kicker">{{ __('bikube.worker_apply.status_card_kicker') }}</span>
        <h1 style="font-size:clamp(28px,5vw,46px)">{{ __('bikube.worker_apply.status_card_title') }}</h1>
        <p class="lead">{{ __('bikube.worker_apply.status_card_lead') }}</p>
    </section>

    <section class="card reveal" style="margin-top:16px;display:grid;gap:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <div>
                <span class="muted" style="font-size:13px">{{ str_replace([':id', ':date'], [$application->id, $application->created_at->format('d.m.Y')], __('bikube.worker_apply.status_card_ref')) }}</span>
                <h2 style="margin:6px 0 0">{{ $application->humanStatusLabel() }}</h2>
            </div>
            <span class="kicker" style="background:rgba(156,255,63,.12);border-color:rgba(156,255,63,.3)">{{ __('bikube.worker_apply.status_type_'.$application->worker_type) }}</span>
        </div>
        <p class="muted" style="margin:0">{{ $application->nextStepLabel() }}</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a class="button" href="{{ route('worker.applicant.dashboard') }}">{{ __('bikube.worker_apply.status_card_open_portal') }}</a>
            <a class="ghost-button" href="{{ route('worker.applicant.status') }}">{{ __('bikube.worker_apply.status_card_detail') }}</a>
        </div>
    </section>

    <section class="card warn reveal" style="margin-top:16px">
        {{ __('bikube.worker_apply.status_card_boundary') }}
    </section>
</x-public-worker.shell>
