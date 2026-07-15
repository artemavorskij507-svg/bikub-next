@php
$isDash = $page === 'dashboard';
$isOrder = $page === 'order-detail';
$isNew = $page === 'new-order';
$isMoney = $page === 'money-documents';
$isSec = $page === 'security';
@endphp

@if($isDash)
<article class="fe-lede">
  <span class="ax-eyebrow">Narvik · lokal tjeneste-OS</span>
  <h1 class="ax-h1 fe-display">{{ $data['greeting'] }}, {{ $data['name'] }}</h1>
  <p class="fe-dek">Én redaksjonell oversikt over dine bestillinger, betalinger og dokumentasjon — bygget for klarhet, ikke for klikk.</p>
  <div class="fe-dateline"><span>{{ $data['weather'] }}</span><span>·</span><span>{{ $data['activeOrders'] }} aktive oppdrag</span><span>·</span><span>{{ $data['pendingActions'] }} venter på deg</span></div>
</article>

<section class="fe-feature">
  <svg class="nord-illus fe-feature__art" viewBox="0 0 240 160" aria-hidden="true">
    <rect width="240" height="160" fill="none"/>
    <path d="M0 120 Q60 70 120 110 T240 100 L240 160 L0 160 Z" fill="#0e2a44"/>
    <path d="M0 90 Q70 40 140 80 T240 70" fill="none" stroke="#b6f24a" stroke-width="3" opacity=".7"/>
    <path d="M30 120 L60 70 L80 100 L110 50 L140 95 L175 55 L210 100" fill="none" stroke="#5fd0ff" stroke-width="4" stroke-linejoin="round"/>
  </svg>
  <div class="fe-feature__body">
    <span class="fe-kicker">Aktiv bestilling</span>
    <h2>Dagligvarer · #UAT-COS-B3F29A0B</h2>
    <p>Godkjent og planlagt. 450,00 kr. Hentes 17. juli 2026. Ingen handling kreves fra deg nå.</p>
    <a class="ax-btn-primary" href="{{ url('/account/preview/fjord-editorial/order-detail') }}">Følg ordren →</a>
  </div>
</section>
@endif

@if($isOrder)
<article class="fe-lede">
  <span class="ax-eyebrow">Ordre · {{ $data['number'] }}</span>
  <h1 class="ax-h1 fe-display">{{ $data['title'] }}</h1>
  <p class="fe-dek">{{ $data['status'] }} · {{ $data['amount'] }} · {{ $data['scheduled'] }}</p>
</article>

<svg class="nord-illus fe-spine" viewBox="0 0 900 90" aria-hidden="true" preserveAspectRatio="none">
  <line x1="60" y1="45" x2="840" y2="45" stroke="#5fd0ff" stroke-width="3" stroke-dasharray="2 7" opacity=".7"/>
  <circle cx="60" cy="45" r="14" fill="#b6f24a"/>
  <circle cx="320" cy="45" r="12" fill="#0b1a29" stroke="#b6f24a" stroke-width="3"/>
  <circle cx="580" cy="45" r="12" fill="#0b1a29" stroke="#b6f24a" stroke-width="3"/>
  <circle cx="840" cy="45" r="12" fill="#0b1a29" stroke="#8fb0cc" stroke-width="3"/>
  <text x="60" y="80" fill="#eaf4ff" font-size="14" text-anchor="middle">Nå</text>
  <text x="320" y="80" fill="#eaf4ff" font-size="14" text-anchor="middle">Neste</text>
  <text x="580" y="80" fill="#eaf4ff" font-size="14" text-anchor="middle">Din handling</text>
  <text x="840" y="80" fill="#8fb0cc" font-size="14" text-anchor="middle">Dokumentert</text>
</svg>

<div class="fe-trek-rows">
  <div class="fe-trek-row is-now"><span class="fe-trek-n">01</span><div><strong>Nå</strong><p>{{ $data['current'] }}</p></div></div>
  <div class="fe-trek-row"><span class="fe-trek-n">02</span><div><strong>Neste</strong><p>{{ $data['next'] }}</p></div></div>
  <div class="fe-trek-row"><span class="fe-trek-n">03</span><div><strong>Din handling</strong><p>{{ $data['action'] }}</p></div></div>
  <div class="fe-trek-row"><span class="fe-trek-n">04</span><div><strong>Dokumentert</strong><p>{{ $data['evidence'] }}</p></div></div>
</div>

<section class="fe-detail">
  <h2>Detaljer</h2>
  <dl>
    <div><dt>Bestilling</dt><dd>{{ $data['number'] }}</dd></div>
    <div><dt>Planlagt</dt><dd>{{ $data['scheduled'] }}</dd></div>
    <div><dt>Betaling</dt><dd>{{ $data['amount'] }}</dd></div>
  </dl>
</section>
@endif

@if($isNew)
<article class="fe-lede">
  <span class="ax-eyebrow">Ny bestilling</span>
  <h1 class="ax-h1 fe-display">Hva trenger du hjelp til?</h1>
  <p class="fe-dek">Pris og tilgjengelighet bekreftes gjennom den eksisterende tjenesteflyten.</p>
</article>
<div class="fe-services">
  @foreach($data['services'] as $s)
  <article class="fe-row">
    <svg class="nord-illus fe-row__art" viewBox="0 0 64 64" aria-hidden="true">
      <circle cx="32" cy="32" r="28" fill="none" stroke="#b6f24a" stroke-width="3"/>
      <path d="M20 40 L32 22 L44 40" fill="none" stroke="#5fd0ff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <div class="fe-row__body">
      <h2>{{ $s['label'] }}</h2>
      <p>{{ $s['desc'] }}</p>
    </div>
    <div class="fe-row__side">
      <span class="ax-pill">{{ $s['tag'] }}</span>
      <button class="ax-btn-primary">Åpne →</button>
    </div>
  </article>
  @endforeach
</div>
@endif

@if($isMoney)
<article class="fe-lede">
  <span class="ax-eyebrow">Kontoøkonomi</span>
  <h1 class="ax-h1 fe-display">Penger & dokumenter</h1>
  <p class="fe-dek">{{ $data['payments'] }} betalinger · {{ $data['documents'] }} dokumenter. Kun runtime-fakta.</p>
</article>
<section class="fe-table">
  <div class="fe-table__head"><span>Metode</span><span>Status</span></div>
  @foreach($data['providers'] as $p)
  <div class="fe-table__row">
    <span>{{ $p['name'] }}</span>
    @if($p['ready'])<span class="ax-pill ax-pill--ready">Klar</span>@else<span class="ax-pill ax-pill--blocked">Blokkert · mangler nøkkel</span>@endif
  </div>
  @endforeach
  <p class="fe-foot">Ingen leverandørforespørsel sendes fra denne siden.</p>
</section>
@endif

@if($isSec)
<article class="fe-lede">
  <span class="ax-eyebrow">Sikkerhet</span>
  <h1 class="ax-h1 fe-display">Kontoen din</h1>
</article>
<div class="fe-services">
  <article class="fe-row">
    <svg class="nord-illus fe-row__art" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#ff7a6b" stroke-width="4"/></svg>
    <div class="fe-row__body"><h2>Kontoverifisering</h2><p>E-post ikke bekreftet.</p></div>
    <div class="fe-row__side"><button class="ax-btn-primary">Bekreft</button></div>
  </article>
  <article class="fe-row">
    <svg class="nord-illus fe-row__art" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#8fb0cc" stroke-width="4"/></svg>
    <div class="fe-row__body"><h2>Tofaktor</h2><p>Deaktivert.</p></div>
    <div class="fe-row__side"><button class="ax-btn-ghost">Konfigurer</button></div>
  </article>
  <article class="fe-row">
    <svg class="nord-illus fe-row__art" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#8fb0cc" stroke-width="4"/></svg>
    <div class="fe-row__body"><h2>Tilgangsnøkler</h2><p>Ikke konfigurert.</p></div>
    <div class="fe-row__side"><button class="ax-btn-ghost">Legg til</button></div>
  </article>
  <article class="fe-row">
    <svg class="nord-illus fe-row__art" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#58e0a8" stroke-width="4"/></svg>
    <div class="fe-row__body"><h2>Aktive økter</h2><p>{{ $data['sessions'] }} økt · Chrome · Windows.</p></div>
    <div class="fe-row__side"></div>
  </article>
</div>
@endif
