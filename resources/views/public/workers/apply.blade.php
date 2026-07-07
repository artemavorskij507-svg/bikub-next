<x-public-worker.shell :title="__('bikube.worker_apply.title')">
    <section class="hero reveal apply-hero" style="background-image:linear-gradient(115deg,rgba(6,13,25,.94) 18%,rgba(6,13,25,.55) 62%,rgba(6,13,25,.28)),url('{{ asset('images/lk/hero-narvik.jpg') }}');background-size:cover;background-position:center 62%">
        <span class="kicker">{{ __('bikube.worker_apply.kicker') }}</span>
        <h1>{{ __('bikube.worker_apply.title') }}</h1>
        <p class="lead">{{ __('bikube.worker_apply.lead') }}</p>
        <div class="apply-actions">
            <a class="button" href="#apply-flow">{{ __('bikube.worker_apply.start_application') }}</a>
            <a class="ghost-button" href="{{ route('public.workers.status-lookup') }}">{{ __('bikube.worker_apply.check_status_link') }}</a>
        </div>
        <p class="trust-line">{{ __('bikube.worker_apply.trust_line') }}</p>
        <div class="orbit-board" aria-hidden="true">
            <span style="--i:0">01<br><b>{{ __('bikube.worker_apply.step_dashboard') }}</b></span>
            <span style="--i:1">02<br><b>{{ __('bikube.worker_apply.step_documents') }}</b></span>
            <span style="--i:2">03<br><b>{{ __('bikube.worker_apply.step_contract') }}</b></span>
        </div>
    </section>

    <section class="not-grid reveal" aria-label="What this is / is not">
        <article class="not-card is-yes"><span>&#10003;</span>{{ __('bikube.worker_apply.is_pilot') }}</article>
        <article class="not-card"><span>&#10005;</span>{{ __('bikube.worker_apply.not_employment') }}</article>
        <article class="not-card"><span>&#10005;</span>{{ __('bikube.worker_apply.not_dispatch') }}</article>
        <article class="not-card"><span>&#10005;</span>{{ __('bikube.worker_apply.not_payout') }}</article>
        <article class="not-card"><span>&#10005;</span>{{ __('bikube.worker_apply.not_bankid') }}</article>
    </section>

    <section id="pilot-templates" class="template-strip reveal" aria-label="{{ __('bikube.worker_apply.choose_template') }}">
        @foreach(['errands' => 'cap_errands', 'delivery' => 'cap_delivery', 'eco' => 'cap_eco'] as $capability => $key)
            <button type="button" class="template-card" data-template="{{ $capability }}">
                <small>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</small>
                <strong>{{ __('bikube.worker_apply.'.$key) }}</strong>
                <span>{{ __('bikube.worker_apply.template_hint') }}</span>
            </button>
        @endforeach
    </section>

    <form id="apply-flow" class="apply-shell reveal" method="post" action="{{ route('public.workers.store') }}" data-apply-flow>
        @csrf
        <aside class="apply-rail" aria-label="Application steps">
            <button type="button" class="rail-step active" data-step-nav="0"><span>01</span>{{ __('bikube.worker_apply.rail_identity') }}</button>
            <button type="button" class="rail-step" data-step-nav="1"><span>02</span>{{ __('bikube.worker_apply.rail_pilot') }}</button>
            <button type="button" class="rail-step" data-step-nav="2"><span>03</span>{{ __('bikube.worker_apply.rail_confirm') }}</button>
        </aside>

        <section class="apply-panel active" data-step="0">
            <span class="kicker">01 / {{ __('bikube.worker_apply.rail_identity') }}</span>
            <h2>{{ __('bikube.worker_apply.identity_title') }}</h2>
            <div class="field-grid field-grid-2">
                <label>{{ __('bikube.worker_apply.form_first_name') }}<input name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name"></label>
                <label>{{ __('bikube.worker_apply.form_last_name') }}<input name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name"></label>
            </div>
            <div class="field-grid">
                <label>{{ __('bikube.worker_apply.form_email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
                <label class="pw-field">{{ __('bikube.worker_apply.form_password') }}
                    <span class="pw-wrap">
                        <input type="password" name="password" id="apply-password" required minlength="8" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-toggle-password="apply-password" aria-label="Show password">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>
                <label class="pw-field">{{ __('bikube.worker_apply.form_password_confirmation') }}
                    <span class="pw-wrap">
                        <input type="password" name="password_confirmation" id="apply-password-confirmation" required minlength="8" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-toggle-password="apply-password-confirmation" aria-label="Show password">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>
            </div>
            <div class="phone-verify-block" data-phone-verify>
                <label>{{ __('bikube.worker_apply.form_phone') }}
                    <span class="phone-wrap">
                        <input type="tel" name="phone" id="apply-phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+47 xxx xx xxx">
                        <button type="button" class="ghost-button phone-send-btn" data-phone-send>{{ __('bikube.worker_apply.phone_send_code') }}</button>
                    </span>
                </label>
                <div class="phone-code-row" data-phone-code-row hidden>
                    <label>{{ __('bikube.worker_apply.phone_code_label') }}<input type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" id="apply-phone-code" placeholder="0000"></label>
                    <button type="button" class="primary phone-verify-btn" data-phone-verify-btn>{{ __('bikube.worker_apply.phone_verify') }}</button>
                </div>
                <p class="phone-status" data-phone-status></p>
            </div>
            <div class="field-grid">
                <label>{{ __('bikube.worker_apply.form_area') }}
                    <select name="desired_service_area" required>
                        <option value="narvik">{{ __('bikube.worker_apply.area_narvik') }}</option>
                    </select>
                </label>
                <label>{{ __('bikube.worker_apply.form_vehicle') }}
                    <select name="vehicle_type" required>
                        <option value="foot">{{ __('bikube.worker_apply.vehicle_foot') }}</option>
                        <option value="bike">{{ __('bikube.worker_apply.vehicle_bike') }}</option>
                        <option value="scooter">{{ __('bikube.worker_apply.vehicle_scooter') }}</option>
                        <option value="car">{{ __('bikube.worker_apply.vehicle_car') }}</option>
                        <option value="van">{{ __('bikube.worker_apply.vehicle_van') }}</option>
                        <option value="public_transport">{{ __('bikube.worker_apply.vehicle_public_transport') }}</option>
                    </select>
                </label>
            </div>
            <button type="button" class="primary next-step" data-requires-phone-verify>{{ __('bikube.worker_apply.next') }}</button>
        </section>

        <section class="apply-panel" data-step="1">
            <span class="kicker">02 / {{ __('bikube.worker_apply.rail_pilot') }}</span>
            <h2>{{ __('bikube.worker_apply.pilot_title') }}</h2>
            <label>{{ __('bikube.worker_apply.form_type') }}
                <select name="worker_type">
                    <option value="courier">{{ __('bikube.worker_apply.type_courier') }}</option>
                    <option value="worker">{{ __('bikube.worker_apply.type_worker') }}</option>
                    <option value="driver">{{ __('bikube.worker_apply.type_driver') }}</option>
                </select>
            </label>
            <fieldset>
                <legend>{{ __('bikube.worker_apply.capabilities') }}</legend>
                <div class="cap-grid">
                    @foreach(['errands'=>'cap_errands','delivery'=>'cap_delivery','moving'=>'cap_moving','eco'=>'cap_eco','handyman'=>'cap_handyman','towing'=>'cap_towing'] as $capability => $key)
                        @php($capAvailable = $capability === 'errands')
                        <label class="{{ $capAvailable ? '' : 'is-disabled' }}">
                            <input data-capability="{{ $capability }}" type="checkbox" name="capabilities[]" value="{{ $capability }}" @checked($capAvailable) @disabled(!$capAvailable)>
                            <span>{{ __('bikube.worker_apply.'.$key) }}</span>
                            @unless($capAvailable)<b class="soon-badge">Скоро</b>@endunless
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="panel-actions"><button type="button" class="ghost-button prev-step">{{ __('bikube.worker_apply.back') }}</button><button type="button" class="primary next-step">{{ __('bikube.worker_apply.next') }}</button></div>
        </section>

        <section class="apply-panel" data-step="2">
            <span class="kicker">03 / {{ __('bikube.worker_apply.rail_confirm') }}</span>
            <h2>{{ __('bikube.worker_apply.confirm_title') }}</h2>
            <label>{{ __('bikube.worker_apply.form_notes') }}<textarea name="experience_notes">{{ old('experience_notes') }}</textarea></label>
            <section class="card warn"><strong>{{ __('bikube.worker_apply.safe_title') }}</strong><br>{{ __('bikube.worker_apply.safe_body') }}</section>
            <label class="check"><input type="checkbox" name="compliance_acknowledged" value="1" required> <span>{{ __('bikube.worker_apply.ack') }}</span></label>
            @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <div class="panel-actions"><button type="button" class="ghost-button prev-step">{{ __('bikube.worker_apply.back') }}</button><button class="primary">{{ __('bikube.worker_apply.submit') }}</button></div>
        </section>
    </form>

    <style>
        .apply-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}.ghost-button{display:inline-flex;min-height:48px;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:16px;background:rgba(15,23,42,.6);color:#dbeafe;padding:13px 18px;font-weight:900;text-decoration:none;cursor:pointer}.orbit-board{display:grid;grid-template-columns:repeat(3,minmax(130px,1fr));gap:12px;margin-top:30px;max-width:760px}.orbit-board span{border:1px solid var(--line);border-radius:22px;background:rgba(2,6,23,.45);padding:14px;color:var(--muted);animation:float 4s ease-in-out infinite;animation-delay:calc(var(--i) * .45s)}.orbit-board b{display:block;margin-top:4px;color:#eaf3ff}.template-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:18px 0}.template-card{text-align:left;border:1px solid var(--line);border-radius:26px;background:linear-gradient(145deg,rgba(15,23,42,.84),rgba(8,16,29,.72));color:#eaf3ff;padding:18px;cursor:pointer;min-height:132px;transition:transform .25s ease,border-color .25s ease,background .25s ease}.template-card:hover,.template-card.is-picked{transform:translateY(-4px);border-color:rgba(156,255,63,.55);background:linear-gradient(145deg,rgba(156,255,63,.14),rgba(34,211,238,.08))}.template-card small{color:var(--accent);font-weight:950}.template-card strong{display:block;margin:10px 0;font-size:18px}.template-card span{color:var(--muted)}.apply-shell{display:grid;grid-template-columns:260px minmax(0,1fr);gap:16px;margin-top:18px}.apply-rail{position:sticky;top:96px;align-self:start;border:1px solid var(--line);border-radius:28px;background:var(--panel);padding:12px}.rail-step{width:100%;display:flex;align-items:center;gap:10px;text-align:left;border:0;border-radius:18px;background:transparent;color:var(--muted);padding:13px;font-weight:900;cursor:pointer}.rail-step span{display:grid;place-items:center;width:34px;height:34px;border-radius:12px;background:rgba(148,163,184,.12);color:#dbeafe}.rail-step.active{background:rgba(156,255,63,.13);color:#f0ffe5}.rail-step.active span{background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#07111f}.apply-panel{display:none;border:1px solid var(--line);border-radius:30px;background:var(--panel);box-shadow:var(--shadow);padding:clamp(18px,4vw,34px);min-height:430px}.apply-panel.active{display:block;animation:panelIn .45s ease both}.apply-panel h2{font-size:clamp(26px,4vw,42px);letter-spacing:-.05em;margin:16px 0 18px}.field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px}.cap-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.cap-grid label{border:1px solid var(--line);border-radius:18px;padding:13px;background:rgba(2,6,23,.34)}.panel-actions{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px}@keyframes panelIn{from{opacity:0;transform:translateY(14px) scale(.985)}to{opacity:1;transform:none}}@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}@media(max-width:820px){.template-strip,.apply-shell{grid-template-columns:1fr}.apply-rail{position:relative;top:auto;display:flex;overflow:auto}.rail-step{min-width:170px}.field-grid,.cap-grid,.orbit-board{grid-template-columns:1fr}}
    .apply-hero{min-height:340px}
.trust-line{margin-top:14px;color:#9fb7cc;font-size:13px;max-width:640px;line-height:1.5}.not-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:22px 0}.not-card{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:16px;background:rgba(2,6,23,.4);padding:12px 10px;font-size:12.5px;color:#c3d3e0;line-height:1.3}.not-card span{flex-shrink:0;width:20px;height:20px;border-radius:50%;display:grid;place-items:center;font-size:11px;font-weight:900;background:rgba(255,90,112,.14);color:#ff8a98}.not-card.is-yes span{background:rgba(156,255,63,.16);color:#9cff3f}@media(max-width:900px){.not-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.not-grid{grid-template-columns:1fr}}
.field-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.pw-field .pw-wrap,.phone-wrap{position:relative;display:block}
.pw-field input{padding-right:2.7rem!important}
.pw-toggle{position:absolute;right:.35rem;top:50%;transform:translateY(-50%);width:2.1rem;height:2.1rem;display:grid;place-items:center;background:none;border:0;border-radius:8px;color:var(--muted);cursor:pointer}
.pw-toggle:hover{color:#eaf3ff;background:rgba(255,255,255,.06)}
.pw-toggle.is-visible{color:var(--accent)}
.phone-verify-block{margin-top:6px}
.phone-wrap{display:flex;gap:8px;align-items:stretch}
.phone-wrap input{flex:1}
.phone-send-btn{white-space:nowrap;min-height:auto;padding:0 16px}
.phone-code-row{display:flex;gap:8px;align-items:flex-end;margin-top:10px}.phone-code-row[hidden]{display:none}
.phone-code-row input{max-width:120px;text-align:center;letter-spacing:.3em;font-weight:900}
.phone-status{margin:8px 0 0;font-size:13px;color:var(--muted)}
.phone-status.is-ok{color:#9cff3f}
.phone-status.is-error{color:#ff9c9c}
.cap-grid label.is-disabled{opacity:.5;position:relative}
.cap-grid label{position:relative}
.soon-badge{position:absolute;top:8px;right:10px;font-size:10px;font-weight:950;letter-spacing:.06em;text-transform:uppercase;color:#f5bd54;background:rgba(245,189,84,.12);border:1px solid rgba(245,189,84,.35);border-radius:999px;padding:2px 8px}
@media(max-width:820px){.field-grid-2{grid-template-columns:1fr}.phone-wrap{flex-direction:column}.phone-send-btn{width:100%}}
    </style>
    <script>
    (() => {
      const form = document.querySelector('[data-apply-flow]'); if (!form) return;
      const panels = [...form.querySelectorAll('[data-step]')], nav = [...form.querySelectorAll('[data-step-nav]')]; let step = 0;
      const show = (i) => { step = Math.max(0, Math.min(i, panels.length - 1)); panels.forEach((p,idx)=>p.classList.toggle('active',idx===step)); nav.forEach((b,idx)=>b.classList.toggle('active',idx===step)); };
      form.addEventListener('click', (e) => { if(e.target.closest('.next-step')) show(step+1); if(e.target.closest('.prev-step')) show(step-1); const n=e.target.closest('[data-step-nav]'); if(n) show(+n.dataset.stepNav); });
      document.querySelectorAll('[data-template]').forEach((btn)=>btn.addEventListener('click',()=>{document.querySelectorAll('.template-card').forEach(x=>x.classList.remove('is-picked')); btn.classList.add('is-picked'); const cap=form.querySelector(`[data-capability="${btn.dataset.template}"]`); if(cap){cap.checked=true; document.querySelector('#apply-flow').scrollIntoView({behavior:'smooth',block:'start'}); show(1);}}));
    })();
    </script>

    <script>
    (() => {
      // Show/hide password toggles
      document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        btn.addEventListener('click', () => {
          const showing = input.type === 'text';
          input.type = showing ? 'password' : 'text';
          btn.classList.toggle('is-visible', !showing);
        });
      });

      // Phone verification (public, pre-account)
      const block = document.querySelector('[data-phone-verify]');
      if (block) {
        const phoneInput = document.getElementById('apply-phone');
        const sendBtn = block.querySelector('[data-phone-send]');
        const codeRow = block.querySelector('[data-phone-code-row]');
        const codeInput = document.getElementById('apply-phone-code');
        const verifyBtn = block.querySelector('[data-phone-verify-btn]');
        const status = block.querySelector('[data-phone-status]');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        let verified = false;

        const setStatus = (text, kind) => {
          status.textContent = text || '';
          status.classList.remove('is-ok', 'is-error');
          if (kind) status.classList.add(kind);
        };

        sendBtn.addEventListener('click', async () => {
          if (!phoneInput.value.trim()) { setStatus('Введите номер телефона.', 'is-error'); return; }
          sendBtn.disabled = true;
          try {
            const res = await fetch('{{ route('public.workers.phone.send-code') }}', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
              body: JSON.stringify({ phone: phoneInput.value.trim() }),
            });
            if (!res.ok) throw new Error();
            codeRow.hidden = false;
            setStatus('Код отправлен. Введите 4 цифры из SMS.', 'is-ok');
          } catch (e) {
            setStatus('Не удалось отправить код. Проверьте номер и попробуйте снова.', 'is-error');
          } finally {
            sendBtn.disabled = false;
          }
        });

        verifyBtn.addEventListener('click', async () => {
          if (!codeInput.value.trim()) return;
          verifyBtn.disabled = true;
          try {
            const res = await fetch('{{ route('public.workers.phone.verify') }}', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
              body: JSON.stringify({ code: codeInput.value.trim() }),
            });
            if (!res.ok) throw new Error();
            verified = true;
            setStatus('Телефон подтверждён.', 'is-ok');
            codeRow.hidden = true;
            sendBtn.textContent = 'Подтверждено ✓';
            sendBtn.disabled = true;
          } catch (e) {
            setStatus('Неверный или истёкший код. Попробуйте снова.', 'is-error');
          } finally {
            verifyBtn.disabled = false;
          }
        });

        document.querySelectorAll('[data-requires-phone-verify]').forEach((btn) => {
          btn.addEventListener('click', (e) => {
            if (!verified) {
              e.stopImmediatePropagation();
              setStatus('Сначала подтвердите номер телефона кодом из SMS.', 'is-error');
              codeRow.hidden = false;
            }
          }, true);
        });
      }
    })();
    </script>
</x-public-worker.shell>
