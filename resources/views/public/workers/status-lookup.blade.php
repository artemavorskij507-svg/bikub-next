<x-public-worker.shell title="Проверить статус заявки · BiKuBe">
    <section class="hero reveal" style="min-height:auto;padding:clamp(20px,4vw,34px)">
        <span class="kicker">Проверка статуса</span>
        <h1 style="font-size:clamp(28px,5vw,46px)">Проверить статус заявки</h1>
        <p class="lead">Введите e-mail, который вы указали при подаче заявки — если заявка найдена, мы вышлем на него ссылку для входа в портал.</p>
    </section>

    @if(session('status'))
        <section class="card reveal" style="margin-top:16px;border-color:rgba(156,255,63,.35);background:rgba(156,255,63,.06)">{{ session('status') }}</section>
    @endif

    <form method="post" action="{{ route('public.workers.status-lookup.send') }}" class="card reveal" style="margin-top:16px;display:grid;gap:14px;max-width:480px">
        @csrf
        <label>E-mail<input type="email" name="email" required autocomplete="email" placeholder="you@example.com"></label>
        @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
        <button class="button" type="submit">Прислать ссылку на статус</button>
    </form>

    <p class="footer reveal"><a href="{{ route('public.workers.apply') }}" style="color:var(--accent)">← Вернуться к подаче заявки</a></p>
</x-public-worker.shell>
