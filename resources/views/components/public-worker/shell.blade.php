@props(['title' => 'BiKuBe Worker'])
@php($localeFlags = ['nb' => '🇳🇴', 'en' => '🇬🇧', 'uk' => '🇺🇦', 'ru' => '🇷🇺'])
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/theme-palette.css') }}">
    <script>window.BKB_THEME_SURFACE='worker-applicant'</script>
    <script src="{{ asset('js/theme-palette.js') }}" defer></script>
    <title>{{ $title }} — BiKuBe</title>
    <style>
        :root{--accent:#9CFF3F;--accent-2:#22D3EE;--ink:#eaf3ff;--muted:#93a6bd;--panel:rgba(9,18,32,.78);--panel-2:rgba(15,27,47,.72);--line:rgba(148,163,184,.22);--danger:#fb7185;--ok:#9CFF3F;--shadow:0 26px 90px rgba(0,0,0,.38)}
        .bkb-theme-palette-enabled{--accent:var(--bkb-accent,#9CFF3F);--accent-2:var(--bkb-accent-2,#22D3EE)}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;min-height:100vh;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:#06111f;overflow-x:hidden}body:before{content:"";position:fixed;inset:0;z-index:-3;background:radial-gradient(circle at 8% 8%,rgba(156,255,63,.19),transparent 28%),radial-gradient(circle at 92% 16%,rgba(34,211,238,.18),transparent 30%),linear-gradient(135deg,#07111f 0%,#0b1c31 50%,#06111f 100%)}body:after{content:"";position:fixed;inset:0;z-index:-2;background-image:linear-gradient(rgba(148,163,184,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(148,163,184,.045) 1px,transparent 1px);background-size:44px 44px;mask-image:linear-gradient(to bottom,black,transparent 86%)}
        a{color:inherit}.bkb-public-module{width:min(1180px,100%);margin:0 auto;padding:24px clamp(14px,3vw,28px) 46px}.bkb-top{position:sticky;top:10px;z-index:40;display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px;padding:10px;border:1px solid var(--line);border-radius:28px;background:rgba(7,17,31,.76);backdrop-filter:blur(18px);box-shadow:0 16px 50px rgba(0,0,0,.22)}.brand{display:flex;align-items:center;gap:12px;font-weight:950;letter-spacing:.04em;text-decoration:none}.brand-mark{position:relative;width:46px;height:46px;border-radius:17px;display:grid;place-items:center;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#07111f;box-shadow:0 0 36px rgba(156,255,63,.28);isolation:isolate}.brand-mark:after{content:"";position:absolute;inset:8px;border:1px solid rgba(7,17,31,.38);border-radius:12px}.brand small{display:block;color:var(--muted);font-size:10px;letter-spacing:.18em;text-transform:uppercase}.tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}.lang{display:flex;gap:4px;padding:5px;border:1px solid var(--line);border-radius:999px;background:rgba(4,10,20,.82);box-shadow:inset 0 0 0 1px rgba(255,255,255,.02)}.lang form{margin:0}.lang button{min-width:50px;height:40px;border:0;border-radius:999px;padding:0 10px;background:transparent;color:#adc0d5;font-weight:950;letter-spacing:.04em;cursor:pointer;display:flex;align-items:center;gap:6px;justify-content:center}.lang button.active{background:linear-gradient(135deg,rgba(156,255,63,.28),rgba(34,211,238,.12));color:#f0ffe5;box-shadow:0 8px 22px rgba(156,255,63,.12)}.lang .flag{position:relative;display:inline-block;width:22px;height:16px;border-radius:4px;box-shadow:0 0 0 1px rgba(255,255,255,.22);overflow:hidden;background:#334155}.lang .flag-nb{background:#ba0c2f}.lang .flag-nb:before{content:"";position:absolute;left:6px;top:0;width:4px;height:100%;background:#fff;box-shadow:3px 0 0 #00205b}.lang .flag-nb:after{content:"";position:absolute;left:0;top:6px;width:100%;height:4px;background:#fff;box-shadow:0 3px 0 #00205b}.lang .flag-en{background:linear-gradient(90deg,transparent 42%,#fff 42% 58%,transparent 58%),linear-gradient(0deg,transparent 38%,#fff 38% 62%,transparent 62%),#012169}.lang .flag-en:before{content:"";position:absolute;left:9px;top:0;width:4px;height:100%;background:#c8102e}.lang .flag-en:after{content:"";position:absolute;left:0;top:6px;width:100%;height:4px;background:#c8102e}.lang .flag-uk{background:linear-gradient(180deg,#0057b7 0 50%,#ffd700 50%)}.lang .flag-ru{background:linear-gradient(180deg,#fff 0 33%,#0039a6 33% 66%,#d52b1e 66%)}.lang .code{font-size:12px}.bkb-palette{position:relative}.bkb-palette__toggle{width:46px;height:46px;border-radius:999px;border:1px solid rgba(255,255,255,.64);background:radial-gradient(circle,var(--accent) 0 12%,#06111f 14% 34%,rgba(255,255,255,.1) 36%);color:transparent;cursor:pointer;box-shadow:0 12px 28px rgba(0,0,0,.22)}.bkb-palette__toggle span{display:none}.bkb-palette__panel{position:absolute;right:0;top:54px;z-index:60;width:min(300px,calc(100vw - 28px));border:1px solid var(--line);border-radius:22px;padding:14px;background:#0b1728;box-shadow:0 24px 70px rgba(0,0,0,.48)}.bkb-palette__panel header{display:grid}.bkb-palette__swatches{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:12px 0}.bkb-palette__swatches button{height:30px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:var(--swatch)}.bkb-palette__panel input{width:100%;background:#07111f;color:#eaf3ff;border:1px solid var(--line);border-radius:12px;padding:8px}.bkb-palette__actions{display:flex;gap:8px;margin-top:10px}.bkb-palette__actions button{flex:1;border:0;border-radius:12px;padding:9px;background:rgba(156,255,63,.16);color:#eaffd7;font-weight:900}
        .hero{position:relative;overflow:hidden;border:1px solid var(--line);border-radius:38px;background:linear-gradient(145deg,rgba(15,23,42,.94),rgba(8,16,29,.86));box-shadow:var(--shadow);padding:clamp(24px,5vw,58px)}.hero:before{content:"";position:absolute;right:-80px;top:-90px;width:320px;height:320px;border-radius:999px;background:radial-gradient(circle,rgba(156,255,63,.26),transparent 67%);animation:orb 9s ease-in-out infinite}.hero:after{content:"";position:absolute;left:8%;bottom:-120px;width:260px;height:260px;border-radius:999px;background:radial-gradient(circle,rgba(34,211,238,.18),transparent 70%);animation:orb 11s ease-in-out infinite reverse}.hero>*{position:relative;z-index:1}.kicker{display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(156,255,63,.28);border-radius:999px;padding:7px 11px;color:#d9ffc2;background:rgba(156,255,63,.08);font-size:12px;font-weight:950;text-transform:uppercase;letter-spacing:.12em}.hero h1{max-width:850px;font-size:clamp(38px,7vw,86px);line-height:.9;margin:18px 0 16px;letter-spacing:-.07em;text-wrap:balance}.lead{max-width:760px;color:#bad0e8;font-size:clamp(16px,2vw,20px);line-height:1.65}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin-top:20px}.card{border:1px solid var(--line);border-radius:26px;background:var(--panel);padding:20px;box-shadow:0 18px 50px rgba(0,0,0,.16)}.card h2,.card h3{margin:0 0 10px;letter-spacing:-.03em}.muted{color:var(--muted)}.warn{border-color:rgba(245,158,11,.35);background:rgba(245,158,11,.1)}.button,button.primary{display:inline-flex;min-height:48px;align-items:center;justify-content:center;gap:8px;border:0;border-radius:16px;background:linear-gradient(135deg,var(--accent),var(--accent-2));color:#07111f;padding:13px 18px;font-weight:950;text-decoration:none;cursor:pointer;box-shadow:0 14px 34px rgba(156,255,63,.18)}label{display:block;margin:12px 0;color:#dbeafe;font-weight:760}input,select,textarea{width:100%;margin-top:6px;border:1px solid rgba(148,163,184,.28);border-radius:16px;background:rgba(2,6,23,.72);color:#e5f1ff;padding:13px;font:inherit}textarea{min-height:110px}fieldset{border:1px solid rgba(148,163,184,.28);border-radius:22px;margin:16px 0;padding:14px}legend{color:#c7d2fe;font-weight:950}fieldset label,.check{display:flex;gap:9px;align-items:flex-start;font-weight:650}.check input,fieldset input{width:auto;margin-top:4px}.error{color:#fecaca;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:16px;padding:12px}.footer{margin:18px 0;color:var(--muted);font-size:13px}.reveal{opacity:0;transform:translateY(20px);transition:opacity .7s ease,transform .7s ease}.reveal.is-visible{opacity:1;transform:none}@keyframes orb{0%,100%{transform:translate3d(0,0,0) scale(1)}50%{transform:translate3d(-18px,22px,0) scale(1.08)}}@media (prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;transition:none!important;scroll-behavior:auto!important}.reveal{opacity:1;transform:none}}@media(max-width:720px){.bkb-top{position:relative;top:auto;align-items:flex-start;flex-wrap:wrap}.brand small{max-width:140px}.tools{width:100%;justify-content:flex-start}.lang{width:100%;overflow:auto}.lang button{min-width:54px}.hero{border-radius:28px}.card{border-radius:22px}}
    </style>
</head>
<body>
<main class="bkb-public-module">
    <header class="bkb-top">
        <a class="brand" href="{{ url('/') }}">
            <span class="brand-mark" aria-hidden="true">◆</span>
            <span>BiKuBe<small>{{ __('bikube.worker_apply.module') }}</small></span>
        </a>
        <div class="tools">
            <div class="lang" aria-label="{{ __('bikube.localization.choose_language') }}">
                @foreach(config('bikube_locales.supported', []) as $locale => $name)
                    <form method="post" action="{{ route('locale.update') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <button class="{{ app()->getLocale() === $locale ? 'active' : '' }}" type="submit" title="{{ $name }}"><span class="flag flag-{{ $locale }}" aria-hidden="true"></span><span class="code">{{ strtoupper($locale) }}</span></button>
                    </form>
                @endforeach
            </div>
            <x-theme-palette.picker surface="worker-applicant" />
        </div>
    </header>
    {{ $slot }}
    <p class="footer">{{ __('bikube.worker_apply.footer') }}</p>
</main>
<script>
(() => {
  const reveal = () => document.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => {
    const r = el.getBoundingClientRect(); if (r.top < innerHeight * .9) el.classList.add('is-visible');
  });
  addEventListener('scroll', reveal, {passive:true}); reveal();
})();
</script>
</body>
</html>
