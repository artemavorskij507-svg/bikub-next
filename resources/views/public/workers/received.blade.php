<x-public-worker.shell :title="__('bikube.worker_apply.received_title')">
    <section class="hero">
        <span class="kicker">{{ __('bikube.worker_apply.received_kicker') }}</span>
        <h1>{{ __('bikube.worker_apply.received_title') }}</h1>
        <p class="lead">{{ __('bikube.worker_apply.received_body') }}</p>
    </section>
    <section class="card warn">{{ __('bikube.worker_apply.mail_log_warning') }}</section>
    <section class="grid">
        @foreach(['step_dashboard','step_documents','step_contract','step_owner'] as $step)
            <article class="card"><h3>{{ __('bikube.worker_apply.'.$step) }}</h3></article>
        @endforeach
    </section>
    <section class="card" style="border-color:rgba(156,255,63,.35);background:rgba(156,255,63,.06)">
        <h3 style="margin:0 0 8px">Check your e-mail</h3>
        <p style="margin:0;color:var(--muted)">We sent an access link to <strong>{{ session('worker_email') }}</strong>. Open it to confirm your address and enter your applicant portal — this page's dashboard link cannot log you in directly.</p>
    </section>
</x-public-worker.shell>
