<!doctype html>
<html lang="nb" class="dir-{{ $direction }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="customer-os-build" content="preview-{{ $direction }}">
  <title>BiKuBe · Preview · {{ $direction }}</title>
  <link rel="stylesheet" href="{{ asset('preview/base.css') }}">
  <link rel="stylesheet" href="{{ asset('preview/' . $direction . '.css') }}">
</head>
<body class="preview-body">
  <div class="preview-bar">
    <span class="preview-bar__tag">EIER-PREVIEW · IKKE PRODUKSJON</span>
    <nav class="preview-bar__switch">
      <a href="{{ url('/account/preview/arctic-depth/' . $page) }}" @class(['is-active' => $direction==='arctic-depth'])>A · Arctic Depth</a>
      <a href="{{ url('/account/preview/fjord-editorial/' . $page) }}" @class(['is-active' => $direction==='fjord-editorial'])>B · Fjord Editorial</a>
      <a href="{{ url('/account/preview/northern-compass/' . $page) }}" @class(['is-active' => $direction==='northern-compass'])>C · Northern Compass</a>
    </nav>
    <span class="preview-bar__page">{{ $page }}</span>
  </div>

  <div class="preview-shell">
    <aside class="preview-nav">
      <div class="preview-nav__brand"><span class="b-mark">B</span> BiKuBe</div>
      <nav>
        <a href="{{ url('/account/preview/' . $direction . '/dashboard') }}" @class(['is-active'=>$page==='dashboard'])>Oversikt</a>
        <a href="{{ url('/account/preview/' . $direction . '/order-detail') }}" @class(['is-active'=>$page==='order-detail'])>Ordredetalj</a>
        <a href="{{ url('/account/preview/' . $direction . '/new-order') }}" @class(['is-active'=>$page==='new-order'])>Ny bestilling</a>
        <a href="{{ url('/account/preview/' . $direction . '/money-documents') }}" @class(['is-active'=>$page==='money-documents'])>Penger & dokumenter</a>
        <a href="{{ url('/account/preview/' . $direction . '/security') }}" @class(['is-active'=>$page==='security'])>Sikkerhet</a>
      </nav>
      <div class="preview-nav__user">{{ $user->name ?? 'UAT' }}</div>
    </aside>

    <main class="preview-main">
      @include("preview.{$direction}", ['data' => $data, 'user' => $user, 'page' => $page])
    </main>
  </div>
</body>
</html>
