<!DOCTYPE html>
<html lang="no">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>Mobil bilvask i Narvik — BiKuBe Nordic Mobile Shine</title>
    <meta name="description" content="Premium mobil bilvask og detailing i Narvik. Vi kommer til deg — hjemme, på jobb eller der du parkerer." />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
@php
$trustStrip = [
    ['title' => 'Foam wash', 'icon' => 'foam'],
    ['title' => 'Håndvask', 'icon' => 'droplet'],
    ['title' => 'Innvendig vask', 'icon' => 'office'],
    ['title' => 'Felgrens + dekk shine', 'icon' => 'wheel'],
    ['title' => 'Motorrom detailing', 'icon' => 'truck'],
    ['title' => 'Steam / deep clean', 'icon' => 'steam'],
];
$services = [
    ['title' => 'Utvendig vask', 'text' => 'Skånsom håndvask, foam, shampoo, felgrens og dekk shine.', 'image' => asset('images/bikube/wash/foam-burst.jpg'), 'icon' => 'droplet', 'fx' => 'bubble', 'fxColor' => 'cyan', 'fxCount' => 120],
    ['title' => 'Innvendig detail', 'text' => 'Støvsug, rens av seter, paneler og matter — frisk og ren kupé.', 'image' => asset('images/bikube/wash/interior-detail.jpg'), 'icon' => 'office', 'fx' => 'bubble', 'fxColor' => 'emerald', 'fxCount' => 100],
    ['title' => 'Steam cleaning', 'text' => 'Dyptrens med damp fjerner smuss, bakterier og vond lukt.', 'image' => asset('images/bikube/wash/steam-interior.jpg'), 'icon' => 'steam', 'fx' => 'steam', 'fxColor' => 'orange', 'fxCount' => 130],
    ['title' => 'Motorrom rens', 'text' => 'Skånsom rens av motorrom som gir et renere og penere helhetsinntrykk.', 'image' => asset('images/bikube/wash/engine-clean.jpg'), 'icon' => 'truck', 'fx' => 'steam', 'fxColor' => 'navy', 'fxCount' => 90],
    ['title' => 'Før/etter restaurering', 'text' => 'Vi tar bilen fra skitten til strålende — se forskjellen med egne øyne.', 'image' => asset('images/bikube/wash/vent-detail.jpg'), 'icon' => 'sparkle', 'fx' => 'sparkle', 'fxColor' => 'pink', 'fxCount' => 140],
    ['title' => 'Bedrift / flåteavtaler', 'text' => 'Skreddersydde avtaler for bedrifter og bilflåter — faste priser og prioritert tid.', 'image' => asset('images/bikube/wash/seats-detail.jpg'), 'icon' => 'building', 'fx' => 'sparkle', 'fxColor' => 'purple', 'fxCount' => 110],
];
$pricingTiers = [
    ['title' => 'Quick Shine', 'price' => 499, 'popular' => 'POPULÆR', 'features' => ['Utvendig håndvask & foam', 'Felgrens & dekk shine', 'Enkel støvsug innvendig', 'Vindusvask'], 'note' => 'Perfekt for vedlikehold i hverdagen.'],
    ['title' => 'Interior Refresh', 'price' => 799, 'popular' => null, 'features' => ['Full innvendig støvsug', 'Rens av seter og matter', 'Rens av paneler & detaljer', 'Vindusvask innvendig/utvendig'], 'note' => 'Frisk og ren kupé — som ny følelse.'],
    ['title' => 'Full Detail', 'price' => 1499, 'popular' => 'BEST VERDI', 'features' => ['Alt i Quick Shine', 'Alt i Interior Refresh', 'Motorrom rens', 'Døråpninger & detaljer'], 'note' => 'Komplett pakke for skinnende resultat.'],
];
$processSteps = [
    ['n' => '1', 'title' => 'Book i BiKuBe', 'text' => 'Velg ønsket pakke og tid som passer for deg.', 'icon' => 'calendar'],
    ['n' => '2', 'title' => 'Velg sted & tidspunkt', 'text' => 'Hjemme, på jobb eller der du parkerer — vi tilpasser oss.', 'icon' => 'pin'],
    ['n' => '3', 'title' => 'Vi kommer til deg', 'text' => 'Vi tar med alt utstyr og gjør jobben på stedet.', 'icon' => 'truck'],
    ['n' => '4', 'title' => 'Nyt en ren bil', 'text' => 'Slapp av — vi leverer skinnende resultat.', 'icon' => 'sparkle'],
];
$whyChooseUs = [
    'Vi sparer deg for tid — vi kommer til deg',
    'Profesjonelt utstyr og kvalitetsprodukter',
    'Skånsom håndvask og grundig detailing',
    'Passer for hjem, kontor og p-hus',
    'Faste kunder får fordeler og rabatt',
    'Langsiktige avtaler for bedrifter og flåter',
];
$serviceAreas = ['Narvik', 'Ankenes', 'Bjerkvik', 'Kjøpsvik', 'Skjomen', 'og nærliggende områder'];
@endphp

<div class="wash-page">
    <header class="wash-nav">
        <a class="wash-brand" href="/" aria-label="BiKuBe">
            <span class="wash-brand-mark">B</span>
            <span><strong>BiKuBe</strong><em>Nordic Mobile Shine</em></span>
        </a>
        <span class="wash-pill">BiKuBe Partner</span>
        <nav class="wash-links">
            <a href="#tjenester">Tjenester</a>
            <a href="#priser">Priser</a>
            <a href="#for-etter">Før/etter</a>
            <a href="#slik-fungerer">Hvordan det fungerer</a>
            <a href="#faq">FAQ</a>
        </nav>
        <a class="wash-btn wash-btn-primary" href="/login">Bestill nå</a>
    </header>

    <section class="wash-hero wash-tilt-scene">
        <div class="wash-hero-media">
            <video class="wash-hero-video wash-photo" autoplay muted loop playsinline preload="auto" poster="{{ asset('images/bikube/wash/hero-poster.jpg') }}">
                <source src="{{ asset('videos/bikube/wash/hero.mp4') }}" type="video/mp4">
            </video>
            <span class="wash-hero-fade"></span>
        </div>
        <div id="hero-3d-canvas" class="w-full h-[60vh] lg:h-screen hidden"></div>
        <div class="wash-hero-content">
            <span class="wash-loc"><svg viewBox="0 0 24 24" class="wash-loc-icon"><path d="M12 21s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg> NARVIK</span>
            <h1>Mobil bilvask <span class="wash-accent">i Narvik</span> —<br>vi kommer til deg</h1>
            <p>Premium håndvask og detailing — hjemme, på jobb eller der du parkerer. Ingen stress, bare skinnende resultat.</p>
            <p class="wash-promo">🎁 Første kunder får rabatt</p>
            <div class="wash-hero-cta">
                <a class="wash-btn wash-btn-primary wash-btn-lg" href="/login">Book via BiKuBe →</a>
                <a class="wash-btn wash-btn-ghost wash-btn-lg" href="#tjenester">Se tjenester →</a>
            </div>
            <div class="wash-hero-meta">
                <span><svg viewBox="0 0 24 24"><path d="M12 21s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg> Narvik og omegn</span>
                <span><svg viewBox="0 0 24 24"><path d="M3 11.5 11.5 3H19a2 2 0 0 1 2 2v7.5L12.5 21 3 11.5Z"/><circle cx="14.5" cy="8.5" r="1.4"/></svg> Fra 499 kr</span>
                <span><svg viewBox="0 0 24 24"><path d="M3 7h11v9H3z"/><path d="M14 11h4l3 3v2h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/></svg> Kommer til deg</span>
            </div>
        </div>
    </section>

    <div class="wash-trust-strip wash-reveal">
        @foreach($trustStrip as $item)
            <div class="wash-trust-item">
                <span class="wash-trust-icon">@include('public.partials.eco-icon', ['name' => $item['icon']])</span>
                <span>{{ $item['title'] }}</span>
            </div>
        @endforeach
    </div>

    <main class="wash-main">
        <section class="wash-section wash-reveal" id="tjenester">
            <span class="wash-eyebrow">Våre tjenester</span>
            <h2>Grundig. Skånsom. Profesjonell.</h2>
            <div class="wash-services-grid">
                @foreach($services as $i => $svc)
                    <article class="wash-service-card wash-tilt">
                        <span class="wash-service-img wash-photo" style="background-image:url('{{ $svc['image'] }}')">
                            <span class="wash-service-fx"
                                  data-card-effect-id="{{ $i }}"
                                  data-card-effect="{{ $svc['fx'] }}"
                                  data-card-color="{{ $svc['fxColor'] }}"
                                  data-card-count="{{ $svc['fxCount'] }}"
                                  aria-hidden="true"></span>
                        </span>
                        <div class="wash-service-body">
                            <span class="wash-service-icon">@include('public.partials.eco-icon', ['name' => $svc['icon']])</span>
                            <h3>{{ $svc['title'] }}</h3>
                            <p>{{ $svc['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="wash-section wash-reveal" id="priser">
            <span class="wash-eyebrow">Pakker og priser</span>
            <h2>Velg pakken som passer deg</h2>
            <div class="wash-pricing-grid">
                @foreach($pricingTiers as $tier)
                    <article class="wash-price-card wash-tilt {{ $tier['popular'] ? 'is-featured' : '' }}">
                        @if($tier['popular'])<span class="wash-price-flag">{{ $tier['popular'] }}</span>@endif
                        <h3>{{ $tier['title'] }}</h3>
                        <p class="wash-price-from">fra</p>
                        <div class="wash-price-value">{{ number_format($tier['price'], 0, ',', ' ') }} kr</div>
                        <ul class="wash-price-features">
                            @foreach($tier['features'] as $f)
                                <li><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>{{ $f }}</li>
                            @endforeach
                        </ul>
                        <p class="wash-price-note">{{ $tier['note'] }}</p>
                    </article>
                @endforeach
            </div>
            <p class="wash-price-disclaimer"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v.01M12 11v5"/></svg> Endelig pris avhenger av bilens størrelse, tilstand og ønsket omfang.</p>
        </section>

        <section class="wash-section wash-reveal" id="for-etter">
            <span class="wash-eyebrow">Før / etter — se forskjellen</span>
            <div class="wash-compare-grid">
                <div class="wash-compare-card wash-tilt" data-compare>
                    <h4>Motorrom — før og etter</h4>
                    <div class="wash-compare-slider">
                        <img src="{{ asset('images/bikube/wash/before-engine.jpg') }}" alt="Motorrom før" class="wash-compare-before wash-photo">
                        <div class="wash-compare-after-wrap">
                            <img src="{{ asset('images/bikube/wash/after-engine.jpg') }}" alt="Motorrom etter" class="wash-photo">
                        </div>
                        <input type="range" min="0" max="100" value="50" class="wash-compare-range" aria-label="Dra for å se før og etter">
                        <div class="wash-compare-handle"><span>⇆</span></div>
                    </div>
                </div>
                <div class="wash-compare-card wash-tilt" data-compare>
                    <h4>Interiør — fra skittent til strålende</h4>
                    <div class="wash-compare-slider">
                        <img src="{{ asset('images/bikube/wash/before-console.jpg') }}" alt="Interiør før" class="wash-compare-before wash-photo">
                        <div class="wash-compare-after-wrap">
                            <img src="{{ asset('images/bikube/wash/after-console.jpg') }}" alt="Interiør etter" class="wash-photo">
                        </div>
                        <input type="range" min="0" max="100" value="50" class="wash-compare-range" aria-label="Dra for å se før og etter">
                        <div class="wash-compare-handle"><span>⇆</span></div>
                    </div>
                </div>
                <div class="wash-compare-card wash-tilt wash-detail-card">
                    <h4>Detaljarbeid som utgjør forskjellen</h4>
                    <span class="wash-detail-img wash-photo" style="background-image:url('{{ asset('images/bikube/wash/detail-closeup.jpg') }}')"></span>
                </div>
            </div>
        </section>

        <section class="wash-section wash-reveal" id="slik-fungerer">
            <span class="wash-eyebrow">Slik fungerer det</span>
            <div class="wash-process-grid">
                @foreach($processSteps as $step)
                    <div class="wash-process-card wash-tilt">
                        <span class="wash-process-icon">
                            @include('public.partials.eco-icon', ['name' => $step['icon']])
                            <span class="wash-process-badge">{{ $step['n'] }}</span>
                        </span>
                        <div>
                            <strong>{{ $step['title'] }}</strong>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </div>
                    @if(!$loop->last)<span class="wash-process-arrow">→</span>@endif
                @endforeach
            </div>
        </section>

        <section class="wash-info-grid wash-reveal" id="faq">
            <div class="wash-info-col">
                <span class="wash-eyebrow">Hvorfor velge oss?</span>
                <ul class="wash-check-list">
                    @foreach($whyChooseUs as $reason)
                        <li><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="wash-info-col">
                <span class="wash-eyebrow">Område & tilgjengelighet</span>
                <p class="wash-info-heading"><svg viewBox="0 0 24 24"><path d="M12 21s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg> Narvik og omegn</p>
                <p class="wash-info-text">Vi dekker hele {{ implode(', ', $serviceAreas) }}.</p>
                <p class="wash-info-heading"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg> Fleksible tider hver dag</p>
                <p class="wash-info-text">Morgen – kveld · Hverdag & helg</p>
            </div>
            <div class="wash-info-col">
                <span class="wash-eyebrow">Hvordan andre opplever oss</span>
                <div class="wash-pilot-note">
                    <p>BiKuBe Nordic Mobile Shine starter i pilotmodus i Narvik. Ekte kundeomtaler vises her så snart de første vaskene er gjennomført.</p>
                </div>
            </div>
        </section>
    </main>

    <section class="wash-cta wash-reveal wash-tilt-scene">
        <span class="wash-cta-bg wash-photo" style="background-image:url('{{ asset('images/bikube/wash/foam-burst.jpg') }}')"></span>
        <span class="wash-cta-fade"></span>
        <div class="wash-cta-content">
            <div>
                <h2>Klar for en ren bil<br>uten stress?</h2>
                <p>Vi kommer til deg – når det passer deg.</p>
            </div>
            <div class="wash-cta-actions">
                <a class="wash-btn wash-btn-primary wash-btn-lg" href="/login">Bestill vask via BiKuBe →</a>
                <a class="wash-btn wash-btn-ghost wash-btn-lg" href="/services">Bli bedriftskunde →</a>
            </div>
            <div class="wash-cta-foot">
                <span>Raskt • Trygt • Profesjonelt</span>
                <span class="wash-powered">Powered by <strong>BiKuBe</strong></span>
            </div>
        </div>
    </section>

    <footer class="wash-footer">
        <div class="wash-footer-grid">
            <div class="wash-footer-brand">
                <span class="wash-brand-mark">B</span>
                <strong>BiKuBe</strong>
                <p>Nordic Mobile Shine — mobil bilvask i Narvik for hjem og bedrift.</p>
            </div>
            <div>
                <h5>Tjenester</h5>
                <a href="#tjenester">Utvendig vask</a>
                <a href="#tjenester">Innvendig detail</a>
                <a href="#tjenester">Steam cleaning</a>
                <a href="#tjenester">Motorrom rens</a>
                <a href="/services">Bedrift / flåteavtaler</a>
            </div>
            <div>
                <h5>Selskap</h5>
                <a href="/services">Om oss</a>
                <a href="#slik-fungerer">Hvordan det fungerer</a>
                <a href="#priser">Priser</a>
                <a href="/services">Kontakt</a>
            </div>
            <div>
                <h5>Kontakt</h5>
                <a href="tel:+4745002233">+47 45 00 22 33</a>
                <a href="mailto:hei@bikube.no">hei@bikube.no</a>
                <span>Narvik, Norway</span>
            </div>
        </div>
        <div class="wash-footer-copy">
            <span>© {{ date('Y') }} BiKuBe AS. Alle rettigheter forbeholdt.</span>
            <span>Nordic Mobile Shine er en BiKuBe-partner.</span>
        </div>
    </footer>
</div>

<style>
.wash-page{--bg:#070b12;--surface:#0e1420;--surface2:#121a29;--line:rgba(255,255,255,.08);--ink:#f3f6fb;--muted:#9aa6b8;--orange:#ff7a1a;--lime:#9be821;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;background:radial-gradient(circle at 85% 0%,rgba(255,122,26,.08),transparent 40%),radial-gradient(circle at 5% 30%,rgba(155,232,33,.06),transparent 35%),var(--bg);color:var(--ink);overflow-x:hidden}
.wash-page *{box-sizing:border-box}
.wash-page a{text-decoration:none;color:inherit}
.wash-page svg{fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.wash-nav{display:flex;align-items:center;gap:18px;padding:14px 32px;background:rgba(7,11,18,.92);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:30;backdrop-filter:blur(10px)}
.wash-brand{display:flex;align-items:center;gap:10px}
.wash-brand-mark{width:34px;height:34px;border-radius:9px;background:var(--lime);color:#0d1605;display:grid;place-items:center;font-weight:900}
.wash-brand strong{display:block;font-size:16px;line-height:1.1}
.wash-brand em{display:block;font-style:normal;font-size:10px;color:var(--lime)}
.wash-pill{background:rgba(255,122,26,.12);border:1px solid rgba(255,122,26,.4);color:var(--orange);border-radius:999px;padding:5px 12px;font-size:11.5px;font-weight:700}
.wash-links{display:flex;gap:20px;flex:1;justify-content:center;font-size:13.5px;font-weight:600;white-space:nowrap;color:#cdd5e3}
.wash-links a:hover{color:var(--orange)}
.wash-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:10px 18px;border-radius:10px;font-weight:700;font-size:14px;white-space:nowrap;border:1px solid transparent;cursor:pointer;transition:transform .2s ease,box-shadow .2s ease}
.wash-btn-primary{background:linear-gradient(135deg,var(--lime),#7fd112);color:#0d1605;box-shadow:0 8px 20px rgba(155,232,33,.25)}
.wash-btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(155,232,33,.35)}
.wash-btn-ghost{border-color:rgba(255,255,255,.18);color:var(--ink);background:rgba(255,255,255,.03)}
.wash-btn-ghost:hover{border-color:var(--orange);color:var(--orange)}
.wash-btn-lg{padding:14px 22px;font-size:15px}
.wash-photo{filter:saturate(1.12) contrast(1.07) brightness(.98)}
.wash-hero{position:relative;min-height:600px;display:flex;align-items:center;overflow:hidden;border-bottom:1px solid var(--line)}
.wash-hero-media{position:absolute;inset:0;overflow:hidden}
.wash-hero-video{position:absolute;top:50%;left:50%;min-width:100%;min-height:100%;width:auto;height:auto;transform:translate(-50%,-50%) scale(1.06);object-fit:cover}
.wash-hero-fade{position:absolute;inset:0;background:linear-gradient(100deg,rgba(5,8,14,.95) 0%,rgba(5,8,14,.74) 34%,rgba(5,8,14,.28) 62%,rgba(5,8,14,.12) 100%),linear-gradient(180deg,rgba(5,8,14,.15),rgba(5,8,14,.55))}
.wash-hero-content{position:relative;z-index:2;max-width:1320px;margin:0 auto;padding:64px 32px;width:100%;max-width:620px}
.wash-loc{display:inline-flex;align-items:center;gap:6px;color:var(--orange);font-weight:800;font-size:13px;letter-spacing:.05em;margin-bottom:14px}
.wash-loc-icon{width:15px;height:15px}
.wash-hero-content h1{margin:0 0 16px;font-size:clamp(32px,4.2vw,48px);line-height:1.12;font-weight:900}
.wash-accent{color:var(--lime)}
.wash-hero-content p{margin:0 0 10px;color:#d7dee9;font-size:16.5px;line-height:1.5;max-width:480px}
.wash-promo{color:var(--orange)!important;font-weight:700;font-size:14px!important}
.wash-hero-cta{display:flex;gap:12px;flex-wrap:wrap;margin:18px 0 24px}
.wash-hero-meta{display:flex;gap:18px;flex-wrap:wrap;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.03);padding:12px 16px}
.wash-hero-meta span{display:flex;align-items:center;gap:7px;font-size:12.5px;color:#cdd5e3;font-weight:600}
.wash-hero-meta svg{width:15px;height:15px;color:var(--lime)}
.wash-trust-strip{max-width:1320px;margin:-26px auto 0;position:relative;z-index:3;display:grid;grid-template-columns:repeat(6,1fr);gap:10px;border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:14px;box-shadow:0 20px 50px rgba(0,0,0,.4)}
.wash-trust-item{display:flex;align-items:center;gap:9px;font-size:12px;font-weight:700;color:#dde3ec}
.wash-trust-icon{flex:0 0 auto;width:32px;height:32px;border-radius:9px;background:rgba(255,122,26,.12);color:var(--orange);display:grid;place-items:center}
.wash-trust-icon svg{width:17px;height:17px}
.wash-main{max-width:1320px;margin:0 auto;padding:60px 32px 0}
.wash-section{margin-bottom:64px}
.wash-eyebrow{display:block;color:var(--orange);font-weight:800;font-size:12px;letter-spacing:.08em;text-transform:uppercase;margin-bottom:8px}
.wash-section h2{margin:0 0 28px;font-size:28px;font-weight:900}
.wash-services-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.wash-service-card{border:1px solid var(--line);border-radius:18px;background:var(--surface);overflow:hidden;transition:transform .25s cubic-bezier(.22,1,.36,1),box-shadow .25s ease,border-color .25s ease}
.wash-service-card:hover{border-color:rgba(255,122,26,.4);box-shadow:0 18px 40px rgba(0,0,0,.4)}
.wash-service-img{display:block;position:relative;aspect-ratio:16/11;background-size:cover;background-position:center;overflow:hidden}.wash-service-fx{position:absolute;inset:0;display:block;pointer-events:none}
.wash-service-body{padding:18px}
.wash-service-icon{display:inline-flex;width:34px;height:34px;border-radius:9px;background:rgba(155,232,33,.12);color:var(--lime);align-items:center;justify-content:center;margin-bottom:10px}
.wash-service-icon svg{width:18px;height:18px}
.wash-service-body h3{margin:0 0 6px;font-size:16px;font-weight:800}
.wash-service-body p{margin:0;color:var(--muted);font-size:12.5px;line-height:1.5}
.wash-pricing-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.wash-price-card{position:relative;border:1px solid var(--line);border-radius:18px;background:var(--surface);padding:26px 22px;transition:transform .25s cubic-bezier(.22,1,.36,1),box-shadow .25s ease}
.wash-price-card:hover{box-shadow:0 18px 40px rgba(0,0,0,.4)}
.wash-price-card.is-featured{border-color:var(--orange);box-shadow:0 0 0 2px rgba(255,122,26,.15)}
.wash-price-flag{position:absolute;top:-12px;right:18px;background:var(--orange);color:#1a0d02;font-size:11px;font-weight:900;padding:4px 12px;border-radius:999px;letter-spacing:.03em}
.wash-price-card h3{margin:0 0 2px;font-size:18px;font-weight:800}
.wash-price-from{margin:0;color:var(--muted);font-size:12px}
.wash-price-value{font-size:32px;font-weight:900;color:var(--lime);margin:2px 0 16px}
.wash-price-features{list-style:none;margin:0 0 14px;padding:0;display:flex;flex-direction:column;gap:9px}
.wash-price-features li{display:flex;align-items:flex-start;gap:8px;font-size:13px;color:#dde3ec}
.wash-price-features svg{width:15px;height:15px;color:var(--lime);flex:0 0 auto;margin-top:1px}
.wash-price-note{margin:0;color:var(--muted);font-size:12px;border-top:1px solid var(--line);padding-top:12px}
.wash-price-disclaimer{display:flex;align-items:center;gap:7px;justify-content:center;color:var(--muted);font-size:12px;margin:18px 0 0}
.wash-price-disclaimer svg{width:14px;height:14px}
.wash-compare-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.wash-compare-card{border:1px solid var(--line);border-radius:18px;background:var(--surface);padding:14px;transition:transform .25s cubic-bezier(.22,1,.36,1)}
.wash-compare-card h4{margin:0 0 12px;font-size:14px;font-weight:800}
.wash-compare-slider{position:relative;aspect-ratio:4/3;border-radius:12px;overflow:hidden;background:#000}
.wash-compare-slider img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.wash-compare-after-wrap{position:absolute;inset:0;clip-path:inset(0 50% 0 0)}
.wash-compare-range{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:ew-resize;margin:0}
.wash-compare-handle{position:absolute;top:0;bottom:0;left:50%;width:3px;background:var(--lime);transform:translateX(-50%);pointer-events:none;box-shadow:0 0 12px rgba(155,232,33,.6)}
.wash-compare-handle span{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:34px;height:34px;border-radius:999px;background:var(--lime);color:#0d1605;display:grid;place-items:center;font-size:14px;font-weight:900}
.wash-detail-card{display:flex;flex-direction:column}
.wash-detail-img{display:block;flex:1;border-radius:12px;background-size:cover;background-position:center;aspect-ratio:4/3}
.wash-process-grid{display:flex;align-items:stretch;gap:6px}
.wash-process-card{flex:1;min-width:0;border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:18px;display:flex;align-items:flex-start;gap:12px;transition:transform .25s cubic-bezier(.22,1,.36,1),border-color .25s ease}
.wash-process-card:hover{border-color:rgba(155,232,33,.4);transform:translateY(-4px)}
.wash-process-icon{position:relative;flex:0 0 auto;width:42px;height:42px;border-radius:12px;background:rgba(155,232,33,.12);color:var(--lime);display:grid;place-items:center}
.wash-process-icon svg{width:20px;height:20px}
.wash-process-badge{position:absolute;top:-7px;left:-7px;width:19px;height:19px;border-radius:999px;background:var(--orange);color:#1a0d02;display:grid;place-items:center;font-size:10px;font-weight:900;border:2px solid var(--surface)}
.wash-process-card strong{display:block;font-size:13.5px;margin-bottom:2px}
.wash-process-card p{margin:0;color:var(--muted);font-size:11.5px;line-height:1.4}
.wash-process-arrow{flex:0 0 auto;align-self:center;color:#445066;font-size:18px}
.wash-info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;border-top:1px solid var(--line);padding-top:48px}
.wash-check-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px}
.wash-check-list li{display:flex;align-items:flex-start;gap:9px;font-size:13.5px;color:#dde3ec}
.wash-check-list svg{width:16px;height:16px;color:var(--lime);flex:0 0 auto;margin-top:1px}
.wash-info-heading{display:flex;align-items:center;gap:7px;font-weight:800;font-size:14px;margin:0 0 4px}
.wash-info-heading svg{width:16px;height:16px;color:var(--orange)}
.wash-info-text{margin:0 0 18px;color:var(--muted);font-size:13px;line-height:1.5}
.wash-pilot-note{border:1px dashed rgba(155,232,33,.4);border-radius:14px;background:rgba(155,232,33,.06);padding:16px}
.wash-pilot-note p{margin:0;color:#cdd5e3;font-size:13px;line-height:1.55}
.wash-cta{position:relative;overflow:hidden;border-radius:24px;margin:0 32px 0;max-width:1320px;margin-left:auto;margin-right:auto}
.wash-cta-bg{position:absolute;inset:-10%;background-size:cover;background-position:center;transform:scale(1.05)}
.wash-cta-fade{position:absolute;inset:0;background:linear-gradient(100deg,rgba(5,8,14,.95),rgba(5,8,14,.82) 50%,rgba(20,10,4,.78))}
.wash-cta-content{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:44px 40px;flex-wrap:wrap}
.wash-cta-content h2{margin:0 0 8px;font-size:28px;font-weight:900;line-height:1.2}
.wash-cta-content p{margin:0;color:#cdd5e3;font-size:14px}
.wash-cta-actions{display:flex;gap:12px;flex-wrap:wrap}
.wash-cta-foot{display:flex;flex-direction:column;align-items:flex-end;gap:6px;font-size:12px;color:var(--muted)}
.wash-powered strong{color:var(--lime)}
.wash-footer{max-width:1320px;margin:48px auto 0;padding:0 32px 36px}
.wash-footer-grid{display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr;gap:24px;padding-top:36px;border-top:1px solid var(--line)}
.wash-footer-brand{display:flex;flex-direction:column;gap:8px}
.wash-footer-brand p{margin:6px 0 0;font-size:13px;color:var(--muted);line-height:1.5}
.wash-footer-grid h5{margin:0 0 10px;color:#fff;font-size:13px}
.wash-footer-grid a,.wash-footer-grid span{display:block;color:var(--muted);font-size:13px;margin-bottom:8px}
.wash-footer-copy{max-width:1320px;margin:24px auto 0;padding-top:16px;border-top:1px solid var(--line);display:flex;justify-content:space-between;color:#6b7686;font-size:12px;flex-wrap:wrap;gap:8px}
.wash-reveal{opacity:0;transform:translateY(28px);transition:opacity .7s cubic-bezier(.22,1,.36,1),transform .7s cubic-bezier(.22,1,.36,1)}
.wash-reveal.is-visible{opacity:1;transform:none}
.wash-tilt{transform-style:preserve-3d;transition:transform .2s cubic-bezier(.22,1,.36,1);will-change:transform}
@media(max-width:1100px){.wash-links{display:none}.wash-trust-strip{grid-template-columns:repeat(3,1fr)}.wash-services-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.wash-pricing-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.wash-compare-grid{grid-template-columns:1fr 1fr}.wash-info-grid{grid-template-columns:1fr}.wash-process-grid{flex-direction:column}.wash-process-arrow{display:none;transform:rotate(90deg)}.wash-cta-content{flex-direction:column;align-items:flex-start}.wash-cta-foot{align-items:flex-start}}
@media(max-width:680px){.wash-trust-strip{grid-template-columns:repeat(2,1fr)}.wash-services-grid{grid-template-columns:1fr}.wash-pricing-grid{grid-template-columns:1fr}.wash-compare-grid{grid-template-columns:1fr}.wash-footer-grid{grid-template-columns:1fr 1fr}.wash-hero{padding:36px 20px 0}}
</style>

<script>
(function () {
    var sections = document.querySelectorAll('.wash-reveal');
    if (!sections.length) return;
    if (!('IntersectionObserver' in window)) {
        sections.forEach(function (s) { s.classList.add('is-visible'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    sections.forEach(function (s) { observer.observe(s); });
})();

(function () {
    var scenes = document.querySelectorAll('.wash-tilt-scene');
    var ticking = false;
    function apply() {
        scenes.forEach(function (scene) {
            var bg = scene.querySelector('.wash-cta-bg');
            if (bg) {
                var r1 = scene.getBoundingClientRect();
                bg.style.transform = 'scale(1.06) translateY(' + (r1.top * 0.08) + 'px)';
            }
            var vid = scene.querySelector('.wash-hero-video');
            if (vid) {
                var r2 = scene.getBoundingClientRect();
                vid.style.transform = 'translate(-50%,-50%) scale(1.06) translateY(' + (r2.top * 0.06) + 'px)';
            }
        });
        ticking = false;
    }
    function onScroll() { if (!ticking) { requestAnimationFrame(apply); ticking = true; } }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    apply();
})();

(function () {
    var cards = document.querySelectorAll('.wash-tilt');
    if (!cards.length || matchMedia('(hover: none)').matches) return;
    cards.forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
            var r = card.getBoundingClientRect();
            var px = (e.clientX - r.left) / r.width - 0.5;
            var py = (e.clientY - r.top) / r.height - 0.5;
            card.style.transform = 'perspective(800px) rotateX(' + (-py * 8).toFixed(2) + 'deg) rotateY(' + (px * 10).toFixed(2) + 'deg) translateY(-5px)';
        });
        card.addEventListener('mouseleave', function () { card.style.transform = ''; });
    });
})();

(function () {
    document.querySelectorAll('[data-compare]').forEach(function (card) {
        var range = card.querySelector('.wash-compare-range');
        var afterWrap = card.querySelector('.wash-compare-after-wrap');
        var handle = card.querySelector('.wash-compare-handle');
        if (!range || !afterWrap || !handle) return;
        function update() {
            var v = range.value;
            afterWrap.style.clipPath = 'inset(0 ' + (100 - v) + '% 0 0)';
            handle.style.left = v + '%';
        }
        range.addEventListener('input', update);
        update();
    });
})();
</script>
</body>
</html>
