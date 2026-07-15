{{-- resources/views/preview/northern-compass.blade.php
     DIRECTION C · "Northern Compass" — map-first / journey-led.
     Owner-only preview. Reads: $data, $user, $page. --}}

@php
  // Compass rose reused across pages as the map motif.
  $bearingFor = function (int $i, int $n) {
      // spread services along a compass fan (NE .. SE)
      $start = -52; $end = 52;
      if ($n <= 1) return 0;
      return round($start + ($end - $start) * ($i / ($n - 1)));
  };
  $compassLabel = function (int $deg) {
      $deg = ($deg + 360) % 360;
      $dirs = ['N','NØ','Ø','SØ','S','SV','V','NV'];
      return $dirs[(int) round($deg / 45) % 8];
  };
@endphp

<section class="nc" data-page="{{ $page }}">
  {{-- topographic map backdrop --}}
  <div class="nc-map" aria-hidden="true">
    <svg class="nc-map__contours" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice">
      <g fill="none" stroke="currentColor">
        <path d="M-40,120 C220,60 380,190 620,150 880,110 1020,220 1260,170"/>
        <path d="M-40,220 C240,150 420,300 640,250 900,195 1040,320 1260,270"/>
        <path d="M-40,340 C260,270 430,420 660,360 940,290 1060,430 1260,380"/>
        <path d="M-40,470 C280,400 440,560 680,490 980,410 1080,560 1260,510"/>
        <path d="M-40,600 C300,540 470,690 700,620 1000,540 1120,680 1260,640"/>
      </g>
    </svg>
    <svg class="nc-map__rose" viewBox="0 0 200 200" aria-hidden="true">
      <g fill="none" stroke="currentColor" stroke-width="1">
        <circle cx="100" cy="100" r="78"/>
        <circle cx="100" cy="100" r="58"/>
        <circle cx="100" cy="100" r="30" class="nc-rose__ring"/>
      </g>
      <g class="nc-rose__ticks" stroke="currentColor" stroke-width="1">
        @for ($t = 0; $t < 360; $t += 15)
          <line x1="100" y1="22" x2="100" y2="{{ $t % 45 === 0 ? 34 : 29 }}"
                transform="rotate({{ $t }} 100 100)"/>
        @endfor
      </g>
      <polygon class="nc-rose__needle" points="100,30 110,100 100,120 90,100"/>
      <polygon class="nc-rose__needle nc-rose__needle--s" points="100,170 110,100 100,80 90,100"/>
      <circle cx="100" cy="100" r="5" class="nc-rose__hub"/>
      <text x="100" y="18" class="nc-rose__card">N</text>
      <text x="186" y="104" class="nc-rose__card">Ø</text>
      <text x="100" y="192" class="nc-rose__card">S</text>
      <text x="12" y="104" class="nc-rose__card">V</text>
    </svg>
  </div>

  {{-- ================= DASHBOARD ================= --}}
  @if ($page === 'dashboard')
    <header class="nc-hero">
      <div class="nc-hero__text">
        <span class="ax-eyebrow">Kompass · din posisjon</span>
        <h1 class="ax-h1">{{ $data['greeting'] }}, {{ $data['name'] }}</h1>
        <p class="ax-muted">Kart-visning av reisen din. Følg ruta fra der du er nå til neste
          punkt. {{ $data['weather'] }}.</p>
        <div class="nc-hero__stats">
          <span class="nc-stat"><b>{{ $data['activeOrders'] }}</b> aktiv rute</span>
          <span class="nc-stat"><b>{{ $data['pendingActions'] }}</b> handlinger venter</span>
        </div>
      </div>
      <div class="nc-hero__pos" aria-hidden="true">
        <span class="nc-here">Du er her</span>
      </div>
    </header>

    {{-- journey spine: the active order as a route waypoint --}}
    <div class="nc-spine" role="group" aria-label="Reisespor">
      <svg class="nc-spine__line" viewBox="0 0 1000 60" preserveAspectRatio="none" aria-hidden="true">
        <path class="nc-route" d="M20,30 H980"/>
      </svg>
      <ol class="nc-spine__nodes">
        <li class="nc-node nc-node--here">
          <span class="nc-node__dot"></span>
          <span class="nc-node__k">Nå</span>
          <span class="nc-node__v">Du er her</span>
        </li>
        <li class="nc-node nc-node--active">
          <span class="nc-node__dot"></span>
          <span class="nc-node__k">Aktiv rute</span>
          <span class="nc-node__v">Dagligvarer · Godkjent</span>
        </li>
        <li class="nc-node">
          <span class="nc-node__dot"></span>
          <span class="nc-node__k">Neste punkt</span>
          <span class="nc-node__v">Pakking</span>
        </li>
      </ol>
    </div>

    {{-- quick nav as compass directions --}}
    <nav class="nc-directions" aria-label="Kompasspunkter">
      <a class="nc-dir" href="{{ url('/account/preview/'.$direction.'/order-detail') }}">
        <span class="nc-dir__bear">N</span>
        <span class="nc-dir__label">Ordredetalj</span>
        <span class="nc-dir__sub">Følg TREK-ruta</span>
      </a>
      <a class="nc-dir nc-dir--primary" href="{{ url('/account/preview/'.$direction.'/new-order') }}">
        <span class="nc-dir__bear">Ø</span>
        <span class="nc-dir__label">Ny bestilling</span>
        <span class="nc-dir__sub">Sett ny kurs</span>
      </a>
      <a class="nc-dir" href="{{ url('/account/preview/'.$direction.'/money-documents') }}">
        <span class="nc-dir__bear">S</span>
        <span class="nc-dir__label">Penger &amp; dok.</span>
        <span class="nc-dir__sub">Sjekkpunkter</span>
      </a>
      <a class="nc-dir" href="{{ url('/account/preview/'.$direction.'/security') }}">
        <span class="nc-dir__bear">V</span>
        <span class="nc-dir__label">Sikkerhet</span>
        <span class="nc-dir__sub">Vaktstasjoner</span>
      </a>
    </nav>

  {{-- ================= ORDER DETAIL (CENTERPIECE) ================= --}}
  @elseif ($page === 'order-detail')
    <header class="nc-ordhead">
      <div>
        <span class="ax-eyebrow">Rute · {{ $data['number'] }}</span>
        <h1 class="ax-h1">{{ $data['title'] }}</h1>
        <p class="ax-muted">Planlagt {{ $data['scheduled'] }} · {{ $data['amount'] }}</p>
      </div>
      <span class="nc-status">{{ $data['status'] }}</span>
    </header>

    {{-- TREK compass route: 4 waypoints drawn as an actual path --}}
    <section class="nc-trek" aria-label="TREK reisespor">
      <div class="nc-trek__head">
        <span class="ax-eyebrow">TREK · kompassrute</span>
        <span class="nc-trek__legend">Nå → Neste → Din handling → Dokumentert</span>
      </div>

      <div class="nc-trek__map">
        <svg class="nc-trek__svg" viewBox="0 0 1000 220" preserveAspectRatio="none" aria-hidden="true">
          {{-- faint full path --}}
          <path class="nc-trek__track" d="M90,150 C240,60 360,60 500,140 640,220 760,220 910,120"/>
          {{-- drawn progress path --}}
          <path class="nc-trek__path" d="M90,150 C240,60 360,60 500,140 640,220 760,220 910,120"/>
        </svg>

        <ol class="nc-trek__wp">
          <li class="nc-wp nc-wp--current">
            <span class="nc-wp__node"><span class="nc-wp__pulse"></span></span>
            <span class="nc-wp__k">Nå</span>
            <span class="nc-wp__v">{{ $data['current'] }}</span>
          </li>
          <li class="nc-wp">
            <span class="nc-wp__node"></span>
            <span class="nc-wp__k">Neste</span>
            <span class="nc-wp__v">{{ $data['next'] }}</span>
          </li>
          <li class="nc-wp">
            <span class="nc-wp__node"></span>
            <span class="nc-wp__k">Din handling</span>
            <span class="nc-wp__v">{{ $data['action'] }}</span>
          </li>
          <li class="nc-wp nc-wp--dest">
            <span class="nc-wp__node"></span>
            <span class="nc-wp__k">Dokumentert</span>
            <span class="nc-wp__v">{{ $data['evidence'] }}</span>
          </li>
        </ol>
      </div>
    </section>

    <div class="nc-detailgrid">
      <div class="nc-detail">
        <span class="nc-detail__k">Ordrenummer</span>
        <span class="nc-detail__v">{{ $data['number'] }}</span>
      </div>
      <div class="nc-detail">
        <span class="nc-detail__k">Status</span>
        <span class="nc-detail__v">{{ $data['status'] }}</span>
      </div>
      <div class="nc-detail">
        <span class="nc-detail__k">Planlagt</span>
        <span class="nc-detail__v">{{ $data['scheduled'] }}</span>
      </div>
      <div class="nc-detail">
        <span class="nc-detail__k">Beløp</span>
        <span class="nc-detail__v">{{ $data['amount'] }}</span>
      </div>
    </div>

    <div class="nc-cta">
      <button class="ax-btn-primary" type="button">Åpne ordre</button>
      <button class="ax-btn-ghost" type="button">Kontakt støtte</button>
    </div>

  {{-- ================= NEW ORDER (radial bearings) ================= --}}
  @elseif ($page === 'new-order')
    <header class="nc-ordhead">
      <div>
        <span class="ax-eyebrow">Sett kurs · velg tjeneste</span>
        <h1 class="ax-h1">Ny bestilling</h1>
        <p class="ax-muted">Hver tjeneste er en peiling fra der du står. Velg retning for å
          starte ei ny rute.</p>
      </div>
    </header>

    @php $svc = $data['services']; $n = count($svc); @endphp
    <div class="nc-fan">
      <div class="nc-fan__origin" aria-hidden="true">
        <span class="nc-here">Start</span>
      </div>
      <ul class="nc-bearings">
        @foreach ($svc as $i => $s)
          @php $deg = $bearingFor($i, $n); @endphp
          <li class="nc-bear" style="--bear: {{ $deg }}deg;">
            <span class="nc-bear__peil">{{ $compassLabel($deg + 90) }} · {{ ($deg+360)%360 }}°</span>
            <span class="nc-bear__label">{{ $s['label'] }}</span>
            <span class="nc-bear__desc">{{ $s['desc'] }}</span>
            <span class="ax-pill">{{ $s['tag'] }}</span>
          </li>
        @endforeach
      </ul>
    </div>

    <div class="nc-cta">
      <button class="ax-btn-primary" type="button">Fortsett med valgt kurs</button>
    </div>

  {{-- ================= MONEY & DOCUMENTS (checkpoint list) ================= --}}
  @elseif ($page === 'money-documents')
    <header class="nc-ordhead">
      <div>
        <span class="ax-eyebrow">Rute · sjekkpunkter</span>
        <h1 class="ax-h1">Penger &amp; dokumenter</h1>
        <p class="ax-muted">Betalingsleverandører langs ruta. Grønt sjekkpunkt = klart,
          rødt = sperret.</p>
        <div class="nc-hero__stats">
          <span class="nc-stat"><b>{{ $data['payments'] }}</b> betalinger</span>
          <span class="nc-stat"><b>{{ $data['documents'] }}</b> dokumenter</span>
        </div>
      </div>
    </header>

    <ol class="nc-checkpoints" aria-label="Leverandør-sjekkpunkter">
      @foreach ($data['providers'] as $p)
        <li class="nc-cp {{ $p['ready'] ? 'is-ready' : 'is-blocked' }}">
          <span class="nc-cp__node" aria-hidden="true"></span>
          <span class="nc-cp__name">{{ $p['name'] }}</span>
          <span class="ax-pill {{ $p['ready'] ? 'ax-pill--ready' : 'ax-pill--blocked' }}">
            {{ $p['ready'] ? 'Klart' : 'Sperret' }}
          </span>
        </li>
      @endforeach
    </ol>

  {{-- ================= SECURITY (checkpoint trail w/ shields) ================= --}}
  @elseif ($page === 'security')
    @php
      $checks = [
        ['k' => 'E-post bekreftet', 'ok' => $data['emailVerified']],
        ['k' => 'To-faktor', 'ok' => $data['twoFactor']],
        ['k' => 'Passnøkler', 'ok' => $data['passkeys']],
      ];
    @endphp
    <header class="nc-ordhead">
      <div>
        <span class="ax-eyebrow">Vaktspor · verifisering</span>
        <h1 class="ax-h1">Sikkerhet</h1>
        <p class="ax-muted">Følg vaktstasjonene langs ruta. Hver stasjon må passeres for full
          beskyttelse. {{ $data['sessions'] }} aktiv økt.</p>
      </div>
    </header>

    <ol class="nc-trail" aria-label="Sikkerhets-vaktspor">
      @foreach ($checks as $c)
        <li class="nc-guard {{ $c['ok'] ? 'is-ok' : 'is-open' }}">
          <span class="nc-guard__shield" aria-hidden="true">
            <svg viewBox="0 0 24 28"><path d="M12 1 22 5v9c0 7-5 11-10 13C7 25 2 21 2 14V5z"/></svg>
          </span>
          <span class="nc-guard__k">{{ $c['k'] }}</span>
          <span class="ax-pill {{ $c['ok'] ? 'ax-pill--ready' : 'ax-pill--blocked' }}">
            {{ $c['ok'] ? 'Passert' : 'Ikke passert' }}
          </span>
        </li>
      @endforeach
    </ol>

    <div class="nc-cta">
      <button class="ax-btn-primary" type="button">Fullfør neste vaktstasjon</button>
    </div>
  @endif
</section>
