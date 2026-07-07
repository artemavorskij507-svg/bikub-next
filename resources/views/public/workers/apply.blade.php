<x-public-worker.shell :title="__('bikube.worker_apply.title')">
    <div class="apply-bg" aria-hidden="true"></div>
    <section class="simple-hero reveal">
        <span class="kicker">{{ __('bikube.worker_apply.kicker') }}</span>
        <h1>{{ __('bikube.worker_apply.title') }}</h1>
        <p class="lead">{{ __('bikube.worker_apply.lead') }}</p>
        <div class="apply-actions">
            <a class="button" href="#apply-flow">{{ __('bikube.worker_apply.start_application') }}</a>
            <a class="ghost-button" href="{{ route('public.workers.status-lookup') }}">{{ __('bikube.worker_apply.check_status_link') }}</a>
        </div>
    </section>

    <p class="trust-line-simple reveal">{{ __('bikube.worker_apply.trust_line') }}</p>

    <section class="howitworks-strip reveal" aria-label="How it works">
        <article><span>1</span>{{ __('bikube.worker_apply.step_dashboard') }}</article>
        <article><span>2</span>{{ __('bikube.worker_apply.step_documents') }}</article>
        <article><span>3</span>{{ __('bikube.worker_apply.step_contract') }}</article>
        <article><span>4</span>{{ __('bikube.worker_apply.step_owner') }}</article>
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

    <form id="apply-flow" class="apply-shell reveal" method="post" action="{{ route('public.workers.store') }}" data-apply-flow
        data-i18n-enter-phone="{{ __('bikube.worker_apply.phone_enter_number') }}"
        data-i18n-code-sent="{{ __('bikube.worker_apply.phone_sent_hint') }}"
        data-i18n-send-failed="{{ __('bikube.worker_apply.phone_error_generic') }}"
        data-i18n-phone-verified="{{ __('bikube.worker_apply.phone_verified_hint') }}"
        data-i18n-invalid-code="{{ __('bikube.worker_apply.phone_error_generic') }}"
        data-i18n-confirmed-btn="{{ __('bikube.worker_apply.phone_confirmed_button') }}"
        data-i18n-verify-required="{{ __('bikube.worker_apply.phone_verify_required') }}"
    >
        @csrf
        <nav class="apply-stepper" aria-label="Application steps">
            <button type="button" class="step-pill active" data-step-nav="0"><span>1</span>{{ __('bikube.worker_apply.rail_identity') }}</button>
            <button type="button" class="step-pill" data-step-nav="1"><span>2</span>{{ __('bikube.worker_apply.rail_pilot') }}</button>
            <button type="button" class="step-pill" data-step-nav="2"><span>3</span>{{ __('bikube.worker_apply.rail_confirm') }}</button>
        </nav>

        <section class="apply-panel active" data-step="0">
            <h2>{{ __('bikube.worker_apply.identity_title') }}</h2>
            <div class="field-grid field-grid-2">
                <label>{{ __('bikube.worker_apply.form_first_name') }}<input name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name"></label>
                <label>{{ __('bikube.worker_apply.form_last_name') }}<input name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name"></label>
            </div>
            <div class="field-grid">
                <label>{{ __('bikube.worker_apply.form_email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
                <label>{{ __('bikube.worker_apply.form_phone') }}
                    <span class="phone-wrap">
                        <input type="tel" name="phone" id="apply-phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+47 xxx xx xxx">
                        <button type="button" class="ghost-button phone-send-btn" data-phone-send>{{ __('bikube.worker_apply.phone_send_code') }}</button>
                    </span>
                </label>
            </div>
            <div class="phone-verify-block" data-phone-verify>
                <div class="phone-code-row" data-phone-code-row hidden>
                    <label>{{ __('bikube.worker_apply.phone_code_label') }}<input type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" id="apply-phone-code" placeholder="0000"></label>
                    <button type="button" class="primary phone-verify-btn" data-phone-verify-btn>{{ __('bikube.worker_apply.phone_verify') }}</button>
                </div>
                <p class="phone-status" data-phone-status></p>
            </div>
            <div class="field-grid pw-block">
                <label class="pw-field">{{ __('bikube.worker_apply.portal_password_label') }}
                    <span class="pw-wrap">
                        <input type="password" name="password" id="apply-password" required minlength="8" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-toggle-password="apply-password" aria-label="Show password">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                    <small class="field-hint">{{ __('bikube.worker_apply.portal_password_hint') }}</small>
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
            <button type="button" class="primary next-step" data-requires-phone-verify>{{ __('bikube.worker_apply.next') }}</button>
        </section>

        <section class="apply-panel" data-step="1">
            <h2>{{ __('bikube.worker_apply.pilot_title') }}</h2>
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
                            @unless($capAvailable)<b class="soon-badge">{{ __('bikube.worker_apply.template_hint') }}</b>@endunless
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="panel-actions"><button type="button" class="ghost-button prev-step">{{ __('bikube.worker_apply.back') }}</button><button type="button" class="primary next-step">{{ __('bikube.worker_apply.next') }}</button></div>
        </section>

        <section class="apply-panel" data-step="2">
            <h2>{{ __('bikube.worker_apply.confirm_title') }}</h2>
            <label>{{ __('bikube.worker_apply.form_notes') }}<textarea name="experience_notes">{{ old('experience_notes') }}</textarea></label>
            <p class="boundary-line">{{ __('bikube.worker_apply.safe_body') }}</p>
            <label class="check"><input type="checkbox" name="compliance_acknowledged" value="1" required> <span>{{ __('bikube.worker_apply.ack') }}</span></label>
            @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <div class="panel-actions"><button type="button" class="ghost-button prev-step">{{ __('bikube.worker_apply.back') }}</button><button class="primary">{{ __('bikube.worker_apply.submit') }}</button></div>
        </section>
    </form>

    <style>
        .apply-bg{position:fixed;inset:0;z-index:-1;overflow:hidden;pointer-events:none}
        .apply-bg::before,.apply-bg::after{content:'';position:absolute;width:60vw;height:60vw;max-width:640px;max-height:640px;border-radius:50%;filter:blur(90px);opacity:.16;animation:bgDrift 26s ease-in-out infinite alternate}
        .apply-bg::before{background:radial-gradient(circle,var(--accent),transparent 70%);top:-18vw;left:-14vw}
        .apply-bg::after{background:radial-gradient(circle,var(--accent-2),transparent 70%);bottom:-20vw;right:-12vw;animation-delay:-13s}
        @keyframes bgDrift{from{transform:translate3d(0,0,0) scale(1)}to{transform:translate3d(3vw,4vw,0) scale(1.08)}}
        @media (prefers-reduced-motion: reduce){.apply-bg::before,.apply-bg::after{animation:none!important}}
        .simple-hero{max-width:720px;margin:0 auto 8px;padding:clamp(18px,3vw,28px) 4px;text-align:left}
        .simple-hero h1{font-size:clamp(26px,4vw,38px);letter-spacing:-.03em;margin:10px 0 8px;line-height:1.1}
        .simple-hero .lead{color:#a9bccb;font-size:14.5px;max-width:600px;line-height:1.55;margin:0}
        .simple-hero .kicker{display:inline-block}
        .apply-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
        .ghost-button{display:inline-flex;min-height:44px;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:12px;background:transparent;color:#dbeafe;padding:11px 16px;font-weight:700;text-decoration:none;cursor:pointer;font-size:14px}
        .trust-line-simple{max-width:720px;margin:0 auto 20px;padding:0 4px;color:#8ea1b2;font-size:12.5px;line-height:1.5}

        .howitworks-strip{max-width:720px;margin:0 auto 16px;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:0 4px}
        .howitworks-strip article{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:12px;background:rgba(255,255,255,.02);padding:10px 12px;font-size:12.5px;color:#c7d5e0;font-weight:600}
        .howitworks-strip span{flex-shrink:0;display:grid;place-items:center;width:20px;height:20px;border-radius:6px;background:rgba(156,255,63,.12);color:#9cff3f;font-weight:900;font-size:11px}

        .template-strip{max-width:720px;margin:0 auto 22px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:0 4px}
        .template-card{text-align:left;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.02);color:#eaf3ff;padding:14px;cursor:pointer;min-height:92px;transition:border-color .15s ease}
        .template-card:hover,.template-card.is-picked{border-color:rgba(156,255,63,.5)}
        .template-card small{color:var(--accent);font-weight:800;font-size:11px}
        .template-card strong{display:block;margin:6px 0;font-size:14.5px}
        .template-card span{color:var(--muted);font-size:12px}

        .apply-shell{max-width:720px;margin:0 auto}
        .apply-stepper{display:flex;gap:6px;margin-bottom:14px}
        .step-pill{flex:1;display:flex;align-items:center;justify-content:center;gap:7px;border:1px solid var(--line);border-radius:10px;background:transparent;color:var(--muted);padding:9px 10px;font-weight:700;font-size:12.5px;cursor:pointer}
        .step-pill span{display:grid;place-items:center;width:20px;height:20px;border-radius:50%;background:rgba(148,163,184,.12);color:#c7d5e0;font-size:11px;font-weight:900}
        .step-pill.active{background:rgba(255,255,255,.04);border-color:rgba(156,255,63,.35);color:#eaf3ff}
        .step-pill.active span{background:#9cff3f;color:#07110a}

        .apply-panel{display:none;border:1px solid var(--line);border-radius:16px;background:rgba(255,255,255,.015);padding:clamp(16px,3vw,26px)}
        .apply-panel.active{display:block}
        .apply-panel h2{font-size:19px;font-weight:800;letter-spacing:-.01em;margin:0 0 16px;color:#eaf3ff}
        .field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px}
        .field-grid label{font-size:13px;color:#c7d5e0;font-weight:700;margin-bottom:12px}
        .field-grid input,.field-grid select,.field-grid textarea{margin-top:6px;font-size:14px}
        .field-hint{display:block;font-weight:400;color:var(--muted);font-size:11.5px;margin-top:5px}
        .cap-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .cap-grid label{border:1px solid var(--line);border-radius:10px;padding:11px;background:rgba(255,255,255,.015);font-size:13px}
        .panel-actions{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:16px}
        .boundary-line{font-size:12.5px;color:#8ea1b2;line-height:1.5;border-left:2px solid rgba(156,255,63,.4);padding-left:10px;margin:14px 0}
        @media(max-width:900px){.template-strip,.howitworks-strip{grid-template-columns:1fr}.field-grid,.cap-grid{grid-template-columns:1fr}.apply-stepper{flex-direction:column}}

        .field-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}
        .pw-field .pw-wrap,.phone-wrap{position:relative;display:block}
        .pw-field input{padding-right:2.7rem!important}
        .pw-toggle{position:absolute;right:.3rem;top:6px;width:1.9rem;height:1.9rem;display:grid;place-items:center;background:none;border:0;border-radius:8px;color:var(--muted);cursor:pointer}
        .pw-toggle:hover{color:#eaf3ff}
        .pw-toggle.is-visible{color:var(--accent)}
        .phone-wrap{display:flex;gap:8px;align-items:stretch;margin-top:6px}
        .phone-wrap input{flex:1;margin-top:0}
        .phone-send-btn{white-space:nowrap;min-height:auto;padding:0 14px;font-size:12.5px}
        .phone-verify-block{margin:-6px 0 6px}
        .phone-code-row{display:flex;gap:8px;align-items:flex-end;margin-top:6px}
        .phone-code-row[hidden]{display:none}
        .phone-code-row input{max-width:110px;text-align:center;letter-spacing:.3em;font-weight:900;margin-top:0}
        .phone-status{margin:6px 0 0;font-size:12px;color:var(--muted)}
        .phone-status.is-ok{color:#9cff3f}
        .phone-status.is-error{color:#ff9c9c}
        .cap-grid label.is-disabled{opacity:.5;position:relative}
        .cap-grid label{position:relative}
        .soon-badge{position:absolute;top:7px;right:9px;font-size:9px;font-weight:900;letter-spacing:.05em;text-transform:uppercase;color:#f5bd54;background:rgba(245,189,84,.12);border:1px solid rgba(245,189,84,.35);border-radius:999px;padding:2px 7px}
        @media(max-width:820px){.field-grid-2,.pw-block{grid-template-columns:1fr}.phone-wrap{flex-direction:column}.phone-send-btn{width:100%}}
    </style>
    <script>
    (() => {
      const form = document.querySelector('[data-apply-flow]'); if (!form) return;
      const panels = [...form.querySelectorAll('[data-step]')], nav = [...form.querySelectorAll('[data-step-nav]')]; let step = 0;
      const show = (i) => { step = Math.max(0, Math.min(i, panels.length - 1)); panels.forEach((p,idx)=>p.classList.toggle('active',idx===step)); nav.forEach((b,idx)=>b.classList.toggle('active',idx===step)); form.closest('.apply-shell')?.scrollIntoView({behavior:'smooth',block:'start'}); };
      form.addEventListener('click', (e) => { if(e.target.closest('.next-step')) show(step+1); if(e.target.closest('.prev-step')) show(step-1); const n=e.target.closest('[data-step-nav]'); if(n) show(+n.dataset.stepNav); });
      document.querySelectorAll('[data-template]').forEach((btn)=>btn.addEventListener('click',()=>{document.querySelectorAll('.template-card').forEach(x=>x.classList.remove('is-picked')); btn.classList.add('is-picked'); const cap=form.querySelector(`[data-capability="${btn.dataset.template}"]`); if(cap){cap.checked=true; show(1);}}));
    })();
    </script>
    <script>
    (() => {
      const form = document.querySelector('[data-apply-flow]');
      if (!form) return;
      const i18n = form.dataset;

      document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        btn.addEventListener('click', () => {
          const showing = input.type === 'text';
          input.type = showing ? 'password' : 'text';
          btn.classList.toggle('is-visible', !showing);
        });
      });

      const block = document.querySelector('[data-phone-verify]');
      if (block) {
        const phoneInput = document.getElementById('apply-phone');
        const sendBtn = document.querySelector('[data-phone-send]');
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
          if (!phoneInput.value.trim()) { setStatus(i18n.i18nEnterPhone, 'is-error'); return; }
          sendBtn.disabled = true;
          try {
            const res = await fetch('{{ route('public.workers.phone.send-code') }}', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
              body: JSON.stringify({ phone: phoneInput.value.trim() }),
            });
            if (!res.ok) throw new Error();
            codeRow.hidden = false;
            setStatus(i18n.i18nCodeSent, 'is-ok');
          } catch (e) {
            setStatus(i18n.i18nSendFailed, 'is-error');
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
            setStatus(i18n.i18nPhoneVerified, 'is-ok');
            codeRow.hidden = true;
            sendBtn.textContent = i18n.i18nConfirmedBtn;
            sendBtn.disabled = true;
          } catch (e) {
            setStatus(i18n.i18nInvalidCode, 'is-error');
          } finally {
            verifyBtn.disabled = false;
          }
        });

        document.querySelectorAll('[data-requires-phone-verify]').forEach((btn) => {
          btn.addEventListener('click', (e) => {
            if (!verified) {
              e.stopImmediatePropagation();
              setStatus(i18n.i18nVerifyRequired, 'is-error');
              codeRow.hidden = false;
            }
          }, true);
        });
      }
    })();
    </script>
</x-public-worker.shell>
