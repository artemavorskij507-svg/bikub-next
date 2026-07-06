<x-public-worker.shell title="Ваша заявка · BiKuBe">
    <section class="hero reveal" style="min-height:auto;padding:clamp(20px,4vw,34px)">
        <span class="kicker">Портал заявителя</span>
        <h1 style="font-size:clamp(28px,5vw,46px)">У вас уже есть заявка</h1>
        <p class="lead">Повторно подавать заявку не нужно — вот её текущий статус.</p>
    </section>

    <section class="card reveal" style="margin-top:16px;display:grid;gap:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <div>
                <span class="muted" style="font-size:13px">Заявка №{{ $application->id }} · подана {{ $application->created_at->format('d.m.Y') }}</span>
                <h2 style="margin:6px 0 0">{{ $application->humanStatusLabel() }}</h2>
            </div>
            <span class="kicker" style="background:rgba(156,255,63,.12);border-color:rgba(156,255,63,.3)">{{ str($application->worker_type)->title() }}</span>
        </div>
        <p class="muted" style="margin:0">{{ $application->nextStepLabel() }}</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a class="button" href="{{ route('worker.applicant.dashboard') }}">Открыть портал заявителя</a>
            <a class="ghost-button" href="{{ route('worker.applicant.status') }}">Подробный статус</a>
        </div>
    </section>

    <section class="card warn reveal" style="margin-top:16px">
        Это статус заявки на участие в закрытом пилоте BiKuBe. Это не трудоустройство, не BankID-подпись,
        не одобрение выплат и не доступ к диспетчеризации.
    </section>
</x-public-worker.shell>
