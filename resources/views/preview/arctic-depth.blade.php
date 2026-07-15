@php
$isDash = $page === 'dashboard';
$isOrder = $page === 'order-detail';
$isNew = $page === 'new-order';
$isMoney = $page === 'money-documents';
$isSec = $page === 'security';
@endphp

@if($isDash)
<section class="ad-hero">
  <div class="ad-hero__art">
    <svg class="nord-illus" viewBox="0 0 320 320" aria-hidden="true">
      <defs>
        <linearGradient id="aur" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#b6f24a" stop-opacity=".9"/>
          <stop offset="1" stop-color="#5fd0ff" stop-opacity=".2"/>
        </linearGradient>
        <linearGradient id="mt" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#0e2a44"/><stop offset="1" stop-color="#06101b"/>
        </linearGradient>
      </defs>
      <path d="M0 210 Q80 150 160 200 T320 190 L320 320 L0 320 Z" fill="url(#mt)"/>
      <path d="M0 150 Q70 90 140 140 T300 120" fill="none" stroke="url(#aur)" stroke-width="14" stroke-linecap="round" opacity=".8"/>
      <path d="M0 120 Q90 60 170 110 T320 90" fill="none" stroke="#b6f24a" stroke-width="4" stroke-linecap="round" opacity=".5"/>
      <circle cx="250" cy="60" r="26" fill="#eaf4ff" opacity=".9"/>
    </svg>
  </div>
  <div class="ad-hero__copy">
    <span class="ax-eyebrow">Narvik · lokal tjeneste-OS</span>
    <h1 class="ax-h1">{{ $data['greeting'] }}, {{ $data['name'] }}</h1>
    <p class="ax-muted">Vær {{ $data['weather'] }}. Én plass for bestillinger, betalinger og dokumentasjon.</p>
    <div class="ad-quick">
      <button class="ax-btn-primary">Ny bestilling</button>
      <button class="ax-btn-ghost">Penger & dokumenter</button>
    </div>
  </div>
</section>

<div class="ad-grid">
  <article class="ax-card ad-order">
    <span class="ax-eyebrow">Aktiv bestilling</span>
    <h3>Dagligvarer · #UAT-COS-B3F29A0B</h3>
    <p class="ax-muted">Godkjent · 450,00 kr · 17. juli 2026</p>
    <a class="ax-btn-ghost" href="{{ url('/account/preview/arctic-depth/order-detail') }}">Åpne ordre</a>
  </article>
  <div class="ad-stat ax-card">
    <strong>{{ $data['activeOrders'] }}</strong>
    <span class="ax-muted">aktive oppdrag</span>
  </div>
  <div class="ad-stat ax-card">
    <strong>{{ $data['pendingActions'] }}</strong>
    <span class="ax-muted">venter på deg</span>
  </div>
  <article class="ax-card ad-chip">
    <span class="ax-pill ax-pill--ready">Pålogget · sikker</span>
    <span class="ax-pill">2 trinn fra fullføring</span>
  </article>
</div>
@endif

@if($isOrder)
<section class="ad-order-head">
  <div>
    <span class="ax-eyebrow">Ordre · {{ $data['number'] }}</span>
    <h1 class="ax-h1">{{ $data['title'] }}</h1>
    <p class="ax-muted">{{ $data['status'] }} · {{ $data['amount'] }} · {{ $data['scheduled'] }}</p>
  </div>
  <div class="ad-order-art">
    <svg class="nord-illus" viewBox="0 0 200 200" aria-hidden="true">
      <circle cx="100" cy="100" r="78" fill="none" stroke="#b6f24a" stroke-width="3" opacity=".5"/>
      <path d="M40 150 L80 90 L110 120 L160 60" fill="none" stroke="#5fd0ff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
      <circle cx="160" cy="60" r="8" fill="#ff8a2a"/>
    </svg>
  </div>
</section>

<div class="ad-trek">
  <span class="ax-eyebrow">TREK-reise · kundens historie</span>
  <ol class="ad-trek__steps">
    <li class="ad-trek__step is-now">
      <span class="ad-trek__dot"></span>
      <div><strong>Nå</strong><p>{{ $data['current'] }}</p></div>
    </li>
    <li class="ad-trek__step">
      <span class="ad-trek__dot"></span>
      <div><strong>Neste</strong><p>{{ $data['next'] }}</p></div>
    </li>
    <li class="ad-trek__step">
      <span class="ad-trek__dot"></span>
      <div><strong>Din handling</strong><p>{{ $data['action'] }}</p></div>
    </li>
    <li class="ad-trek__step">
      <span class="ad-trek__dot"></span>
      <div><strong>Dokumentert</strong><p>{{ $data['evidence'] }}</p></div>
    </li>
  </ol>
</div>

<article class="ax-card ad-detail">
  <h3>Detaljer</h3>
  <dl>
    <div><dt>Bestilling</dt><dd>{{ $data['number'] }}</dd></div>
    <div><dt>Planlagt</dt><dd>{{ $data['scheduled'] }}</dd></div>
    <div><dt>Betaling</dt><dd>{{ $data['amount'] }}</dd></div>
  </dl>
</article>
@endif

@if($isNew)
<section class="ad-new-head">
  <span class="ax-eyebrow">Ny bestilling</span>
  <h1 class="ax-h1">Hva trenger du hjelp til?</h1>
  <p class="ax-muted">Pris og tilgjengelighet bekreftes gjennom den eksisterende tjenesteflyten.</p>
</section>
<div class="ad-services">
  @foreach($data['services'] as $s)
  <article class="ax-card ad-service ad-service--{{ $loop->index % 3 }}">
    <svg class="nord-illus ad-service__ico" viewBox="0 0 48 48" aria-hidden="true">
      <circle cx="24" cy="24" r="20" fill="none" stroke="#b6f24a" stroke-width="3"/>
      <path d="M14 30 L24 16 L34 30" fill="none" stroke="#5fd0ff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <h3>{{ $s['label'] }}</h3>
    <p class="ax-muted">{{ $s['desc'] }}</p>
    <span class="ax-pill">{{ $s['tag'] }}</span>
    <button class="ax-btn-primary ad-service__cta">Åpne →</button>
  </article>
  @endforeach
</div>
@endif

@if($isMoney)
<section class="ad-money-head">
  <span class="ax-eyebrow">Kontoøkonomi</span>
  <h1 class="ax-h1">Penger & dokumenter</h1>
  <p class="ax-muted">{{ $data['payments'] }} betalinger · {{ $data['documents'] }} dokumenter</p>
</section>
<article class="ax-card ad-providers">
  <h3>Leverandørstatus (runtime-fakta)</h3>
  <ul>
    @foreach($data['providers'] as $p)
    <li>
      <span>{{ $p['name'] }}</span>
      @if($p['ready'])
        <span class="ax-pill ax-pill--ready">Klar</span>
      @else
        <span class="ax-pill ax-pill--blocked">Blokkert · mangler nøkkel</span>
      @endif
    </li>
    @endforeach
  </ul>
  <p class="ax-muted ad-foot">Ingen leverandørforespørsel sendes fra denne siden.</p>
</article>
@endif

@if($isSec)
<section class="ad-sec-head">
  <span class="ax-eyebrow">Sikkerhet</span>
  <h1 class="ax-h1">Kontoen din</h1>
</section>
<div class="ad-sec-grid">
  <article class="ax-card ad-shield">
    <svg class="nord-illus" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#ff7a6b" stroke-width="4"/></svg>
    <h3>Kontoverifisering</h3>
    <p class="ax-muted">E-post ikke bekreftet</p>
    <button class="ax-btn-primary">Bekreft e-post</button>
  </article>
  <article class="ax-card ad-shield">
    <svg class="nord-illus" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#8fb0cc" stroke-width="4"/></svg>
    <h3>Tofaktor</h3>
    <p class="ax-muted">Deaktivert</p>
    <button class="ax-btn-ghost">Konfigurer</button>
  </article>
  <article class="ax-card ad-shield">
    <svg class="nord-illus" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#8fb0cc" stroke-width="4"/></svg>
    <h3>Tilgangsnøkler</h3>
    <p class="ax-muted">Ikke konfigurert</p>
    <button class="ax-btn-ghost">Legg til</button>
  </article>
  <article class="ax-card ad-shield">
    <svg class="nord-illus" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 6 L54 14 V32 C54 46 44 54 32 58 C20 54 10 46 10 32 V14 Z" fill="none" stroke="#58e0a8" stroke-width="4"/></svg>
    <h3>Aktive økter</h3>
    <p class="ax-muted">{{ $data['sessions'] }} økt · Chrome · Windows</p>
  </article>
</div>
@endif
