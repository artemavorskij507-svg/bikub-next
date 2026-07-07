<x-public-worker.shell :title="__('bikube.worker_apply.dashboard_title')">
    @php
        $contractStatus = $application ? data_get($application->metadata, 'partner_contract_status', 'draft_pending') : 'not_started';
        $ownerStatus = $application ? data_get($application->metadata, 'owner_activation_status', 'pending') : 'not_started';
        $documentsReady = $application ? $application->documents()->whereIn('status', ['submitted', 'approved'])->exists() : false;
        $isSigned = $contractStatus === 'signed';
        $isApproved = str($ownerStatus)->contains('approved');
        $steps = [
            ['key' => 'start', 'label' => 'Старт', 'body' => 'Кабинет заявителя'],
            ['key' => 'data', 'label' => 'Данные', 'body' => 'Имя, зона, контакт'],
            ['key' => 'phone', 'label' => 'Контакт', 'body' => 'Телефон и e-mail'],
            ['key' => 'documents', 'label' => 'Документы', 'body' => 'Приватная загрузка'],
            ['key' => 'review', 'label' => 'Проверка', 'body' => 'Admin review'],
            ['key' => 'contract', 'label' => 'Контракт', 'body' => 'Typed acceptance'],
            ['key' => 'ready', 'label' => 'Готово', 'body' => 'Controlled pilot'],
        ];
    @endphp

    <section class="onboarding-hero reveal">
        <div class="hero-main">
            <span class="kicker">BIKUBE WORKER OS / NARVIK PILOT</span>
            <h1>Портал заявителя</h1>
            <p>Пошаговый путь кандидата: заявка → документы → проверка → договор → controlled pilot access.</p>
            <div class="hero-actions">
                @if(! $application)
                    <button class="button" type="button" data-open-apply>Начать заявку</button>
                @else
                    <a class="button" href="{{ route('worker.applicant.documents') }}">Продолжить</a>
                    <a class="ghost-button" href="{{ route('worker.applicant.status') }}">Статус</a>
                @endif
            </div>
        </div>
        <aside class="hero-status" aria-label="Applicant status">
            <div class="status-chip">{{ $application ? 'Application #'.$application->id : 'Новая заявка' }}</div>
            <strong>{{ $application ? str($application->status)->replace('_',' ')->title() : 'Ready to start' }}</strong>
            <small>Деньги, dispatch и payout не включаются автоматически.</small>
        </aside>
        <div class="ambient ambient-a" aria-hidden="true"></div>
        <div class="ambient ambient-b" aria-hidden="true"></div>
    </section>

    @if(session('status'))<section class="card warn reveal">{{ session('status') }}</section>@endif

    <section class="compact-chain reveal">
        <div class="chain-head">
            <span class="kicker">APPLICATION CHAIN</span>
            <h2>Этапы заявки</h2>
        </div>
        <div class="chain-grid">
            @foreach($steps as $index => $step)
                @php($done = $application && ($index <= 1 || ($step['key'] === 'documents' && $documentsReady) || ($step['key'] === 'contract' && $isSigned) || ($step['key'] === 'ready' && $isApproved)))
                <article class="chain-step {{ $done ? 'done' : '' }}">
                    <span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <b>{{ $step['label'] }}</b>
                    <small>{{ $step['body'] }}</small>
                </article>
            @endforeach
        </div>
    </section>

    @if(! $application)
        <section class="start-panel reveal" data-start-panel>
            <div>
                <span class="kicker">START HERE</span>
                <h2>Заполнить заявку прямо здесь</h2>
                <p>Без перехода на /become-worker. SMS и e-mail verification подключены к серверному flow: телефон подтверждается кодом, e-mail — signed ссылкой.</p>
            </div>
            <button class="button" type="button" data-open-apply>Начать заявку</button>
        </section>

        <form class="embedded-apply" method="post" action="{{ route('worker.applicant.apply.store') }}" data-embedded-apply hidden>
            @csrf
            <input type="hidden" name="worker_type" value="courier">
            <input type="hidden" name="capabilities[]" value="errands">
            <input type="hidden" name="email" value="{{ auth()->user()->email }}">
            <input type="hidden" name="vehicle_type" value="no_vehicle">

            <section class="wizard-step active" data-wizard-step="0">
                <span class="kicker">01 / ДАННЫЕ</span>
                <h2>Основные данные</h2>
                <div class="field-grid">
                    <label>Полное имя<input name="name" value="{{ old('name', auth()->user()->name) }}" required></label>
                    <label>Зона работы<input name="desired_service_area" value="{{ old('desired_service_area', 'Narvik / Ballangen') }}"></label>
                    <label>Опыт / доступность<textarea name="experience_notes" placeholder="Когда доступен, какой транспорт, какие задачи безопасны для пилота">{{ old('experience_notes') }}</textarea></label>
                </div>
                <div class="wizard-actions"><button class="button" type="button" data-next>Далее</button></div>
            </section>

            <section class="wizard-step" data-wizard-step="1">
                <span class="kicker">02 / КОНТАКТ</span>
                <h2>Телефон и доступ</h2>
                <div class="contact-layout">
                    <div class="field-grid">
                        <label>Телефон<input name="phone" data-phone-input value="{{ old('phone') }}" placeholder="+47 ..."></label>
                        <label>E-mail<input value="{{ auth()->user()->email }}" readonly></label>
                        <label>Пароль создан системой<input data-generated-password type="text" readonly></label>
                    </div>
                    <aside class="otp-card">
                        <strong>Подтверждение номера</strong>
                        <p>Код отправляется через подключённый SMS provider.</p>
                        <button type="button" class="ghost-button" data-generate-code>Подтвердить номер</button>
                        <label>4-значный код<input data-code-input inputmode="numeric" maxlength="4" placeholder="0000"></label>
                        <small data-code-status>Код ещё не создан.</small>
                    </aside>
                </div>
                <div class="wizard-actions"><button class="ghost-button" type="button" data-prev>Назад</button><button class="button" type="button" data-next>Далее</button></div>
            </section>

            <section class="wizard-step" data-wizard-step="2">
                <span class="kicker">03 / ДОКУМЕНТЫ</span>
                <h2>Документы и отправка</h2>
                <div class="upload-preview">
                    <div class="upload-tile">ID / паспорт</div>
                    <div class="upload-tile">Right-to-work</div>
                    <div class="upload-tile">Tax review</div>
                </div>
                <p class="muted">После отправки заявки система создаст приватный checklist. Файлы будут загружаться через private document portal.</p>
                <label class="check"><input type="checkbox" name="compliance_acknowledged" value="1" required><span>Я понимаю: это заявка и договорная проверка, не трудоустройство, не BankID/e-sign, не payout approval и не dispatch eligibility.</span></label>
                @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
                <div class="wizard-actions"><button class="ghost-button" type="button" data-prev>Назад</button><button class="button">Отправить заявку в админку</button></div>
            </section>
        </form>
    @else
        <section class="status-board reveal">
            <article class="status-hero">
                <span class="kicker">APPLICATION #{{ $application->id }}</span>
                <h2>{{ $application->name }}</h2>
                <p>{{ $application->email }}</p>
                <small>Статус: {{ str($application->status)->replace('_',' ')->title() }}</small>
            </article>
            <article class="wait-card">
                @if(! $documentsReady)
                    <h3>Следующий шаг: документы</h3>
                    <p>Загрузи приватные документы. После этого админ сможет проверить заявку.</p>
                    <a class="button" href="{{ route('worker.applicant.documents') }}">Загрузить документы</a>
                @elseif(! $isSigned)
                    <h3>Ожидание проверки / контракт</h3>
                    <p>После решения админа здесь будет доступен partner contract для typed acceptance.</p>
                    <a class="ghost-button" href="{{ route('worker.applicant.contract') }}">Проверить договор</a>
                @elseif(! $isApproved)
                    <h3>Контракт подписан — ждём owner approval</h3>
                    <p>Dispatch/payout остаются заблокированы до отдельных gates.</p>
                    <a class="ghost-button" href="{{ route('worker.applicant.status') }}">Статус</a>
                @else
                    <h3>Controlled pilot approved</h3>
                    <p>Можно перейти в рабочий кабинет. Это не включает payout или автоматический dispatch.</p>
                    <a class="button" href="{{ route('worker.dashboard') }}">Рабочий кабинет</a>
                @endif
            </article>
        </section>
    @endif

    <style>
        .onboarding-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px;align-items:stretch;border:1px solid var(--line);border-radius:30px;background:linear-gradient(145deg,rgba(15,23,42,.92),rgba(5,13,25,.82)),url('{{ asset('images/bikube/worker/applicant-ambient.webp') }}') right center/contain no-repeat;box-shadow:var(--shadow);padding:clamp(20px,3.4vw,36px);min-height:0}.hero-main{position:relative;z-index:1}.hero-main h1{font-size:clamp(34px,5vw,64px);line-height:.95;letter-spacing:-.065em;margin:12px 0 12px}.hero-main p{max-width:760px;color:#bed1e7;font-size:clamp(15px,1.6vw,18px);line-height:1.55}.hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px}.hero-status{position:relative;z-index:1;border:1px solid rgba(255,255,255,.1);border-radius:26px;background:rgba(255,255,255,.035);padding:20px;display:flex;flex-direction:column;justify-content:space-between;min-height:210px}.hero-status .status-chip{display:inline-flex;width:max-content;border:1px solid rgba(156,255,63,.35);border-radius:999px;padding:7px 10px;color:#dfffd3;font-size:12px;font-weight:900}.hero-status strong{font-size:28px;letter-spacing:-.04em}.hero-status small{color:var(--muted);line-height:1.55}.ambient{position:absolute;pointer-events:none;border-radius:999px;filter:blur(.2px);opacity:.5}.ambient-a{right:5%;bottom:-80px;width:270px;height:270px;background:radial-gradient(circle,rgba(156,255,63,.15),transparent 68%);animation:softPulse 9s ease-in-out infinite}.ambient-b{right:260px;top:20px;width:150px;height:150px;border:1px dashed rgba(156,255,63,.25);animation:spinSoft 28s linear infinite}.compact-chain{margin-top:16px;border:1px solid var(--line);border-radius:30px;background:rgba(9,18,32,.7);padding:20px;box-shadow:var(--shadow)}.chain-head{display:flex;justify-content:space-between;gap:16px;align-items:end;margin-bottom:14px}.chain-head h2{font-size:clamp(24px,3vw,36px);letter-spacing:-.055em;margin:0}.chain-grid{display:grid;grid-template-columns:repeat(7,minmax(120px,1fr));gap:10px;overflow:auto;padding-bottom:4px}.chain-step{min-height:126px;border:1px solid var(--line);border-radius:22px;background:rgba(255,255,255,.025);padding:12px}.chain-step.done{border-color:rgba(156,255,63,.45);background:rgba(156,255,63,.08)}.chain-step span{display:grid;place-items:center;width:34px;height:34px;border-radius:12px;background:rgba(156,255,63,.12);color:#eaffd7;font-weight:950}.chain-step b{display:block;margin:12px 0 5px}.chain-step small{color:var(--muted);line-height:1.35}.start-panel{display:grid;grid-template-columns:1fr auto;gap:18px;align-items:center;margin-top:16px;border:1px solid rgba(156,255,63,.28);border-radius:30px;background:linear-gradient(135deg,rgba(156,255,63,.1),rgba(34,211,238,.045));padding:24px}.start-panel h2{font-size:clamp(24px,3vw,38px);margin:8px 0;letter-spacing:-.05em}.start-panel p{color:#bad0e8;line-height:1.6}.embedded-apply{margin-top:16px;border:1px solid var(--line);border-radius:30px;background:rgba(9,18,32,.78);padding:clamp(18px,3vw,30px);box-shadow:var(--shadow)}.embedded-apply.is-open{animation:panelIn .42s ease both}.wizard-step{display:none}.wizard-step.active{display:block;animation:panelIn .42s ease both}.wizard-step h2{font-size:clamp(26px,3.5vw,42px);letter-spacing:-.055em}.field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field-grid label:has(textarea){grid-column:1/-1}.contact-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:18px}.otp-card{border:1px solid var(--line);border-radius:24px;background:rgba(2,6,23,.35);padding:18px}.otp-card p,.muted{color:var(--muted);line-height:1.55}.upload-preview{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.upload-tile{min-height:110px;border:1px dashed rgba(156,255,63,.35);border-radius:22px;display:grid;place-items:center;color:#dfffd3;background:rgba(156,255,63,.055);font-weight:900}.wizard-actions{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px}.status-board{display:grid;grid-template-columns:.95fr 1.05fr;gap:16px;margin-top:16px}.status-hero,.wait-card{border:1px solid var(--line);border-radius:30px;background:var(--panel);padding:24px;box-shadow:var(--shadow)}.status-hero h2,.wait-card h3{font-size:clamp(26px,3.5vw,42px);letter-spacing:-.055em;margin:10px 0}.wait-card p{color:#bad0e8;line-height:1.65}.check{margin-top:18px}@keyframes spinSoft{to{transform:rotate(360deg)}}@keyframes softPulse{0%,100%{opacity:.45;transform:scale(1)}50%{opacity:.75;transform:scale(1.06)}}@keyframes panelIn{from{opacity:0;transform:translateY(14px) scale(.99)}to{opacity:1;transform:none}}@media(max-width:900px){.onboarding-hero,.start-panel,.contact-layout,.status-board{grid-template-columns:1fr}.hero-status{min-height:auto}.chain-grid{grid-template-columns:repeat(7,132px)}.field-grid,.upload-preview{grid-template-columns:1fr}.start-panel .button{width:100%}.ambient-b{display:none}}@media(max-width:560px){.onboarding-hero{border-radius:24px;padding:18px}.hero-main h1{font-size:38px}.chain-step{min-height:116px}.compact-chain{padding:14px}}
    </style>
    <script>
    (() => {
        const openButtons = document.querySelectorAll('[data-open-apply]');
        const startPanel = document.querySelector('[data-start-panel]');
        const form = document.querySelector('[data-embedded-apply]');
        const steps = form ? [...form.querySelectorAll('[data-wizard-step]')] : [];
        let current = 0;
        const password = document.querySelector('[data-generated-password]');
        const codeStatus = document.querySelector('[data-code-status]');
        const phoneInput = document.querySelector('[data-phone-input]');
        const codeInput = document.querySelector('[data-code-input]');
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const show = (index) => { current = Math.max(0, Math.min(index, steps.length - 1)); steps.forEach((step, i) => step.classList.toggle('active', i === current)); };
        if (password) password.value = 'BKB-' + Math.random().toString(36).slice(2, 8).toUpperCase();
        openButtons.forEach((button) => button.addEventListener('click', () => {
            if (!form) return;
            startPanel?.setAttribute('hidden', 'hidden');
            form.hidden = false;
            form.classList.add('is-open');
            form.scrollIntoView({behavior:'smooth', block:'start'});
            show(0);
        }));
        form?.addEventListener('click', (event) => {
            if (event.target.closest('[data-next]')) show(current + 1);
            if (event.target.closest('[data-prev]')) show(current - 1);
            if (event.target.closest('[data-generate-code]')) {
                const phone = phoneInput?.value?.trim();
                if (!phone) { codeStatus.textContent = 'Введите телефон перед отправкой кода.'; return; }
                codeStatus.textContent = 'Отправляем SMS...';
                fetch('{{ route('worker.applicant.phone.send-code') }}', {
                    method: 'POST',
                    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': token,'Accept':'application/json'},
                    body: JSON.stringify({phone})
                }).then(async (response) => {
                    if (!response.ok) throw new Error((await response.json()).message || 'SMS failed');
                    codeStatus.textContent = 'SMS отправлена. Введите 4-значный код.';
                }).catch((error) => { codeStatus.textContent = error.message || 'Не удалось отправить SMS.'; });
            }
            if (codeInput && event.target.closest('[data-next]') && current === 1 && codeInput.value.length === 4) {
                fetch('{{ route('worker.applicant.phone.verify') }}', {
                    method: 'POST',
                    headers: {'Content-Type':'application/json','X-CSRF-TOKEN': token,'Accept':'application/json'},
                    body: JSON.stringify({code: codeInput.value})
                }).then(async (response) => {
                    if (!response.ok) throw new Error((await response.json()).message || 'Invalid code');
                    codeStatus.textContent = 'Телефон подтверждён.';
                }).catch((error) => { codeStatus.textContent = error.message || 'Код не подтверждён.'; });
            }
        });
    })();
    </script>
</x-public-worker.shell>
