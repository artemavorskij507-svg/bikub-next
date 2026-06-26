<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>Personlig assistent i Narvik | BiKuBe</title>
    <meta name="description" content="Bestill personlig assistent for innkjøp, henting, levering, nøkler, apotek, post og praktiske oppgaver i Narvik og Ballangen." />
    <link rel="preload" as="image" href="{{ asset('images/bikube/personal-task/hero-assistant.png') }}">
</head>
<body>
@php
$checkoutUrl = '/services/personal-task-errand/request';
$services = [
    ['title'=>'Innkjøp og levering',  'text'=>'Matvarer, apotek, klær og andre butikkvarer levert hjem.',   'price'=>129, 'image'=>asset('images/bikube/delivery/segments/groceries/1.png'),      'icon'=>'basket'],
    ['title'=>'Henting og levering',  'text'=>'Pakker, dokumenter, nøkler og små ting som må frem.',         'price'=>99,  'image'=>asset('images/bikube/delivery/products-real/home-boxes.png'),   'icon'=>'box'],
    ['title'=>'Hjelp på stedet',      'text'=>'Mindre oppgaver hjemme, på kontoret eller i byen.',            'price'=>149, 'image'=>asset('images/bikube/home/v2/category-assistant.png'),          'icon'=>'key'],
    ['title'=>'Praktiske ærender',    'text'=>'Post, retur, bank, apotek, rensing og enkel koordinering.',    'price'=>119, 'image'=>asset('images/bikube/home/v2/category-it.png'),                 'icon'=>'list'],
    ['title'=>'Støtte i hverdagen',   'text'=>'Hjelp til eldre, familier og travle hverdager.',               'price'=>169, 'image'=>asset('images/bikube/home/v2/category-social.png'),             'icon'=>'care'],
    ['title'=>'Concierge-oppgaver',   'text'=>'Reservasjoner, gaver, overraskelser og planlegging.',           'price'=>199, 'image'=>asset('images/bikube/home/v2/category-food.png'),               'icon'=>'concierge'],
];
$steps = [
    ['title'=>'Beskriv oppdraget', 'text'=>'Fortell hva du trenger hjelp med, hvor og når.'],
    ['title'=>'Få prisestimat',    'text'=>'Du får et tydelig estimat før du bekrefter.'],
    ['title'=>'Vi tildeler hjelper','text'=>'En verifisert lokal hjelper får oppdraget.'],
    ['title'=>'Følg fremdrift',    'text'=>'Se status, ETA og meldinger underveis.'],
    ['title'=>'Motta bevis',       'text'=>'Du får foto eller notat når oppdraget er utført.'],
];
$popular = [
    ['title'=>'Handle mat og levere', 'subtitle'=>'Fra butikk til døren.',     'price'=>129, 'image'=>asset('images/bikube/delivery/products-real/bananas.png')],
    ['title'=>'Hente pakke',          'subtitle'=>'Hentested, post eller nabo.','price'=>99,  'image'=>asset('images/bikube/delivery/products-real/home-boxes.png')],
    ['title'=>'Apotek / resept',      'subtitle'=>'Hente medisiner og levere.', 'price'=>129, 'image'=>asset('images/bikube/delivery/products-real/milk.png')],
    ['title'=>'Levering av nøkler',   'subtitle'=>'Trygg overlevering.',        'price'=>89,  'image'=>asset('images/bikube/home/v2/category-assistant.png')],
    ['title'=>'Retur / post / bank',  'subtitle'=>'Ærender i byen på dine vegne.','price'=>99,'image'=>asset('images/bikube/home/v2/category-it.png')],
];
$trust = [
    ['title'=>'Verifiserte hjelpere', 'text'=>'Profiler kontrolleres før de får lokale oppdrag.'],
    ['title'=>'Full oversikt',        'text'=>'Oppdrag, pris, status og bevis samlet på ett sted.'],
    ['title'=>'Fotobevis',            'text'=>'Dokumentasjon når oppdraget er fullført.'],
    ['title'=>'Sikker betaling',      'text'=>'Tydelige priser før du bekrefter bestillingen.'],
    ['title'=>'Kundeservice',         'text'=>'Vi hjelper før, under og etter oppdraget.'],
];
$audiences = [
    ['title'=>'Travle mennesker', 'text'=>'Spar tid i en hektisk hverdag.'],
    ['title'=>'Familier',         'text'=>'Mer tid sammen, vi fikser resten.'],
    ['title'=>'Eldre',            'text'=>'En trygg ekstrahånd i hverdagen.'],
    ['title'=>'Små bedrifter',    'text'=>'Få ting gjort uten å bruke egen tid.'],
    ['title'=>'Deg uten bil',     'text'=>'Få hjelp når transport er vanskelig.'],
];
$faq = [
    ['q'=>'Hvor raskt kan dere hjelpe?',           'a'=>'Mange oppdrag i Narvik og Ballangen kan løses samme dag når kapasitet finnes. Akutte oppdrag prioriteres etter tilgjengelige hjelpere.'],
    ['q'=>'Hvordan betaler jeg?',                  'a'=>'Du bekrefter oppdraget etter prisestimat. Betalingsflyten holdes i BiKuBe slik at pris, status og kvittering henger sammen.'],
    ['q'=>'Hva hvis jeg ikke er fornøyd?',         'a'=>'Kontakt support fra oppdraget. Vi ser på dokumentasjon, meldinger og status før saken lukkes.'],
    ['q'=>'Hvilke typer oppdrag tar dere?',        'a'=>'Små hverdagsoppdrag, innkjøp, henting, levering, nøkkeloverlevering, apotek, post, retur og praktisk koordinering.'],
    ['q'=>'Er det trygt å dele nøkkel eller kode?','a'=>'Bruk klare instrukser, engangskoder der det er mulig, og del bare nødvendig informasjon etter at oppdraget er bekreftet.'],
];
@endphp

<main class="pt-page" data-checkout-url="{{ $checkoutUrl }}">
    <header class="pt-header">
        <a class="pt-brand" href="/" aria-label="BiKuBe">
            <span class="pt-brand-mark">B</span>
            <span class="pt-brand-name">BiKuBe</span>
        </a>
        <nav class="pt-nav" aria-label="Personlig assistent">
            <a href="#services">Tjenester</a>
            <a href="#how">Slik fungerer det</a>
            <a href="#business">For bedrifter</a>
            <a href="#about">Om BiKuBe</a>
            <a href="#faq">Hjelp</a>
        </nav>
        <div class="pt-header-actions">
            <a class="pt-location" href="#coverage" aria-label="Dekningsområde">Narvik / Ballangen</a>
            @auth
                <a class="pt-login" href="/admin">Min konto</a>
            @else
                <a class="pt-login" href="/login">Logg inn</a>
            @endauth
            <a class="pt-worker" href="/become-worker">Bli hjelper</a>
        </div>
    </header>

    <section class="pt-hero" id="top">
        <div class="pt-hero-bg" aria-hidden="true"></div>
        <div class="pt-shell pt-hero-grid">
            <div class="pt-hero-copy">
                <span class="pt-kicker">En del av BiKuBe — ditt lokale tjenestesystem</span>
                <h1>Personlig assistent</h1>
                <p class="pt-lead">Få hjelp med ærender, henting, levering og praktiske oppgaver.</p>
                <p class="pt-copy">Fortell oss hva du trenger hjelp med, så finner og organiserer BiKuBe den rette hjelperen. Du får full oversikt underveis, og fotobevis når oppdraget er utført.</p>
                <div class="pt-hero-actions">
                    <a class="pt-btn pt-btn-primary" href="#order">Bestill assistent</a>
                    <a class="pt-btn pt-btn-ghost" href="#services">Se eksempler</a>
                </div>
                <div class="pt-chips" aria-label="Fordeler">
                    <span>Verifiserte hjelpere</span>
                    <span>Live sporing</span>
                    <span>Fotobevis</span>
                    <span>Narvik / Ballangen</span>
                </div>
            </div>

            <div class="pt-hero-visual" aria-label="BiKuBe personlig assistent i Narvik">
                <div class="pt-visual-card pt-visual-card-top">
                    <small>Underveis</small>
                    <strong>15 min</strong>
                    <span>Narvik sentrum</span>
                </div>
                <div class="pt-visual-card pt-visual-card-bottom">
                    <small>Status</small>
                    <strong>Tildelt hjelper</strong>
                    <span>Foto legges ved etter levering</span>
                </div>
            </div>

            <aside id="order" class="pt-order-panel" aria-label="Bestill assistent">
                <h2>Bestill assistent</h2>
                <form id="assistant-order-form" action="{{ $checkoutUrl }}" method="get">
                    <label for="order-task">
                        <span>Hva trenger du hjelp med?</span>
                        <select id="order-task" name="task">
                            <option value="">Velg oppdragstype</option>
                            @foreach($services as $service)
                                <option value="{{ $service['title'] }}" data-price="{{ $service['price'] }}">{{ $service['title'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="order-place">
                        <span>Hvor skal vi hente / levere?</span>
                        <input id="order-place" name="place" type="text" value="Narvik, Norge" placeholder="Narvik, Norge">
                    </label>
                    <label for="order-time">
                        <span>Når passer det?</span>
                        <input id="order-time" name="time" type="text" value="I dag, kl. 15:00" placeholder="I dag, kl. 15:00">
                    </label>
                    <label for="order-details">
                        <span>Detaljer</span>
                        <textarea id="order-details" name="details" rows="3" placeholder="Handleliste, hentested, kontaktperson eller andre detaljer"></textarea>
                    </label>
                    <div class="pt-estimate">
                        <span>Starter fra</span>
                        <strong><span id="order-price" aria-live="polite">129</span> kr</strong>
                    </div>
                    <button class="pt-btn pt-btn-primary" type="submit">Fortsett</button>
                    <small>Lave priser. Ingen skjulte gebyrer.</small>
                </form>
            </aside>
        </div>
    </section>

    <section id="services" class="pt-shell pt-section pt-services">
        <div class="pt-section-title"><h2>Hva kan vi hjelpe med?</h2></div>
        <div class="pt-service-grid">
            @foreach($services as $service)
                <button class="pt-service-card" type="button" data-task-title="{{ $service['title'] }}" data-task-price="{{ $service['price'] }}">
                    <img src="{{ $service['image'] }}" alt="" loading="lazy" decoding="async">
                    <span class="pt-service-icon pt-icon-{{ $service['icon'] }}"></span>
                    <strong>{{ $service['title'] }}</strong>
                    <span>{{ $service['text'] }}</span>
                    <em>Fra {{ $service['price'] }} kr</em>
                </button>
            @endforeach
        </div>
    </section>

    <section id="how" class="pt-shell pt-panel pt-process">
        <h2>Slik fungerer det</h2>
        <div class="pt-process-grid">
            @foreach($steps as $index => $step)
                <article>
                    <span>{{ $index + 1 }}</span>
                    <div class="pt-process-icon"></div>
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="pt-shell pt-section pt-popular">
        <div class="pt-section-title"><h2>Populære oppdrag</h2></div>
        <div class="pt-popular-grid">
            @foreach($popular as $task)
                <button type="button" class="pt-task-card" data-task-title="{{ $task['title'] }}" data-task-price="{{ $task['price'] }}">
                    <img src="{{ $task['image'] }}" alt="" loading="lazy" decoding="async">
                    <strong>{{ $task['title'] }}</strong>
                    <span>{{ $task['subtitle'] }}</span>
                    <small>Starter fra</small>
                    <em>{{ $task['price'] }} kr</em>
                </button>
            @endforeach
            <article class="pt-custom-task">
                <h3>Trenger du noe helt annet?</h3>
                <p>Vi ordner det meste. Beskriv oppgaven din, så finner vi løsningen.</p>
                <a href="#order">Bestill nå</a>
            </article>
        </div>
    </section>

    <section class="pt-shell pt-section pt-trust" id="about">
        <div class="pt-section-title"><h2>Trygghet og kontroll</h2></div>
        <div class="pt-trust-grid">
            @foreach($trust as $item)
                <article>
                    <span></span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="pt-shell pt-lower">
        <article class="pt-panel pt-map" id="coverage">
            <h2>Dekningsområde</h2>
            <div class="pt-map-visual" aria-hidden="true">
                <span class="pt-map-pin pt-map-main">Narvik</span>
                <span class="pt-map-pin pt-map-sub">Ballangen</span>
                <span class="pt-map-ring"></span>
            </div>
            <div class="pt-map-legend">
                <span>Hovedområde</span>
                <span>Utvidet område</span>
            </div>
            <p>Vi dekker Narvik og Ballangen med kort responstid. Utvider stadig etter kapasitet og godkjente hjelpere.</p>
        </article>

        <article class="pt-panel pt-audience" id="business">
            <h2>Hvem passer dette for?</h2>
            <div class="pt-audience-grid">
                @foreach($audiences as $person)
                    <div>
                        <strong>{{ $person['title'] }}</strong>
                        <span>{{ $person['text'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="pt-panel pt-faq" id="faq">
            <h2>Ofte stilte spørsmål</h2>
            @foreach($faq as $index => $item)
                <button type="button" data-faq-button class="{{ $index === 0 ? 'is-open' : '' }}">
                    <strong>{{ $item['q'] }}</strong>
                    <span data-faq-answer {{ $index === 0 ? '' : 'hidden' }}>{{ $item['a'] }}</span>
                </button>
            @endforeach
        </article>
    </section>

    <section class="pt-shell pt-final">
        <div class="pt-final-mark">B</div>
        <div>
            <h2>Klar for å få mer tid i hverdagen?</h2>
            <p>Bestill din personlige assistent i dag. BiKuBe ordner resten.</p>
        </div>
        <a class="pt-btn pt-btn-primary" href="#order">Bestill assistent</a>
        <span>Tjenester fra BiKuBe</span>
    </section>

    <footer class="pt-footer">
        <div class="pt-shell pt-footer-grid">
            <div class="pt-footer-brand">
                <a class="pt-brand" href="/">
                    <span class="pt-brand-mark">B</span>
                    <span class="pt-brand-name">BiKuBe</span>
                </a>
                <p>Ditt lokale tjenestesystem. Bygget for Narvik og Ballangen.</p>
                <div class="pt-socials" aria-label="Sosiale medier">
                    <a href="/" aria-label="Facebook"></a>
                    <a href="/" aria-label="Instagram"></a>
                    <a href="/" aria-label="TikTok"></a>
                    <a href="/" aria-label="YouTube"></a>
                </div>
            </div>
            <div>
                <h3>Tjenester</h3>
                <a href="#services">Personlig assistent</a>
                <a href="/services/delivery">Transport</a>
                <a href="#services">Henting og levering</a>
                <a href="/services/social-help">Småoppdrag</a>
                <a href="/become-worker">For bedrifter</a>
            </div>
            <div>
                <h3>Om BiKuBe</h3>
                <a href="/">Slik fungerer det</a>
                <a href="/">Om oss</a>
                <a href="/become-worker">Bli hjelper</a>
                <a href="/">Karriere</a>
            </div>
            <div>
                <h3>Hjelp</h3>
                <a href="#faq">Hjelpesenter</a>
                <a href="#order">Kontakt oss</a>
                <a href="#faq">Vilkår</a>
                <a href="#faq">Personvern</a>
            </div>
            <div class="pt-apps">
                <h3>Last ned appen</h3>
                <a href="#top" aria-label="App Store">App Store</a>
                <a href="#top" aria-label="Google Play">Google Play</a>
            </div>
        </div>
    </footer>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var page = document.querySelector('.pt-page');
    var form = document.getElementById('assistant-order-form');
    var task = document.getElementById('order-task');
    var place = document.getElementById('order-place');
    var time = document.getElementById('order-time');
    var details = document.getElementById('order-details');
    var price = document.getElementById('order-price');

    function setTask(title, nextPrice) {
        if (task) task.value = title || '';
        if (price) price.textContent = String(nextPrice || 129);
        document.getElementById('order')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (task) task.addEventListener('change', function(e) {
        var sel = e.target.selectedOptions[0];
        if (price) price.textContent = sel?.dataset?.price || '129';
    });

    document.querySelectorAll('[data-task-title]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            setTask(btn.dataset.taskTitle, btn.dataset.taskPrice);
        });
    });

    document.querySelectorAll('[data-faq-button]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var open = btn.classList.contains('is-open');
            document.querySelectorAll('[data-faq-button]').forEach(function(b) {
                b.classList.remove('is-open');
                b.querySelector('[data-faq-answer]')?.setAttribute('hidden','hidden');
            });
            if (!open) {
                btn.classList.add('is-open');
                btn.querySelector('[data-faq-answer]')?.removeAttribute('hidden');
            }
        });
    });

    if (form) form.addEventListener('submit', function(e) {
        e.preventDefault();
        var url = new URL(page?.dataset?.checkoutUrl || '/services/personal-task-errand/request', window.location.origin);
        if (task?.value) url.searchParams.set('task', task.value);
        if (place?.value) url.searchParams.set('place', place.value);
        if (time?.value) url.searchParams.set('time', time.value);
        if (details?.value) url.searchParams.set('details', details.value);
        window.location.href = url.toString();
    });
});
</script>

<style>
.pt-page{--bg:#031120;--panel:#071e34;--line:#24506a;--text:#f7fbff;--muted:#a9bdcf;--cyan:#67efe1;--cyan2:#36c6d4;--shadow:0 28px 80px rgba(0,0,0,.34);background:radial-gradient(circle at 70% 8%,rgba(37,167,180,.22),transparent 30%),linear-gradient(180deg,#020d1b 0,#04192b 52%,#031120 100%);color:var(--text);font-family:Inter,Figtree,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;line-height:1.45;min-height:100vh;overflow-x:hidden}
.pt-page *{box-sizing:border-box}
.pt-shell{width:min(1440px,calc(100% - 56px));margin:0 auto}
.pt-header{position:sticky;top:0;z-index:60;min-height:74px;padding:0 clamp(20px,4vw,58px);display:flex;align-items:center;gap:30px;border-bottom:1px solid rgba(139,179,209,.18);background:rgba(2,13,27,.88);backdrop-filter:blur(18px)}
.pt-brand{display:inline-flex;align-items:center;gap:11px;text-decoration:none;color:#fff;flex:0 0 auto}
.pt-brand-mark{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,var(--cyan),var(--cyan2));color:#032027;font-size:25px;font-weight:950;box-shadow:0 0 34px rgba(103,239,225,.22)}
.pt-brand-name{font-size:28px;font-weight:950;line-height:1}
.pt-nav{display:flex;gap:30px;margin-left:auto}
.pt-nav a,.pt-header-actions a{color:#edf8ff;text-decoration:none;font-size:14px;font-weight:850;white-space:nowrap}
.pt-header-actions{display:flex;align-items:center;gap:12px}
.pt-location,.pt-login{border:1px solid rgba(151,184,214,.32);background:rgba(7,24,42,.72);border-radius:9px;padding:12px 17px}
.pt-worker{background:var(--cyan);color:#042029!important;border-radius:9px;padding:13px 20px;box-shadow:0 0 30px rgba(103,239,225,.2)}
.pt-hero{position:relative;padding:34px 0 26px;min-height:620px;display:flex;align-items:center}
.pt-hero-bg{position:absolute;inset:0;background:linear-gradient(90deg,#031120 0%,rgba(3,17,32,.94) 37%,rgba(3,17,32,.48) 100%),radial-gradient(circle at 72% 42%,rgba(103,239,225,.16),transparent 30%)}
.pt-hero-bg::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(3,17,32,0),#031120 96%)}
.pt-hero-grid{position:relative;z-index:1;display:grid;grid-template-columns:minmax(0,1.02fr) minmax(390px,.92fr) 300px;gap:24px;align-items:center}
.pt-hero-copy{max-width:650px}
.pt-kicker{display:inline-flex;max-width:100%;border:1px solid rgba(103,239,225,.38);background:rgba(103,239,225,.08);border-radius:999px;color:#bffff9;font-size:12px;font-weight:950;text-transform:uppercase;padding:7px 14px;margin-bottom:18px}
.pt-hero h1{margin:0 0 12px;font-size:clamp(50px,5.1vw,76px);line-height:.95;letter-spacing:0}
.pt-lead{margin:0 0 14px;font-size:clamp(22px,2.1vw,30px);font-weight:850;line-height:1.18;color:#f3fbff}
.pt-copy{margin:0;max-width:530px;color:#c7d9e7;font-size:16px}
.pt-hero-actions{display:flex;gap:14px;flex-wrap:wrap;margin-top:25px}
.pt-btn{min-height:50px;display:inline-flex;align-items:center;justify-content:center;border-radius:9px;border:1px solid transparent;padding:0 24px;text-decoration:none;font-weight:950;cursor:pointer;transition:transform .18s ease,box-shadow .18s ease;font-size:15px}
.pt-btn:hover{transform:translateY(-2px)}
.pt-btn-primary{background:linear-gradient(135deg,var(--cyan),#8ff8ef);color:#032027;box-shadow:0 0 30px rgba(103,239,225,.22)}
.pt-btn-ghost{background:rgba(7,24,42,.72);border-color:rgba(151,184,214,.38);color:#f7fbff}
.pt-chips{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}
.pt-chips span{border:1px solid rgba(103,239,225,.28);background:rgba(8,29,49,.7);border-radius:999px;padding:8px 12px;font-size:13px;font-weight:850;color:#dffffb}
.pt-hero-visual{position:relative;min-height:430px;border-radius:24px;overflow:hidden;box-shadow:var(--shadow);border:1px solid rgba(103,239,225,.26);background:url('{{ asset("images/bikube/personal-task/hero-assistant.png") }}') center/cover no-repeat;box-shadow:0 24px 80px rgba(0,0,0,.32),inset 0 0 0 1px rgba(255,255,255,.05)}
.pt-hero-visual::before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(3,17,32,.28),rgba(3,17,32,.04) 45%,rgba(3,17,32,.35)),linear-gradient(180deg,rgba(3,17,32,0),rgba(3,17,32,.18))}
.pt-visual-card{position:absolute;z-index:3;border:1px solid rgba(103,239,225,.34);background:rgba(5,22,38,.82);backdrop-filter:blur(12px);border-radius:14px;padding:13px 15px;box-shadow:0 18px 48px rgba(0,0,0,.28)}
.pt-visual-card small{display:block;color:#9fd1de;font-weight:850}
.pt-visual-card strong{display:block;font-size:19px;margin:2px 0;color:#fff}
.pt-visual-card span{font-size:12px;color:#bcd0dd}
.pt-visual-card-top{top:20px;left:20px}
.pt-visual-card-bottom{right:18px;bottom:18px;max-width:230px}
.pt-order-panel{border:1px solid rgba(103,239,225,.68);background:linear-gradient(180deg,rgba(9,30,51,.94),rgba(5,19,34,.97));border-radius:16px;padding:20px;box-shadow:var(--shadow)}
.pt-order-panel h2{margin:0 0 16px;font-size:22px}
.pt-order-panel label{display:block;margin-bottom:12px}
.pt-order-panel label span{display:block;margin-bottom:7px;color:#c9dbea;font-size:12px;font-weight:950}
.pt-order-panel input,.pt-order-panel select,.pt-order-panel textarea{width:100%;border:1px solid rgba(151,184,214,.36);background:#061527;color:#fff;border-radius:8px;font:inherit;padding:0 12px;outline:none}
.pt-order-panel input,.pt-order-panel select{height:44px}
.pt-order-panel textarea{padding-top:10px;resize:vertical}
.pt-order-panel select option{background:#061527}
.pt-order-panel .pt-btn{width:100%}
.pt-order-panel small{display:block;margin-top:10px;color:#96abbc}
.pt-estimate{display:flex;align-items:flex-end;justify-content:space-between;border-top:1px solid rgba(151,184,214,.18);padding-top:13px;margin:5px 0 13px;color:#c9dbea}
.pt-estimate strong{font-size:27px;color:var(--cyan)}
.pt-section{margin-top:16px}
.pt-section-title{text-align:center;margin-bottom:14px}
.pt-section-title h2{margin:0;font-size:30px;line-height:1.18}
.pt-service-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.pt-service-card{position:relative;min-height:166px;padding:0;text-align:left;color:#fff;border:1px solid rgba(126,166,198,.34);background:linear-gradient(180deg,rgba(11,35,58,.92),rgba(6,20,36,.98));border-radius:14px;overflow:hidden;cursor:pointer;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
.pt-service-card:hover{transform:translateY(-5px);border-color:rgba(103,239,225,.8);box-shadow:0 24px 56px rgba(0,0,0,.26)}
.pt-service-card img{width:100%;height:84px;object-fit:cover;display:block;opacity:.9}
.pt-service-card::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(2,13,27,0) 20%,rgba(2,13,27,.9) 64%);pointer-events:none}
.pt-service-card strong,.pt-service-card span:not(.pt-service-icon),.pt-service-card em{position:relative;z-index:2;display:block;margin-inline:14px}
.pt-service-card strong{margin-top:-8px;font-size:16px}
.pt-service-card span:not(.pt-service-icon){margin-top:5px;color:#c1d3e2;font-size:12px;line-height:1.35}
.pt-service-card em{margin-top:8px;color:var(--cyan);font-style:normal;font-weight:950}
.pt-service-icon{position:relative;z-index:2;width:38px;height:38px;margin:-20px 0 0 12px;display:grid;place-items:center;border-radius:12px;border:1px solid rgba(103,239,225,.45);background:#062033;box-shadow:0 0 22px rgba(103,239,225,.16)}
.pt-service-icon::before{color:var(--cyan);font-weight:950;font-size:18px}
.pt-icon-basket::before{content:"B"}.pt-icon-box::before{content:"P"}.pt-icon-key::before{content:"K"}.pt-icon-list::before{content:"L"}.pt-icon-care::before{content:"H"}.pt-icon-concierge::before{content:"C"}
.pt-panel{border:1px solid rgba(126,166,198,.28);background:rgba(7,24,42,.76);border-radius:18px;box-shadow:0 18px 55px rgba(0,0,0,.18)}
.pt-process{margin-top:12px;padding:20px 24px}
.pt-process h2{margin:0 0 18px;text-align:center;font-size:30px}
.pt-process-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;align-items:start}
.pt-process-grid article{text-align:center;position:relative}
.pt-process-grid article+article::before{content:"";position:absolute;top:35px;left:-50%;width:100%;height:1px;background:linear-gradient(90deg,rgba(103,239,225,.15),rgba(151,184,214,.7),rgba(103,239,225,.15))}
.pt-process-grid article>span{position:absolute;top:0;left:calc(50% - 44px);width:22px;height:22px;border-radius:999px;background:#0a4752;color:#bdfffb;display:grid;place-items:center;font-size:12px;font-weight:950}
.pt-process-icon{position:relative;z-index:2;width:70px;height:70px;margin:0 auto 12px;border-radius:999px;border:1px solid rgba(103,239,225,.42);background:radial-gradient(circle,rgba(103,239,225,.18),rgba(7,24,42,.96));box-shadow:0 0 28px rgba(103,239,225,.12)}
.pt-process-icon::after{content:"";position:absolute;inset:21px;border:2px solid var(--cyan);border-radius:8px}
.pt-process h3{margin:0 0 6px;font-size:15px}
.pt-process p{margin:0;color:#b7cadd;font-size:12px;line-height:1.42}
.pt-popular-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.pt-task-card,.pt-custom-task{min-height:138px;border:1px solid rgba(126,166,198,.34);background:linear-gradient(180deg,rgba(11,35,58,.92),rgba(6,20,36,.98));border-radius:14px;color:#fff;text-align:left;padding:14px;cursor:pointer}
.pt-task-card img{float:left;width:58px;height:58px;object-fit:cover;border-radius:12px;margin-right:12px;background:#081a2c}
.pt-task-card strong{display:block;font-size:15px;margin-bottom:4px}
.pt-task-card span{display:block;color:#bdd1df;font-size:12px;min-height:34px}
.pt-task-card small{display:block;margin-top:10px;color:#9db2c6}
.pt-task-card em{display:block;font-style:normal;font-size:22px;font-weight:950;color:#fff}
.pt-custom-task{border-color:rgba(103,239,225,.6);background:linear-gradient(135deg,rgba(8,76,83,.85),rgba(6,25,43,.96));cursor:default}
.pt-custom-task h3{margin:0 0 8px;color:#c8fffb}
.pt-custom-task p{margin:0 0 14px;color:#c7d9e7}
.pt-custom-task a{display:inline-flex;border-radius:8px;background:var(--cyan);color:#032027;text-decoration:none;font-weight:950;padding:10px 14px}
.pt-trust-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}
.pt-trust article{border:1px solid rgba(126,166,198,.28);border-radius:14px;padding:17px;background:rgba(7,24,42,.78);min-height:126px}
.pt-trust article span{width:46px;height:46px;border-radius:13px;display:block;margin-bottom:12px;background:radial-gradient(circle,rgba(103,239,225,.28),rgba(4,19,35,.98));border:1px solid rgba(103,239,225,.38)}
.pt-trust article span::after{content:"✓";height:100%;display:grid;place-items:center;color:var(--cyan);font-weight:950}
.pt-trust h3{margin:0 0 7px;font-size:16px}
.pt-trust p{margin:0;color:#b8ccdc;font-size:12px}
.pt-lower{display:grid;grid-template-columns:1.08fr 1.16fr 1.25fr;gap:16px;margin-top:18px}
.pt-lower article{padding:20px;min-height:338px}
.pt-lower h2{margin:0 0 14px;font-size:26px}
.pt-map-visual{position:relative;height:210px;border-radius:14px;overflow:hidden;background:radial-gradient(circle at 55% 50%,rgba(103,239,225,.34),transparent 30%),linear-gradient(135deg,#0a3e55,#061527)}
.pt-map-visual::before{content:"";position:absolute;inset:0;background:linear-gradient(38deg,transparent 47%,rgba(103,239,225,.28) 48%,transparent 50%),linear-gradient(140deg,transparent 58%,rgba(126,166,198,.25) 60%,transparent 62%)}
.pt-map-ring{position:absolute;left:12%;top:12%;width:76%;height:76%;border:1px dashed rgba(103,239,225,.6);border-radius:50%;transform:scaleX(1.35)}
.pt-map-pin{position:absolute;z-index:2;border-radius:8px;background:var(--cyan);color:#032027;padding:7px 12px;font-weight:950}
.pt-map-main{left:42%;top:38%}
.pt-map-sub{left:56%;top:60%}
.pt-map-legend{display:flex;gap:12px;margin:12px 0 10px}
.pt-map-legend span{border:1px solid rgba(103,239,225,.24);border-radius:999px;padding:7px 10px;color:#cbe3ee;font-size:12px}
.pt-map p{margin:0;color:#b8ccdc}
.pt-audience-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.pt-audience-grid div{border:1px solid rgba(126,166,198,.18);background:rgba(255,255,255,.03);border-radius:12px;padding:12px}
.pt-audience-grid strong,.pt-audience-grid span{display:block}
.pt-audience-grid strong{font-size:17px}
.pt-audience-grid span{color:#bdd0df;font-size:13px}
.pt-faq button{width:100%;text-align:left;border:1px solid rgba(126,166,198,.28);background:#0a2138;color:#f7fbff;border-radius:10px;padding:13px 14px;margin-bottom:9px;cursor:pointer}
.pt-faq button strong{display:flex;justify-content:space-between;gap:12px}
.pt-faq button strong::after{content:"⌄";color:var(--cyan)}
.pt-faq button.is-open strong::after{content:"⌃"}
.pt-faq button span{display:block;margin-top:9px;color:#b8ccdc;font-size:13px;line-height:1.45}
.pt-final{margin-top:18px;border:1px solid rgba(103,239,225,.58);border-radius:18px;padding:24px 28px;display:grid;grid-template-columns:auto 1fr auto auto;gap:24px;align-items:center;background-image:linear-gradient(90deg,rgba(7,24,42,.98),rgba(7,24,42,.78)),url('{{ asset("images/bikube/personal-task/hero-assistant.png") }}');background-size:cover;background-position:center right;box-shadow:0 18px 55px rgba(0,0,0,.2)}
.pt-final-mark{width:76px;height:76px;border-radius:999px;background:linear-gradient(135deg,var(--cyan),var(--cyan2));color:#032027;display:grid;place-items:center;font-size:42px;font-weight:950;box-shadow:0 0 40px rgba(103,239,225,.25)}
.pt-final h2{margin:0 0 4px;font-size:32px}
.pt-final p{margin:0;color:#c8d9e6}
.pt-final>span{color:#c8d9e6;font-weight:850}
.pt-footer{margin-top:26px;border-top:1px solid rgba(126,166,198,.18);padding:34px 0;color:#b8ccdc}
.pt-footer-grid{display:grid;grid-template-columns:1.45fr 1fr 1fr 1fr 1.05fr;gap:30px}
.pt-footer h3{margin:0 0 12px;color:#fff}
.pt-footer a,.pt-footer span{display:block;color:#c9dbea;text-decoration:none;margin:0 0 8px}
.pt-footer p{max-width:300px}
.pt-socials{display:flex;gap:9px}
.pt-socials a{display:block;width:26px;height:26px;border-radius:999px;background:rgba(103,239,225,.12);border:1px solid rgba(103,239,225,.28)}
.pt-apps a{display:inline-flex;width:140px;min-height:42px;border:1px solid rgba(151,184,214,.38);border-radius:8px;align-items:center;justify-content:center;margin-right:8px;background:#050b13;color:#fff;font-weight:850;text-decoration:none}
@media(max-width:1240px){.pt-nav{display:none}.pt-hero-grid{grid-template-columns:minmax(0,1fr) 320px}.pt-hero-visual{grid-column:1/-1;min-height:340px}.pt-service-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pt-popular-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pt-trust-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pt-lower{grid-template-columns:1fr}.pt-footer-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.pt-final{grid-template-columns:auto 1fr auto}.pt-final>span{display:none}}
@media(max-width:820px){.pt-shell{width:min(100% - 28px,1440px)}.pt-header{position:relative;padding:16px 18px;flex-wrap:wrap;gap:14px}.pt-header-actions{width:100%;justify-content:space-between}.pt-location{display:none}.pt-login,.pt-worker{flex:1;text-align:center}.pt-hero{padding:24px 0}.pt-hero-grid,.pt-service-grid,.pt-popular-grid,.pt-trust-grid,.pt-final,.pt-footer-grid{grid-template-columns:1fr}.pt-hero h1{font-size:45px}.pt-lead{font-size:22px}.pt-hero-visual{min-height:300px}.pt-visual-card-bottom{display:none}.pt-process-grid{grid-template-columns:1fr}.pt-process-grid article+article::before{display:none}.pt-process-grid article{text-align:left;display:grid;grid-template-columns:62px 1fr;column-gap:14px}.pt-process-grid article>span{left:0;top:0}.pt-process-icon{grid-row:1/3;margin:0;width:58px;height:58px}.pt-process h3{margin-top:4px}.pt-section-title{text-align:left}.pt-section-title h2,.pt-process h2{font-size:25px;text-align:left}.pt-audience-grid{grid-template-columns:1fr}.pt-final{padding:20px}.pt-final-mark{width:62px;height:62px;font-size:34px}.pt-final h2{font-size:25px}}
</style>
</body>
</html>
