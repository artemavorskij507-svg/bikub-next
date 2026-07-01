<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>BiKuBe Veihjelp - Rask veihjelp og bilberging i Narvik</title>
    <meta name="description" content="24/7 veihjelp, bilberging, startbooster, punktering, drivstofflevering og låst bil i Narvik, Ballangen og Ofoten." />
<style>
.tow-page{--bg:#03101d;--panel:#071827;--panel2:#0b2032;--line:#244159;--text:#f4f8ff;--muted:#a9bed1;--lime:#cfff16;--lime2:#a7d911;--orange:#ff9a1a;background:#03101d;color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;overflow-x:hidden}
.tow-wrap{max-width:1360px;margin:0 auto;padding:0 28px}.tow-nav{position:absolute;top:0;left:0;right:0;z-index:20;display:flex;align-items:center;gap:34px;min-height:78px;max-width:1360px;margin:0 auto;padding:0 28px}
.tow-brand{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none}.tow-brand-mark{width:48px;height:48px;border:2px solid var(--lime);border-radius:11px;display:grid;place-items:center;color:var(--lime);font-weight:900;box-shadow:0 0 24px rgba(207,255,22,.25);position:relative}.tow-brand-mark:before{content:'';position:absolute;inset:8px;border:1px solid currentColor;border-radius:7px;transform:rotate(30deg)}
.tow-brand strong{display:block;font-size:27px;line-height:1}.tow-brand em{display:block;font-style:normal;color:var(--lime);font-weight:900;letter-spacing:.04em}.tow-links{display:flex;gap:34px;margin-left:auto}.tow-links a,.tow-footer a{color:#e5edf8;text-decoration:none;font-weight:800;font-size:14px}.tow-links a:hover,.tow-footer a:hover{color:var(--lime)}
.tow-nav-actions{display:flex;align-items:center;gap:16px}.tow-hotline{color:#e7f4c7;font-weight:900}.tow-phone{background:var(--lime);color:#091307;text-decoration:none;font-weight:950;padding:16px 26px;border-radius:8px;box-shadow:0 0 26px rgba(207,255,22,.25)}
.tow-hero{position:relative;min-height:685px;background-image:linear-gradient(90deg,rgba(2,10,19,.92) 0%,rgba(3,13,24,.68) 42%,rgba(3,13,24,.12) 72%,rgba(3,13,24,.45)),linear-gradient(180deg,rgba(3,16,29,0) 72%,#03101d 100%),url('{{ asset('images/bikube/home/v2/banner-roadside.png') }}');background-size:cover;background-position:center top;display:flex;align-items:center}
.tow-hero:after{content:'';position:absolute;inset:auto 0 0;height:170px;background:linear-gradient(180deg,transparent,#03101d)}
.tow-hero-grid{width:100%;position:relative;z-index:2}.tow-hero-copy{max-width:650px;padding-top:55px}.tow-eyebrow{text-transform:uppercase;color:var(--lime);font-weight:950;letter-spacing:.12em;font-size:13px;margin:0 0 14px}.tow-hero h1{font-size:clamp(48px,5.6vw,82px);line-height:.98;margin:0 0 26px;letter-spacing:0}.tow-lead{font-size:22px;line-height:1.42;color:#e2edf8;font-weight:700;margin:0 0 34px;max-width:610px}
.tow-hero-actions,.tow-final-grid{display:flex;gap:16px;align-items:center;flex-wrap:wrap}.tow-btn{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:0 26px;border-radius:7px;text-decoration:none;border:1px solid transparent;font-weight:950;text-transform:uppercase;letter-spacing:.01em}.tow-btn-primary{background:var(--lime);color:#071104;box-shadow:0 0 28px rgba(207,255,22,.24)}.tow-btn-soft{background:rgba(8,22,35,.72);border-color:rgba(207,222,240,.38);color:#f5fbff}
.tow-request{position:absolute;z-index:5;left:50%;bottom:-54px;transform:translateX(-50%);width:min(1220px,calc(100% - 56px));display:grid;grid-template-columns:1.35fr 1.35fr 1.25fr 1.05fr auto;gap:16px;align-items:end;background:rgba(7,20,34,.88);border:1px solid rgba(116,148,181,.44);box-shadow:0 22px 80px rgba(0,0,0,.45);backdrop-filter:blur(18px);border-radius:16px;padding:22px}
.tow-request-intro{display:flex;gap:14px;align-items:center}.tow-request-icon{width:48px;height:48px;border-radius:999px;border:1px solid rgba(207,255,22,.32);display:grid;place-items:center;color:var(--lime);font-weight:950}.tow-request strong{display:block}.tow-request small,.tow-request-note{display:block;color:var(--muted);font-size:13px}.tow-request label span{display:block;text-transform:uppercase;color:#9fb6c9;font-weight:900;font-size:11px;margin-bottom:7px}.tow-request input,.tow-request select{width:100%;height:48px;border-radius:7px;border:1px solid rgba(145,169,195,.4);background:#071525;color:#fff;padding:0 14px}.tow-request-note{grid-column:1/-1;text-align:center;margin:-4px 0 0}
.tow-section{padding:110px 28px 26px}.tow-center{text-align:center}.tow-section-title{font-size:36px;line-height:1.12;margin:0 0 26px}.tow-service-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}.tow-service-card{border:1px solid rgba(132,160,187,.32);background:linear-gradient(180deg,rgba(12,34,53,.86),rgba(5,18,31,.94));border-radius:10px;overflow:hidden;transition:transform .22s ease,border-color .22s ease}.tow-service-card:hover{transform:translateY(-5px);border-color:rgba(207,255,22,.65)}.tow-service-card img{width:100%;aspect-ratio:16/10;object-fit:cover;display:block;filter:saturate(1.08) contrast(1.08)}.tow-service-body{padding:18px}.tow-line-icon{width:36px;height:36px;border-radius:8px;display:grid;place-items:center;color:var(--lime);border:1px solid rgba(207,255,22,.28);margin-top:-36px;background:#061421;position:relative}.tow-service-body h3{margin:16px 0 9px;font-size:20px}.tow-service-body p{margin:0;color:#bfd0df;line-height:1.45}.tow-service-body a{display:inline-block;margin-top:14px;color:var(--lime);text-decoration:none;font-weight:900}
.tow-proof-band{border-block:1px solid rgba(104,136,164,.28);background:rgba(6,19,32,.8)}.tow-proof-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr))}.tow-proof-grid article{display:grid;grid-template-columns:54px 1fr;gap:8px 16px;padding:26px;border-right:1px solid rgba(255,255,255,.08)}.tow-proof-grid article:last-child{border-right:0}.tow-proof-icon{grid-row:span 2;width:54px;height:54px;border-radius:999px;background:rgba(207,255,22,.08);color:var(--lime);display:grid;place-items:center;font-size:26px}.tow-proof-grid strong{font-size:18px}.tow-proof-grid small{color:var(--muted)}
.tow-map-section{background:linear-gradient(180deg,#062036,#061827);border-bottom:1px solid rgba(104,136,164,.25)}.tow-map-grid{display:grid;grid-template-columns:.8fr 1.2fr;min-height:360px;align-items:center}.tow-map-copy h2,.tow-process h2{font-size:36px;line-height:1.1;margin:0 0 16px}.tow-map-copy p{color:#d0deec;line-height:1.55}.tow-map-copy ul{list-style:none;padding:0;margin:18px 0 28px;display:grid;gap:9px;color:#d6e5f3}.tow-map-copy li:before{content:'✓';color:var(--lime);margin-right:9px}
.tow-map-visual{position:relative;min-height:360px;background:radial-gradient(circle at 50% 52%,rgba(207,255,22,.2),transparent 28%),linear-gradient(135deg,rgba(14,58,86,.8),rgba(5,18,31,.9));overflow:hidden}.tow-map-visual:before{content:'';position:absolute;inset:32px;border:1px dashed rgba(207,255,22,.42);border-radius:50%;transform:scaleX(1.35)}.tow-map-visual:after{content:'';position:absolute;inset:0;background:linear-gradient(30deg,transparent 47%,rgba(207,255,22,.36) 48%,transparent 50%),linear-gradient(120deg,transparent 42%,rgba(207,255,22,.22) 43%,transparent 46%)}
.tow-map-pin,.tow-road{position:absolute;z-index:2;background:rgba(207,255,22,.95);color:#102000;font-weight:950;border-radius:5px;padding:5px 9px}.tow-map-pin-main{left:52%;top:48%;transform:translate(-50%,-50%)}.p1{left:34%;top:20%}.p2{left:45%;top:62%}.p3{left:22%;top:68%}.tow-road{font-size:12px}.r1{left:45%;top:33%}.r2{left:59%;top:65%}
.tow-process{background:linear-gradient(90deg,#03101d 0%,#071d31 55%,#03101d);border-bottom:1px solid rgba(104,136,164,.22)}.tow-process-grid{display:grid;grid-template-columns:1.35fr .65fr;align-items:center;min-height:340px}.tow-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:26px;margin-top:28px}.tow-steps article{text-align:center;position:relative}.tow-steps span{width:72px;height:72px;margin:0 auto 14px;border-radius:999px;border:1px solid rgba(197,216,233,.38);display:grid;place-items:center;color:var(--lime);font-size:28px}.tow-steps strong{display:block}.tow-steps small{display:block;color:var(--muted);line-height:1.35;margin-top:6px}.tow-worker-card{height:300px;background:url('{{ asset('images/bikube/home/v2/category-tow.png') }}') center/cover;border-radius:12px;box-shadow:0 24px 70px rgba(0,0,0,.38)}
.tow-prices{padding-top:58px}.tow-price-layout{display:grid;grid-template-columns:1fr 330px;gap:34px}.tow-price-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.tow-price-card,.tow-price-aside article{background:linear-gradient(180deg,rgba(12,32,50,.92),rgba(6,19,32,.98));border:1px solid rgba(127,157,184,.34);border-radius:12px;padding:24px}.tow-price-card h3{margin:0 0 10px}.tow-price-card p{color:#b8cddd;margin:0 0 18px}.tow-price-card strong{display:block;color:#fff;font-size:42px;line-height:1.05}.tow-price-card ul{list-style:none;padding:0;margin:0 0 22px;display:grid;gap:8px;color:#d7e6f3}.tow-price-card li:before{content:'✓';color:var(--lime);margin-right:8px}.tow-price-featured{position:relative;border-color:var(--lime);box-shadow:0 0 0 1px rgba(207,255,22,.42),0 0 34px rgba(207,255,22,.12)}.tow-price-featured>span{position:absolute;right:18px;top:-12px;background:var(--lime);color:#102000;border-radius:999px;padding:4px 22px;font-weight:950;font-size:12px}.tow-price-aside{display:grid;gap:16px;align-content:start}.tow-price-aside strong{display:block;color:#fff;margin-bottom:8px}.tow-price-aside p{margin:0;color:var(--muted)}
.tow-final{background-image:linear-gradient(90deg,rgba(3,16,29,.95),rgba(3,16,29,.62)),url('{{ asset('images/bikube/home/v2/banner-roadside.png') }}');background-size:cover;background-position:center bottom;border-block:1px solid rgba(104,136,164,.25);padding:30px 0}.tow-final-grid{justify-content:center}.tow-final h2{font-size:34px;margin:0}.tow-final p{margin:6px 0 0;color:#d2dfeb}.tow-footer{background:#04111e;padding:42px 0 18px}.tow-footer-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:38px}.tow-footer p,.tow-footer span{color:var(--muted)}.tow-footer h4{margin:0 0 12px}.tow-footer a{display:block;margin:0 0 8px}.tow-footer .tow-brand{display:flex;margin:0 0 16px}.tow-footer .tow-brand strong{font-size:25px}.tow-footer .tow-brand em{font-size:13px}.tow-copy{border-top:1px solid rgba(104,136,164,.22);margin-top:28px;padding-top:18px;color:#8198ab;font-size:13px}
@media(max-width:1100px){.tow-links{display:none}.tow-request{position:relative;bottom:auto;left:auto;transform:none;margin:-74px auto 0;grid-template-columns:1fr 1fr}.tow-section{padding-top:70px}.tow-service-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.tow-map-grid,.tow-process-grid,.tow-price-layout{grid-template-columns:1fr}.tow-proof-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.tow-worker-card{display:none}}
@media(max-width:760px){.tow-wrap,.tow-nav{padding-inline:18px}.tow-nav{position:relative;background:#03101d;min-height:auto;padding-block:16px;flex-wrap:wrap}.tow-nav-actions{width:100%;justify-content:space-between}.tow-hero{min-height:560px;align-items:flex-start;padding-top:36px}.tow-hero h1{font-size:44px}.tow-lead{font-size:18px}.tow-request,.tow-service-grid,.tow-proof-grid,.tow-steps,.tow-price-grid,.tow-footer-grid{grid-template-columns:1fr}.tow-request{width:calc(100% - 28px);margin:-48px auto 0;padding:16px}.tow-map-visual{min-height:280px}.tow-phone{padding:12px 16px}.tow-section-title,.tow-map-copy h2,.tow-process h2{font-size:30px}.tow-hero-actions .tow-btn,.tow-final-grid .tow-btn{width:100%}}
</style>
</head>
<body>
@php
$callNumber = '91 02 00 03';
$services = [
    ['title' => 'Bilberging',       'text' => 'Sikker berging og transport av alle kjøretøy.',   'image' => asset('images/bikube/home/v2/banner-roadside.png')],
    ['title' => 'Startbooster',     'text' => 'Startproblemer? Vi kommer med booster bilen.',    'image' => asset('images/bikube/home/v2/category-tow.png')],
    ['title' => 'Punktering',       'text' => 'Hjelp med hjulskift eller reparasjon på stedet.','image' => asset('images/bikube/home/v2/category-tow.png')],
    ['title' => 'Drivstofflevering','text' => 'Tom for drivstoff? Vi leverer til deg.',          'image' => asset('images/bikube/home/v2/banner-roadside.png')],
    ['title' => 'Låst ute',         'text' => 'Vi hjelper deg raskt inn i bilen igjen.',         'image' => asset('images/bikube/home/v2/category-tow.png')],
    ['title' => 'Vinsj og berging', 'text' => 'Berging i grøft, snø eller vanskelig terreng.',  'image' => asset('images/bikube/home/v2/banner-roadside.png')],
];
$proofs = [
    ['value' => '15-30 MIN',         'label' => 'Gjennomsnittlig responstid i Narvik-området'],
    ['value' => '24/7',              'label' => 'Døgnåpen akuttlinje hele året'],
    ['value' => 'VERIFISERTE',       'label' => 'Erfarne operatører med moderne utstyr'],
    ['value' => 'TRANSPARENTE PRISER','label' => 'Du vet prisen før vi starter'],
];
@endphp

<main class="tow-page">
    <header class="tow-nav">
        <a class="tow-brand" href="/" aria-label="BiKuBe Veihjelp">
            <span class="tow-brand-mark">B</span>
            <span><strong>BiKuBe</strong><em>VEIHJELP</em></span>
        </a>
        <nav class="tow-links" aria-label="Tow navigation">
            <a href="#services">Tjenester</a>
            <a href="#coverage">Dekningsområde</a>
            <a href="#prices">Priser</a>
            <a href="#contact">Kontakt</a>
        </nav>
        <div class="tow-nav-actions">
            <span class="tow-hotline">24/7 Akuttlinje</span>
            <a class="tow-phone" href="tel:+4791020003">{{ $callNumber }}</a>
        </div>
    </header>

    <section class="tow-hero">
        <div class="tow-wrap tow-hero-grid">
            <div class="tow-hero-copy">
                <p class="tow-eyebrow">Akutt hjelp - døgnet rundt</p>
                <h1>Rask veihjelp og bilberging</h1>
                <p class="tow-lead">24/7 veihjelp i Narvik og hele Ofoten. Vi er raskt på stedet - uansett vær og føre.</p>
                <div class="tow-hero-actions">
                    <a class="tow-btn tow-btn-primary" href="tel:+4791020003">Ring nå: {{ $callNumber }}</a>
                    <a class="tow-btn tow-btn-soft" href="/services/tow/request">Bestill hjelp</a>
                </div>
            </div>
        </div>

        <form class="tow-request" id="tow-quick-form" action="/services/tow/request" method="get">
            <div class="tow-request-intro">
                <span class="tow-request-icon">24</span>
                <div><strong>Akutt hjelp</strong><small>Vi rykker ut med en gang</small></div>
            </div>
            <label>
                <span>Din posisjon</span>
                <input name="location" required placeholder="Hvor er du?">
            </label>
            <label>
                <span>Hva trenger du?</span>
                <select name="problem" required>
                    <option value="">Velg tjeneste</option>
                    <option value="Bilberging">Bilberging</option>
                    <option value="Startbooster">Startbooster</option>
                    <option value="Punktering">Punktering</option>
                    <option value="Drivstofflevering">Drivstofflevering</option>
                    <option value="Låst ute">Låst ute</option>
                    <option value="Vinsj og berging">Vinsj og berging</option>
                </select>
            </label>
            <label>
                <span>Telefon</span>
                <input name="phone" inputmode="tel" required placeholder="+47 ...">
            </label>
            <button class="tow-btn tow-btn-primary" type="submit">Bestill hjelp</button>
            <p class="tow-request-note">100% gratis å bestille. Du betaler kun for utført oppdrag.</p>
        </form>
    </section>

    <section id="services" class="tow-wrap tow-section">
        <p class="tow-eyebrow tow-center">Våre tjenester</p>
        <h2 class="tow-section-title tow-center">Vi hjelper deg - uansett situasjon</h2>
        <div class="tow-service-grid">
            @foreach($services as $item)
                <article class="tow-service-card">
                    <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                    <div class="tow-service-body">
                        <span class="tow-line-icon">{{ strtoupper(substr($item['title'], 0, 1)) }}</span>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                        <a href="/services/tow/request">Les mer</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="tow-proof-band">
        <div class="tow-wrap tow-proof-grid">
            @foreach($proofs as $proof)
                <article>
                    <span class="tow-proof-icon">✓</span>
                    <strong>{{ $proof['value'] }}</strong>
                    <small>{{ $proof['label'] }}</small>
                </article>
            @endforeach
        </div>
    </section>

    <section id="coverage" class="tow-map-section">
        <div class="tow-wrap tow-map-grid">
            <div class="tow-map-copy">
                <p class="tow-eyebrow">Dekningsområde</p>
                <h2>Lokal tilstedeværelse. Rask respons.</h2>
                <p>Vi dekker Narvik og hele Ofoten med rask utrykning. Uansett hvor du er - vi er på vei.</p>
                <ul>
                    <li>Narvik, Ballangen, Evenes, Tjeldsund</li>
                    <li>Riksvei E6, E10 og Europavei 6</li>
                    <li>Fjelloverganger og avsidesliggende områder</li>
                    <li>Samarbeid med politi og redningstjeneste</li>
                </ul>
                <a class="tow-btn tow-btn-soft" href="/services/tow/request">Se hele dekningskartet</a>
            </div>
            <div class="tow-map-visual" aria-label="Coverage map">
                <span class="tow-map-pin tow-map-pin-main">Narvik</span>
                <span class="tow-map-pin p1">Ballangen</span>
                <span class="tow-map-pin p2">Evenes</span>
                <span class="tow-map-pin p3">Bjerkvik</span>
                <span class="tow-road r1">E10</span>
                <span class="tow-road r2">E6</span>
            </div>
        </div>
    </section>

    <section class="tow-process">
        <div class="tow-wrap tow-process-grid">
            <div class="tow-process-copy">
                <p class="tow-eyebrow">Slik fungerer det</p>
                <h2>Enkelt, raskt og trygt</h2>
                <div class="tow-steps">
                    <article><span>1</span><strong>Kontakt oss</strong><small>Ring eller bestill hjelp på nett.</small></article>
                    <article><span>2</span><strong>Vi rykker ut</strong><small>Vi sender nærmeste bil til deg umiddelbart.</small></article>
                    <article><span>3</span><strong>Vi hjelper deg</strong><small>Problemet løses på stedet eller bilen berges trygt.</small></article>
                    <article><span>4</span><strong>Du er videre</strong><small>Enklere hverdag og tydelig oppfølging.</small></article>
                </div>
            </div>
            <div class="tow-worker-card"></div>
        </div>
    </section>

    <section id="prices" class="tow-wrap tow-section tow-prices">
        <p class="tow-eyebrow">Priser og pakker</p>
        <h2 class="tow-section-title">Transparente priser - ingen skjulte kostnader</h2>
        <div class="tow-price-layout">
            <div class="tow-price-grid">
                <article class="tow-price-card">
                    <h3>Enkeltoppdrag</h3>
                    <p>Fra <strong>1 290 kr</strong></p>
                    <ul><li>Bilberging</li><li>Startbooster</li><li>Punktering m.m.</li></ul>
                    <a class="tow-btn tow-btn-soft" href="/services/tow/request">Bestill nå</a>
                </article>
                <article class="tow-price-card tow-price-featured">
                    <span>Mest populær</span>
                    <h3>Veihjelp Pluss</h3>
                    <p>Fra <strong>1 590 kr</strong> /år</p>
                    <ul>
                        <li>Ubegrenset veihjelp i Norge</li>
                        <li>Bilberging inntil 50 km</li>
                        <li>Startbooster, hjulskift, lås ute</li>
                        <li>10% rabatt på videre transport</li>
                    </ul>
                    <a class="tow-btn tow-btn-primary" href="/services/tow/request">Velg pakke</a>
                </article>
                <article class="tow-price-card">
                    <h3>Premium</h3>
                    <p>Fra <strong>2 490 kr</strong> /år</p>
                    <ul>
                        <li>Ubegrenset veihjelp i Norge</li>
                        <li>Bilberging inntil 100 km</li>
                        <li>Alt i Veihjelp Pluss</li>
                        <li>Gratis drivstofflevering</li>
                    </ul>
                    <a class="tow-btn tow-btn-soft" href="/services/tow/request">Velg pakke</a>
                </article>
            </div>
            <aside class="tow-price-aside">
                <article><strong>Ingen skjulte kostnader</strong><p>Du får alltid prisoverslag før vi starter.</p></article>
                <article><strong>Bedrift eller avtale?</strong><p>Vi tilbyr skreddersydde løsninger for bedrifter og flåter.</p></article>
            </aside>
        </div>
    </section>

    <section id="contact" class="tow-final">
        <div class="tow-wrap tow-final-grid">
            <div><h2>Trenger du hjelp nå?</h2><p>Vi er klare - døgnet rundt, året rundt.</p></div>
            <a class="tow-btn tow-btn-primary" href="tel:+4791020003">{{ $callNumber }}</a>
            <a class="tow-btn tow-btn-soft" href="/services/tow/request">Bestill hjelp online</a>
        </div>
    </section>

    <footer class="tow-footer">
        <div class="tow-wrap tow-footer-grid">
            <div>
                <a class="tow-brand" href="/">
                    <span class="tow-brand-mark">B</span>
                    <span><strong>BiKuBe</strong><em>VEIHJELP</em></span>
                </a>
                <p>Din lokale partner for veihjelp og bilberging i Narvik og Ofoten.</p>
            </div>
            <div>
                <h4>Tjenester</h4>
                <a href="#services">Bilberging</a>
                <a href="#services">Startbooster</a>
                <a href="#services">Punktering</a>
                <a href="#services">Låst ute</a>
            </div>
            <div>
                <h4>Om oss</h4>
                <a href="/">Om BiKuBe</a>
                <a href="#coverage">Dekningskart</a>
                <a href="#prices">Priser</a>
            </div>
            <div id="contact-footer">
                <h4>Kontakt</h4>
                <a href="tel:+4791020003">{{ $callNumber }}</a>
                <a href="mailto:post@bikube.no">post@bikube.no</a>
                <span>24/7 Akuttlinje</span>
            </div>
        </div>
        <div class="tow-wrap tow-copy">© {{ date('Y') }} BiKuBe Veihjelp AS. Alle rettigheter reservert.</div>
    </footer>
</main>
</body>
</html>
