<x-public-worker.shell :title="__('bikube.worker_apply.received_title')">
    <section class="hero reveal" style="min-height:auto;padding:clamp(20px,4vw,34px)">
        <span class="kicker">{{ __('bikube.worker_apply.received_kicker') }}</span>
        <h1 style="font-size:clamp(30px,5vw,52px)">{{ __('bikube.worker_apply.received_title') }}</h1>
        <p class="lead">{{ __('bikube.worker_apply.received_body') }}</p>
    </section>

    <section class="card reveal" style="margin-top:16px;border-color:rgba(156,255,63,.32);background:rgba(156,255,63,.05)">
        <strong>{{ __('bikube.worker_apply.received_howto_title') }}</strong>
        <p class="muted" style="margin:8px 0 0">
            @if(session('worker_duplicate_found'))
                Мы нашли ранее поданную заявку с этими данными — новая создана не была. Проверьте почту {{ session('worker_email') }}, туда пришла ссылка для входа в портал заявителя.
            @elseif(auth()->check())
                {{ __('bikube.worker_apply.received_howto_new_account') }}
            @else
                {{ __('bikube.worker_apply.received_howto_existing_account') }}
            @endif
        </p>
    </section>

    <section class="grid reveal" style="margin-top:16px">
        @foreach(['step_dashboard','step_documents','step_contract','step_owner'] as $step)
            <article class="card"><h3>{{ __('bikube.worker_apply.'.$step) }}</h3></article>
        @endforeach
    </section>

    <section class="card warn reveal" style="margin-top:16px">
        <strong>{{ __('bikube.worker_apply.safe_title') }}</strong><br>
        {{ __('bikube.worker_apply.received_boundary') }}
    </section>

    <p style="margin-top:18px;display:flex;gap:12px;flex-wrap:wrap">
        <a class="button" href="{{ route('worker.applicant.dashboard') }}">{{ __('bikube.worker_apply.open_dashboard') }}</a>
        <a class="ghost-button" href="mailto:support@bikube.no">{{ __('bikube.worker_apply.contact_support') }}</a>
    </p>
</x-public-worker.shell>
