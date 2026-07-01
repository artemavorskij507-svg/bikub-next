@extends('worker.layout')
@section('title', 'Shopping — Order #' . $order->order_number)
@section('body-class', 'shopping-session')
@push('styles')
<style>
/* Brand-aligned: pulls every color from the worker layout's real design
   tokens (--green/--brand-a/--brand-b/--line/--panel/--muted/--text) instead
   of a parallel palette, so this page inherits BiKuBe's neon-lime identity,
   glass-panel blur and ambient gradient background — not a generic dark UI. */
:root{
  --shop-card:var(--panel);
  --shop-border:var(--line);
  --shop-green:var(--green);
  --shop-yellow:var(--amber);
  --shop-red:var(--danger);
  --shop-blue:var(--blue);
  --shop-muted:var(--muted);
  --shop-text:var(--text);
  --shop-focus:var(--green);
  --shop-glow:0 0 0 4px rgba(var(--brand-rgb),.16),0 0 26px rgba(var(--brand-rgb),.32);
}
body.shopping-session{color:var(--shop-text)}
/* This page renders its own header/back-link to match the order-detail mock; hide the generic worker topbar to avoid a duplicate title. */
body.shopping-session .worker-topbar{display:none}
body.shopping-session .worker-content{padding-top:1rem}
.shop-wrap{max-width:1280px;margin:0 auto;padding:0 .75rem 6rem}
.visually-hidden{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
.kicker{display:inline-flex;align-items:center;gap:.4rem;margin:0 0 .3rem;color:var(--shop-green);font-size:.66rem;font-weight:950;letter-spacing:.12em;text-transform:uppercase}
.live-dot{width:7px;height:7px;border-radius:999px;background:var(--green);box-shadow:0 0 0 0 rgba(var(--brand-rgb),.6);animation:live-pulse 1.8s infinite}
@keyframes live-pulse{0%{box-shadow:0 0 0 0 rgba(var(--brand-rgb),.55)}70%{box-shadow:0 0 0 7px rgba(var(--brand-rgb),0)}100%{box-shadow:0 0 0 0 rgba(var(--brand-rgb),0)}}
.glass{position:relative;border:1px solid var(--shop-border);border-radius:18px;background:var(--shop-card);backdrop-filter:blur(18px);box-shadow:0 18px 48px rgba(0,0,0,.24)}
.glass:before{content:"";position:absolute;top:0;left:1.1rem;right:1.1rem;height:2px;border-radius:2px;background:linear-gradient(90deg,transparent,var(--brand-a),var(--brand-b),transparent);opacity:.65}
.watermark{position:absolute;top:1.1rem;right:1.1rem;display:flex;align-items:center;gap:.3rem;font-size:.68rem;font-weight:900;color:var(--shop-muted);opacity:.5;letter-spacing:.02em}
.watermark .wm-mark{width:16px;height:16px;border-radius:5px;background:linear-gradient(135deg,var(--brand-a),var(--brand-b));display:inline-block}
.icon-badge{display:inline-grid;place-items:center;border-radius:13px;flex-shrink:0;font-size:1.25rem;background:linear-gradient(155deg,rgba(var(--brand-rgb),.22),rgba(var(--brand-rgb),.05));box-shadow:inset 0 0 0 1px rgba(var(--brand-rgb),.25)}
.icon-badge.is-store{background:linear-gradient(155deg,rgba(245,189,84,.25),rgba(245,189,84,.06));box-shadow:inset 0 0 0 1px rgba(245,189,84,.3)}
.icon-badge.is-customer{background:linear-gradient(155deg,rgba(85,217,255,.25),rgba(85,217,255,.06));box-shadow:inset 0 0 0 1px rgba(85,217,255,.3)}
.icon-badge.is-danger{background:linear-gradient(155deg,rgba(251,113,133,.25),rgba(251,113,133,.06));box-shadow:inset 0 0 0 1px rgba(251,113,133,.3)}
.icon-badge.is-amber{background:linear-gradient(155deg,rgba(245,189,84,.25),rgba(245,189,84,.06));box-shadow:inset 0 0 0 1px rgba(245,189,84,.3)}
.route-mini{display:flex;flex-direction:column;gap:0;margin:.2rem 0 1rem}
.route-stop{display:flex;align-items:flex-start;gap:.6rem;position:relative;padding-bottom:1rem}
.route-stop:last-child{padding-bottom:0}
.route-pin{width:10px;height:10px;border-radius:999px;margin-top:.3rem;flex-shrink:0;position:relative;z-index:1}
.route-pin.is-store{background:var(--amber);box-shadow:0 0 0 3px rgba(245,189,84,.18)}
.route-pin.is-customer{background:var(--green);box-shadow:0 0 0 3px rgba(var(--brand-rgb),.18)}
.route-stop:not(:last-child):after{content:"";position:absolute;left:4px;top:1rem;bottom:-.2rem;width:0;border-left:2px dashed var(--shop-border)}
.route-info{flex:1;min-width:0}
.route-label{font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--shop-muted);margin:0 0 .1rem}
.route-value{font-size:.82rem;font-weight:700;margin:0;line-height:1.3}
.stat-trio{display:grid;grid-template-columns:1fr 1fr 1fr;gap:.6rem;margin-bottom:.8rem}
.stat-chip{display:flex;flex-direction:column;gap:.3rem;padding:.65rem .55rem;border-radius:12px;background:rgba(5,14,25,.5);border:1px solid var(--shop-border)}
.stat-chip-top{display:flex;align-items:center;gap:.35rem;font-size:.64rem;font-weight:800;color:var(--shop-muted);text-transform:uppercase;letter-spacing:.03em}
.stat-chip-val{font-size:1rem;font-weight:900;color:var(--shop-text)}
.stat-chip.is-remaining .stat-chip-val{color:var(--green)}

/* ---- header ---- */
.shop-back{display:inline-flex;align-items:center;gap:.4rem;color:var(--shop-muted);text-decoration:none;font-size:.85rem;font-weight:700;margin-bottom:.6rem}
.shop-back:hover{color:var(--shop-text)}
.shop-headrow{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1.1rem}
.shop-heading{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
.shop-heading h1{font-size:1.4rem;font-weight:900;margin:0;letter-spacing:-.01em}
.status-badge{display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .68rem;border-radius:999px;font-size:.7rem;font-weight:900;letter-spacing:.02em}
.status-badge.is-progress{background:linear-gradient(135deg,rgba(var(--brand-rgb),.22),rgba(var(--brand-rgb),.08));color:var(--green);border:1px solid rgba(var(--brand-rgb),.4);box-shadow:0 0 18px rgba(var(--brand-rgb),.18)}
.status-badge.is-done{background:rgba(85,217,255,.12);color:var(--blue);border:1px solid rgba(85,217,255,.32)}
.status-badge.is-cancelled{background:rgba(251,113,133,.12);color:var(--danger);border:1px solid rgba(251,113,133,.32)}
.shop-subtitle{margin:.3rem 0 0;color:var(--shop-muted);font-size:.85rem}
.shop-head-actions{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
.hd-btn{display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--shop-border);background:var(--shop-card);color:var(--shop-text);border-radius:12px;padding:.55rem .9rem;font-size:.82rem;font-weight:800;text-decoration:none;cursor:pointer;backdrop-filter:blur(10px)}
.hd-btn:hover{border-color:rgba(var(--brand-rgb),.4)}
.hd-icon-btn{position:relative;display:inline-grid;place-items:center;width:42px;height:42px;border:1px solid var(--shop-border);background:var(--shop-card);border-radius:12px;color:var(--shop-text);text-decoration:none;cursor:pointer}
.hd-icon-btn:hover{border-color:rgba(var(--brand-rgb),.4)}
.hd-badge{position:absolute;top:-5px;right:-5px;min-width:16px;height:16px;border-radius:999px;background:var(--green);color:#04150e;font-size:.62rem;font-weight:900;display:grid;place-items:center;padding:0 3px;box-shadow:0 0 10px rgba(var(--brand-rgb),.6)}
.hd-chip{display:inline-flex;align-items:center;gap:.4rem;border:1px solid rgba(245,189,84,.3);background:rgba(245,189,84,.1);color:var(--amber);border-radius:999px;padding:.45rem .8rem;font-size:.72rem;font-weight:800;white-space:nowrap}
.hd-chip-dot{width:7px;height:7px;border-radius:999px;background:var(--amber)}

/* ---- timeline ---- */
.timeline-card{padding:1.1rem 1.1rem 1.2rem;display:grid;grid-template-columns:1.4fr 1fr;gap:1.5rem;margin-bottom:1rem}
.timeline-row{display:flex;align-items:flex-start}
.tl-step{display:flex;flex-direction:column;align-items:center;flex:1;text-align:center;position:relative}
.tl-dot{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;font-size:1.05rem;background:rgba(148,163,184,.08);border:1px solid var(--shop-border);color:var(--shop-muted);z-index:1;transition:transform .2s}
.tl-step.is-done .tl-dot{background:rgba(var(--brand-rgb),.16);border-color:rgba(var(--brand-rgb),.4);color:var(--green)}
.tl-step.is-current .tl-dot{background:linear-gradient(135deg,var(--brand-a),var(--brand-b));border-color:transparent;color:#04150e;box-shadow:var(--shop-glow);transform:scale(1.08)}
.tl-step.is-cancelled .tl-dot{background:rgba(251,113,133,.14);border-color:rgba(251,113,133,.35);color:var(--danger)}
.tl-line{position:absolute;top:21px;left:-50%;width:100%;height:2px;background:var(--shop-border);z-index:0}
.tl-step:first-child .tl-line{display:none}
.tl-step.is-done .tl-line,.tl-step.is-current .tl-line{background:linear-gradient(90deg,var(--brand-a),var(--brand-b))}
.tl-label{margin-top:.55rem;font-size:.72rem;font-weight:800;color:var(--shop-text)}
.tl-step.is-current .tl-label{color:var(--green)}
.tl-time{margin-top:.1rem;font-size:.68rem;color:var(--shop-muted)}
.budget-panel{border-left:1px solid var(--shop-border);padding-left:1.5rem;display:flex;flex-direction:column;justify-content:center}
.budget-row{display:flex;justify-content:space-between;font-size:.78rem;color:var(--shop-muted);margin-bottom:.35rem}
.budget-row b{color:var(--shop-text);font-size:.95rem}
.budget-row.remaining b{color:var(--green);font-size:1.1rem}
.budget-bar{height:8px;background:rgba(148,163,184,.1);border-radius:99px;overflow:hidden;margin:.5rem 0}
.budget-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,var(--brand-a),var(--brand-b));box-shadow:0 0 12px rgba(var(--brand-rgb),.45);transition:width .4s}
.budget-fill.over{background:var(--danger);box-shadow:none}

/* ---- 3-column layout ---- */
.shop-grid{display:grid;grid-template-columns:1.2fr 1fr .95fr;gap:1rem;align-items:start}
@media (max-width:1100px){.shop-grid{grid-template-columns:1fr}}
@media (max-width:880px){.timeline-card{grid-template-columns:1fr}.budget-panel{border-left:0;border-top:1px solid var(--shop-border);padding-left:0;padding-top:1rem}.tl-label{font-size:.62rem}}
.panel{padding:1.1rem}
.panel-title{font-size:.95rem;font-weight:900;margin:0 0 .25rem}
.panel-sub{font-size:.78rem;color:var(--shop-muted);margin:0 0 .9rem}

/* ---- items ---- */
.items-list{display:grid;gap:.6rem;list-style:none;margin:0 0 .8rem;padding:0}
.item-card{background:rgba(5,14,25,.6);border:1px solid var(--shop-border);border-radius:14px;padding:.8rem;transition:border-color .2s,box-shadow .2s}
.item-card.status-found{border-color:rgba(var(--brand-rgb),.42);box-shadow:0 0 0 1px rgba(var(--brand-rgb),.08)}
.item-card.status-missing{border-color:rgba(251,113,133,.35)}
.item-card.status-substituted{border-color:rgba(245,189,84,.35)}
.item-top{display:flex;gap:.7rem}
.item-thumb{display:grid;place-items:center;font-size:1.4rem;overflow:hidden}
.item-info{flex:1;min-width:0}
.item-name{font-size:.88rem;font-weight:800;margin:0 0 .1rem;line-height:1.25}
.item-meta{font-size:.72rem;color:var(--shop-muted);margin:0}
.ean-badge{display:inline-block;background:rgba(2,8,18,.6);border:1px solid var(--shop-border);border-radius:6px;padding:.1rem .4rem;font-size:.63rem;font-family:monospace;color:var(--shop-muted);margin-top:.25rem}
.item-price{text-align:right;flex-shrink:0}
.item-price-main{font-size:.92rem;font-weight:900}
.item-qty{font-size:.68rem;color:var(--shop-muted);margin-top:.1rem}
.item-price-scanned{font-size:.78rem;color:var(--green);margin-top:.15rem;font-weight:700}
.scanned-name{font-size:.7rem;color:var(--green);margin:.3rem 0 0}
.item-status-pill{display:inline-flex;align-items:center;gap:.3rem;font-size:.64rem;font-weight:800;color:var(--shop-muted);margin-top:.4rem}
.item-status-pill .dot{width:6px;height:6px;border-radius:999px;background:var(--shop-muted)}
.status-found .item-status-pill{color:var(--green)}.status-found .dot{background:var(--green);box-shadow:0 0 8px rgba(var(--brand-rgb),.7)}
.status-missing .item-status-pill{color:var(--danger)}.status-missing .dot{background:var(--danger)}
.status-substituted .item-status-pill{color:var(--amber)}.status-substituted .dot{background:var(--amber)}
.item-actions{display:flex;gap:.45rem;margin-top:.65rem;flex-wrap:wrap}
.ia-btn{display:inline-flex;align-items:center;gap:.3rem;border:1px solid var(--shop-border);background:transparent;border-radius:9px;padding:.35rem .7rem;font-size:.74rem;font-weight:800;color:var(--shop-muted);cursor:pointer}
.ia-btn[aria-pressed="true"].btn-missing{background:rgba(251,113,133,.12);border-color:rgba(251,113,133,.4);color:var(--danger)}
.ia-btn[aria-pressed="true"].btn-sub{background:rgba(245,189,84,.12);border-color:rgba(245,189,84,.4);color:var(--amber)}
.sub-note-row{display:none;gap:.4rem;margin-top:.55rem}
.sub-note-row.active{display:flex}
.sub-note-input{flex:1;background:rgba(2,8,18,.6);border:1px solid var(--shop-border);border-radius:9px;padding:.45rem .6rem;color:var(--shop-text);font-size:.78rem}
.sub-note-save{background:var(--amber);color:#1c1303;border:none;border-radius:9px;padding:.45rem .7rem;font-size:.74rem;font-weight:900;cursor:pointer}
.add-item-btn{width:100%;border:1px dashed var(--shop-border);background:transparent;color:var(--shop-muted);border-radius:12px;padding:.7rem;font-size:.82rem;font-weight:800;cursor:pointer;margin-bottom:.7rem}
.add-item-btn:hover{border-color:rgba(var(--brand-rgb),.35);color:var(--shop-text)}
.hint-box{display:flex;gap:.6rem;background:rgba(85,217,255,.07);border:1px solid rgba(85,217,255,.22);border-radius:12px;padding:.7rem .8rem;font-size:.78rem;color:#bfeeff}
.hint-box b{display:block;color:#e0f7ff;margin-bottom:.15rem}
.no-items{text-align:center;padding:2rem 1rem;color:var(--shop-muted)}

/* ---- scan panel ---- */
.scan-btn{display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;background:linear-gradient(135deg,var(--brand-a),var(--brand-b));color:#04150e;border:none;border-radius:12px;padding:.75rem 1rem;font-weight:900;font-size:.92rem;cursor:pointer;box-shadow:0 14px 32px rgba(var(--brand-rgb),.22)}
.scan-btn.secondary{background:transparent;color:var(--shop-text);border:1px solid var(--shop-border);box-shadow:none}
.scan-btn:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
.scan-or{display:flex;align-items:center;gap:.6rem;margin:.85rem 0;color:var(--shop-muted);font-size:.72rem;font-weight:800;text-transform:uppercase}
.scan-or:before,.scan-or:after{content:"";flex:1;height:1px;background:var(--shop-border)}
.manual-row{display:flex;gap:.5rem;margin-top:.6rem}
.scan-input{flex:1;background:rgba(5,14,25,.7);border:1px solid var(--shop-border);border-radius:10px;padding:.6rem .8rem;color:var(--shop-text);font-size:.9rem;font-weight:700;letter-spacing:.06em}
.scan-input:focus-visible{outline:2px solid var(--shop-focus);outline-offset:1px;border-color:var(--shop-green)}
.scan-btn:focus-visible,.ia-btn:focus-visible,.hd-btn:focus-visible,.hd-icon-btn:focus-visible,.shop-done-btn:focus-visible,.shop-back-btn:focus-visible,.add-item-btn:focus-visible{outline:2px solid var(--shop-focus);outline-offset:2px}
.camera-panel{display:none;margin-top:.7rem;border:1px solid rgba(var(--brand-rgb),.28);border-radius:14px;overflow:hidden;background:#020817}
.camera-panel.active{display:block}
.camera-video{width:100%;max-height:280px;object-fit:cover;background:#000}
.camera-hint{padding:.5rem .7rem;color:var(--green);font-size:.74rem}
.scan-result{margin-top:.65rem;padding:.6rem .8rem;border-radius:11px;font-size:.8rem;display:none}
.scan-result.ok{background:rgba(var(--brand-rgb),.1);border:1px solid rgba(var(--brand-rgb),.25);color:var(--green)}
.scan-result.err{background:rgba(251,113,133,.1);border:1px solid rgba(251,113,133,.25);color:var(--danger)}
.howto-box{margin-top:1rem;border-top:1px solid var(--shop-border);padding-top:.9rem}
.howto-title{font-size:.8rem;font-weight:900;margin:0 0 .55rem}
.howto-list{list-style:none;margin:0;padding:0;display:grid;gap:.45rem}
.howto-list li{display:flex;gap:.5rem;font-size:.78rem;color:#cbd5e1}
.howto-list li b{color:var(--green);flex-shrink:0}
.howto-help{display:inline-block;margin-top:.8rem;font-size:.78rem;color:var(--green);text-decoration:none;cursor:pointer;font-weight:700}
.howto-help:hover{text-decoration:underline}

/* ---- customer panel ---- */
.cust-name{font-size:.95rem;font-weight:800;margin:0 0 .15rem}
.cust-phone{font-size:.82rem;color:var(--shop-muted);margin:0}
.cust-row{display:flex;justify-content:space-between;align-items:flex-start;gap:.6rem;margin-bottom:1rem}
.cust-actions{display:flex;gap:.5rem;flex-shrink:0}
.cust-icon-btn{display:inline-grid;place-items:center;width:38px;height:38px;border-radius:10px;border:1px solid var(--shop-border);color:var(--shop-text);text-decoration:none}
.cust-icon-btn:hover{border-color:rgba(var(--brand-rgb),.4)}
.cust-icon-btn[aria-disabled="true"]{opacity:.35;pointer-events:none}
.divider{border:0;border-top:1px solid var(--shop-border);margin:1rem 0}
.field-label{font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--shop-muted);margin:0 0 .3rem}
.field-value{font-size:.85rem;line-height:1.4;margin:0}
.field-note{font-size:.74rem;color:var(--shop-muted);margin:.25rem 0 0}
.map-link{display:inline-flex;align-items:center;gap:.4rem;margin-top:.6rem;font-size:.78rem;font-weight:800;color:var(--shop-text);text-decoration:none;border:1px solid var(--shop-border);border-radius:10px;padding:.45rem .7rem;background:rgba(5,14,25,.7)}
.map-link:hover{border-color:rgba(var(--brand-rgb),.4)}
.kv-list{display:grid;gap:.6rem}
.kv-row{display:flex;justify-content:space-between;gap:.6rem;font-size:.82rem}
.kv-row span:first-child{color:var(--shop-muted)}
.kv-row span:last-child{font-weight:700;text-align:right}

/* ---- footer ---- */
.shop-footer{position:fixed;bottom:0;left:0;right:0;padding:.85rem 1rem calc(.85rem + env(safe-area-inset-bottom));background:rgba(6,15,26,.92);backdrop-filter:blur(16px);border-top:1px solid var(--shop-border);z-index:50}
.shop-footer-inner{max-width:1280px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:.8rem;flex-wrap:wrap}
.shop-done-btn{padding:.85rem 1.4rem;border:none;border-radius:14px;font-size:.92rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,var(--brand-a),var(--brand-b));color:#04150e;box-shadow:0 14px 32px rgba(var(--brand-rgb),.28)}
.shop-done-btn:disabled{opacity:.35;cursor:not-allowed;box-shadow:none}
.shop-back-btn{display:inline-flex;align-items:center;gap:.4rem;padding:.78rem 1.1rem;border:1px solid rgba(251,113,133,.35);border-radius:14px;font-size:.84rem;font-weight:800;background:rgba(251,113,133,.08);color:var(--danger);cursor:pointer}
.shop-footer-help{font-size:.8rem;color:var(--shop-muted);text-align:center;flex:1}
.shop-footer-help a{color:var(--green);font-weight:700;text-decoration:none}
.shop-footer-help a:hover{text-decoration:underline}
.toast{position:fixed;left:50%;bottom:5.5rem;transform:translateX(-50%) translateY(8px);background:var(--shop-card);border:1px solid var(--shop-border);border-radius:12px;padding:.7rem 1rem;font-size:.82rem;color:var(--shop-text);box-shadow:0 18px 48px rgba(0,0,0,.4);z-index:80;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;backdrop-filter:blur(14px)}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
@media (prefers-reduced-motion: reduce){.budget-fill,.toast,.tl-dot{transition:none}}
</style>
@endpush
@section('content')
<div class="shop-wrap">
  <a href="{{ route('worker.orders.index') }}" class="shop-back">&larr; Назад к заказам</a>

  <div class="shop-headrow">
    <div>
      <span class="kicker"><span class="live-dot" aria-hidden="true"></span> Активный заказ</span>
      <div class="shop-heading">
        <h1>Shopping — Заказ #{{ $order->order_number }}</h1>
        <span class="status-badge {{ $order->status->value === 'completed' ? 'is-done' : ($order->status->value === 'cancelled' ? 'is-cancelled' : 'is-progress') }}">
          @if($order->status->value === 'cancelled') ✕ @else ✓ @endif {{ $statusLabel }}
        </span>
      </div>
      <p class="shop-subtitle">{{ $scenarioLabel }} &bull; {{ $locationLabel }}</p>
    </div>
    <div class="shop-head-actions">
      <a class="hd-btn" href="{{ route('worker.support.index') }}">💬 Чат с поддержкой</a>
      <a class="hd-icon-btn" href="{{ route('worker.notifications.index') }}" aria-label="Уведомления{{ $unreadNotifications ? ', '.$unreadNotifications.' непрочитанных' : '' }}">
        🔔
        @if($unreadNotifications)<span class="hd-badge">{{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}</span>@endif
      </a>
      <span class="hd-chip"><span class="hd-chip-dot"></span> Narvik operations</span>
      <button type="button" class="hd-icon-btn" onclick="location.reload()" aria-label="Обновить страницу">↻</button>
    </div>
  </div>

  <div class="timeline-card glass">
    <span class="watermark" aria-hidden="true"><span class="wm-mark"></span>BiKuBe</span>
    <div>
      <span class="kicker">Статус заказа</span>
      <div class="timeline-row">
        @foreach($timeline as $step)
          <div class="tl-step is-{{ $step['state'] }}">
            <div class="tl-line" aria-hidden="true"></div>
            <div class="tl-dot" aria-hidden="true">{{ $step['icon'] }}</div>
            <div class="tl-label">{{ $step['label'] }}</div>
            <div class="tl-time">{{ $step['time'] ? \Illuminate\Support\Carbon::parse($step['time'])->format('H:i') : '—' }}</div>
          </div>
        @endforeach
      </div>
    </div>
    <div class="budget-panel">
      <div class="stat-trio">
        <div class="stat-chip">
          <span class="stat-chip-top">💰 Потрачено</span>
          <span class="stat-chip-val" id="spent-display">{{ number_format($spentSoFar, 2) }}</span>
        </div>
        <div class="stat-chip">
          <span class="stat-chip-top">🎯 Лимит</span>
          <span class="stat-chip-val">{{ number_format($allowedSpend, 2) }}</span>
        </div>
        <div class="stat-chip is-remaining">
          <span class="stat-chip-top">✅ Остаток</span>
          <span class="stat-chip-val" id="remaining-display" aria-live="polite">{{ number_format($remainingBudget, 2) }}</span>
        </div>
      </div>
      <div class="budget-bar" role="progressbar" aria-label="Бюджет потрачен"
           aria-valuemin="0" aria-valuemax="{{ (int) round($allowedSpend * 100) }}"
           aria-valuenow="{{ (int) round($spentSoFar * 100) }}"
           aria-valuetext="{{ number_format($spentSoFar, 2) }} из {{ number_format($allowedSpend, 2) }} NOK">
        <div class="budget-fill {{ $spentSoFar > $allowedSpend ? 'over' : '' }}" id="budget-fill"
             style="width:{{ $allowedSpend > 0 ? min(100, round($spentSoFar / $allowedSpend * 100)) : 0 }}%"></div>
      </div>
      <p class="field-note">NOK &bull; Заказ принят: {{ $order->accepted_at?->format('d.m.Y, H:i') ?? '—' }}</p>
    </div>
  </div>

  <div class="shop-grid">
    <!-- Items -->
    <div class="panel glass">
      <span class="kicker">Товары</span>
      <p class="panel-title">Список товаров ({{ $items->count() }})</p>
      @if($items->isEmpty())
        <div class="no-items"><div style="font-size:2.2rem" aria-hidden="true">📋</div><p>В этом заказе пока нет товаров.</p></div>
      @else
        <ul class="items-list" id="items-list" aria-label="Товары к покупке">
          @foreach($items as $item)
            @php
              $meta = $item->metadata ?? [];
              $status = $meta['scan_status'] ?? 'pending';
              $ean = $meta['ean'] ?? null;
              $rawScannedPrice = $meta['scanned_price'] ?? null;
              // Defensive: Kassal's current_price is an object ({price, unit_price, date}).
              // Older records may still hold the raw object — unwrap it here so
              // number_format() never receives a non-numeric value.
              $scannedPrice = is_array($rawScannedPrice) ? ($rawScannedPrice['price'] ?? null) : $rawScannedPrice;
              $scannedPrice = is_numeric($scannedPrice) ? (float) $scannedPrice : null;
              $scannedName  = $meta['scanned_name'] ?? null;
              $storeName    = $meta['store_name'] ?? null;
              $substituteNote = $meta['substitute_note'] ?? null;
              $statusLabels = ['pending' => 'Ожидание', 'found' => 'Найден', 'missing' => 'Отсутствует', 'substituted' => 'Заменён'];
            @endphp
            <li class="item-card status-{{ $status }}" id="item-{{ $item->id }}"
                 data-item-id="{{ $item->id }}" data-expected-ean="{{ $ean }}" data-status="{{ $status }}">
              <div class="item-top">
                <div class="item-thumb icon-badge {{ $status==='missing'?'is-danger':($status==='substituted'?'is-amber':'') }}" style="width:52px;height:52px" aria-hidden="true">🛒</div>
                <div class="item-info">
                  <p class="item-name">{{ $item->title }}</p>
                  @if($storeName)<p class="item-meta">{{ $storeName }}</p>@endif
                  @if($ean)<span class="ean-badge">EAN: {{ $ean }}</span>@endif
                  @if($scannedName && $scannedName !== $item->title)<p class="scanned-name">✓ {{ $scannedName }}</p>@endif
                  @if($status === 'substituted' && $substituteNote)<p class="scanned-name">↔ {{ $substituteNote }}</p>@endif
                  <div class="item-status-pill" id="item-status-label-{{ $item->id }}"><span class="dot" aria-hidden="true"></span> {{ $statusLabels[$status] ?? 'Ожидание' }}</div>
                </div>
                <div class="item-price">
                  <div class="item-price-main">{{ number_format($scannedPrice ?? $item->unit_price, 2) }} NOK</div>
                  <div class="item-qty">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') ?: $item->quantity }} шт</div>
                  @if($scannedPrice)<div class="item-price-scanned">отсканировано</div>@endif
                </div>
              </div>
              <div class="item-actions" role="group" aria-label="Статус товара {{ $item->title }}">
                <button type="button" class="ia-btn btn-missing" aria-pressed="{{ $status==='missing'?'true':'false' }}" onclick="setStatus({{ $item->id }},'missing')"><span aria-hidden="true">✕</span> Отсутствует</button>
                <button type="button" class="ia-btn btn-sub" aria-pressed="{{ $status==='substituted'?'true':'false' }}" onclick="toggleSubNote({{ $item->id }})"><span aria-hidden="true">↔</span> Заменить</button>
              </div>
              <div class="sub-note-row" id="sub-note-row-{{ $item->id }}">
                <label for="sub-note-{{ $item->id }}" class="visually-hidden">Чем заменили товар</label>
                <input type="text" id="sub-note-{{ $item->id }}" class="sub-note-input" maxlength="200" placeholder="Чем заменили? (обязательно)" value="{{ $substituteNote }}">
                <button type="button" class="sub-note-save" onclick="saveSubstitute({{ $item->id }})">Сохранить</button>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
      <button type="button" class="add-item-btn" onclick="addItemInfo()">+ Добавить товар</button>
      <div class="hint-box">
        <span aria-hidden="true">💡</span>
        <div><b>Подсказка</b>Если товара нет в наличии — предложите замену или свяжитесь с клиентом через чат.</div>
      </div>
    </div>

    <!-- Scan panel -->
    <div class="panel glass">
      <span class="kicker">Сканер</span>
      <p class="panel-title">Сканируйте товары</p>
      <p class="panel-sub">Отсканируйте штрихкод товара, чтобы подтвердить покупку.</p>
      <button type="button" class="scan-btn" id="camera-btn" onclick="startCameraScanner()">📷 Открыть камеру</button>
      <button type="button" class="scan-btn secondary" id="stop-camera-btn" onclick="stopCameraScanner()" style="display:none;margin-top:.5rem">Остановить камеру</button>
      <div class="camera-panel" id="camera-panel">
        <video id="barcode-video" class="camera-video" playsinline muted aria-label="Видео с камеры для сканирования штрихкода"></video>
        <div class="camera-hint" id="camera-hint" aria-live="polite">Наведите камеру на штрихкод товара.</div>
      </div>
      <div class="scan-or">или</div>
      <button type="button" class="scan-btn secondary" id="manual-toggle-btn" onclick="toggleManualEntry()">⌨ Ввести штрихкод вручную</button>
      <div class="manual-row" id="manual-row" style="display:none">
        <label for="ean-input" class="visually-hidden">EAN штрихкода</label>
        <input type="text" id="ean-input" class="scan-input" placeholder="EAN со штрихкода" inputmode="numeric" maxlength="14" autocomplete="off">
        <button type="button" class="scan-btn secondary" id="scan-btn" style="width:auto" onclick="doScan('manual-fallback')">Проверить</button>
      </div>
      <div id="scan-result" class="scan-result" role="status" aria-live="polite"></div>
      <div class="howto-box">
        <p class="howto-title">Как сканировать</p>
        <ul class="howto-list">
          <li><b>✓</b> Наведите камеру на штрихкод товара</li>
          <li><b>✓</b> Дождитесь автоматического распознавания</li>
          <li><b>✓</b> Проверьте совпадение товара и подтвердите</li>
        </ul>
        <a href="javascript:void(0)" class="howto-help" onclick="toggleManualEntry(true)">Камера не работает? Открыть справку</a>
      </div>
    </div>

    <!-- Customer panel -->
    <div class="panel glass">
      <span class="kicker">Клиент</span>
      <div class="cust-row">
        <div>
          <p class="cust-name">{{ $recipientName ?: 'Клиент не указан' }}</p>
          <p class="cust-phone">{{ $recipientPhone ?: 'Телефон не указан' }}</p>
        </div>
        <div class="cust-actions">
          <a class="cust-icon-btn icon-badge is-customer" style="width:38px;height:38px" href="tel:{{ preg_replace('/[^+0-9]/', '', (string) $recipientPhone) }}" @if(!$recipientPhone) aria-disabled="true" tabindex="-1" @endif aria-label="Позвонить клиенту">📞</a>
          <a class="cust-icon-btn icon-badge is-customer" style="width:38px;height:38px" href="sms:{{ preg_replace('/[^+0-9]/', '', (string) $recipientPhone) }}" @if(!$recipientPhone) aria-disabled="true" tabindex="-1" @endif aria-label="Написать клиенту SMS">💬</a>
        </div>
      </div>
      <hr class="divider">
      <div class="route-mini">
        <div class="route-stop">
          <span class="route-pin is-store" aria-hidden="true"></span>
          <div class="route-info">
            <p class="route-label">Магазин</p>
            <p class="route-value">{{ $storeLabel }}</p>
          </div>
        </div>
        <div class="route-stop">
          <span class="route-pin is-customer" aria-hidden="true"></span>
          <div class="route-info">
            <p class="route-label">Адрес доставки</p>
            <p class="route-value">{{ $deliveryAddress ?: '—' }}</p>
            @if($deliveryNotes)<p class="field-note">{{ $deliveryNotes }}</p>@endif
          </div>
        </div>
      </div>
      @if($mapsUrl)<a class="map-link" href="{{ $mapsUrl }}" target="_blank" rel="noopener">🗺 Открыть на карте</a>@endif
      <hr class="divider">
      <p class="field-label" style="margin-bottom:.6rem">Информация о заказе</p>
      <div class="kv-list">
        <div class="kv-row"><span>Тип заказа</span><span>{{ $scenarioLabel }}</span></div>
        <div class="kv-row"><span>Магазин</span><span>{{ $storeLabel }}</span></div>
        <div class="kv-row"><span>Способ оплаты</span><span>{{ $paymentLabel }}</span></div>
        <div class="kv-row"><span>Номер заказа в магазине</span><span>—</span></div>
      </div>
    </div>
  </div>
</div>

<div class="shop-footer">
  <div class="shop-footer-inner">
    <button type="button" class="shop-back-btn" onclick="cancelOrder()"><span aria-hidden="true">🗑</span> Отменить заказ</button>
    <div class="shop-footer-help">Возникли проблемы? Свяжитесь с <a href="{{ route('worker.support.index') }}">поддержкой</a></div>
    <button type="button" class="shop-done-btn" id="done-btn" {{ $allFound?'':'disabled' }} aria-disabled="{{ $allFound?'false':'true' }}" onclick="finishShopping()">
      {{ $allFound ? '✓ Заказ выполнен — Загрузить чек →' : 'Отметьте все товары' }}
    </button>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
@endsection
@push('scripts')
<script>
const SCAN_URL=@json(route('worker.shopping.scan',$order));
const UPDATE_BASE=@json(route('worker.shopping.update-item',[$order,'__ID__']));
const SUPPORT_URL=@json(route('worker.support.index'));
const CSRF=document.querySelector('meta[name=csrf-token]')?.content;
const STATUS_LABELS={pending:'Ожидание',found:'Найден',missing:'Отсутствует',substituted:'Заменён'};
let cameraStream=null;
let detector=null;
let scanLoop=false;

function showToast(msg){
  const t=document.getElementById('toast');
  t.textContent=msg;t.classList.add('show');
  clearTimeout(t._hideTimer);
  t._hideTimer=setTimeout(()=>t.classList.remove('show'),3200);
}

function toggleManualEntry(forceOpen){
  const row=document.getElementById('manual-row');
  const open = forceOpen===true ? true : row.style.display==='none';
  row.style.display = open ? 'flex' : 'none';
  if(open) document.getElementById('ean-input')?.focus();
}

async function doScan(source='camera'){
  const inp=document.getElementById('ean-input'),res=document.getElementById('scan-result'),btn=document.getElementById('scan-btn');
  const ean=inp.value.trim(); if(!ean)return;
  btn.disabled=true;btn.textContent='...';res.style.display='none';
  try{
    const r=await fetch(SCAN_URL,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({ean, scan_source: source})});
    const d=await r.json();
    res.style.display='block';
    if(r.ok && d.found && d.ean_match){
      res.className='scan-result ok';res.innerHTML=`<b>✓ Товар подтверждён</b><br>${d.name} — ${d.price?d.price+' NOK':'цена неизвестна'}${d.store?' · '+d.store:''}`;
      if(d.item_id){updateCardUI(d.item_id,'found',d.price,d.name);stopCameraScanner();}
    }else{res.className='scan-result err';res.textContent=d.message||'Штрихкод не распознан или товар не найден';}
  }catch(e){res.style.display='block';res.className='scan-result err';res.textContent='Ошибка запроса. Попробуйте снова.';}
  btn.disabled=false;btn.textContent='Проверить';inp.value='';inp.focus();
}

async function setStatus(id,status){
  const url=UPDATE_BASE.replace('__ID__',id);
  try{
    const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({status})});
    const d=await r.json();
    if(r.ok)updateCardUI(id,status); else showToast(d.message||'Не удалось обновить статус');
  }catch(e){showToast('Ошибка сети. Попробуйте снова.');}
}

function toggleSubNote(id){
  const row=document.getElementById('sub-note-row-'+id);
  row.classList.toggle('active');
  if(row.classList.contains('active'))document.getElementById('sub-note-'+id)?.focus();
}

async function saveSubstitute(id){
  const note=document.getElementById('sub-note-'+id).value.trim();
  if(!note){showToast('Укажите, чем заменили товар.');return;}
  const url=UPDATE_BASE.replace('__ID__',id);
  try{
    const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({status:'substituted',substitute_note:note})});
    const d=await r.json();
    if(r.ok){updateCardUI(id,'substituted');document.getElementById('sub-note-row-'+id).classList.remove('active');showToast('Замена сохранена.');}
    else showToast(d.message||'Не удалось сохранить замену');
  }catch(e){showToast('Ошибка сети. Попробуйте снова.');}
}

function updateCardUI(id,status,price,name){
  const card=document.getElementById('item-'+id);if(!card)return;
  card.className='item-card status-'+status;card.dataset.status=status;
  const pill=document.getElementById('item-status-label-'+id);
  if(pill)pill.innerHTML='<span class="dot" aria-hidden="true"></span> '+(STATUS_LABELS[status]||'Ожидание');
  if(price){let el=card.querySelector('.item-price-scanned');if(!el){el=document.createElement('div');el.className='item-price-scanned';card.querySelector('.item-price').appendChild(el);}el.textContent='отсканировано';const main=card.querySelector('.item-price-main');if(main)main.textContent=parseFloat(price).toFixed(2)+' NOK';}
  if(name){let el=card.querySelector('.scanned-name');if(!el){el=document.createElement('p');el.className='scanned-name';card.querySelector('.item-info').insertBefore(el,card.querySelector('.item-status-pill'));}el.textContent='✓ '+name;}
  card.querySelectorAll('.ia-btn').forEach(b=>b.setAttribute('aria-pressed','false'));
  const targetClass={missing:'btn-missing',substituted:'btn-sub'}[status];
  if(targetClass)card.querySelector('.'+targetClass)?.setAttribute('aria-pressed','true');
  checkAllDone();
}

async function startCameraScanner(){
  const res=document.getElementById('scan-result');
  if(!('BarcodeDetector' in window)){res.style.display='block';res.className='scan-result err';res.textContent='Камера для штрихкодов не поддерживается в этом браузере. Используйте ручной ввод.';toggleManualEntry(true);return;}
  try{
    detector = detector || new BarcodeDetector({formats:['ean_13','ean_8','upc_a','upc_e']});
    cameraStream = await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'}}});
    const video=document.getElementById('barcode-video');
    video.srcObject=cameraStream; await video.play();
    document.getElementById('camera-panel').classList.add('active');
    document.getElementById('camera-btn').disabled=true;
    document.getElementById('stop-camera-btn').style.display='inline-flex';
    document.getElementById('stop-camera-btn').focus();
    scanLoop=true; scanFrame();
  }catch(e){res.style.display='block';res.className='scan-result err';res.textContent='Камера недоступна: '+e.message;}
}
async function scanFrame(){
  if(!scanLoop||!detector)return;
  const video=document.getElementById('barcode-video');
  try{
    const codes=await detector.detect(video);
    if(codes.length){
      const ean=codes[0].rawValue;
      const r=await fetch(SCAN_URL,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({ean, scan_source:'camera'})});
      const d=await r.json();
      const res=document.getElementById('scan-result');
      res.style.display='block';
      if(r.ok && d.found && d.ean_match){
        res.className='scan-result ok';res.innerHTML=`<b>✓ Товар подтверждён</b><br>${d.name} — ${d.price?d.price+' NOK':'цена неизвестна'}`;
        if(d.item_id)updateCardUI(d.item_id,'found',d.price,d.name);
        stopCameraScanner();return;
      }else{res.className='scan-result err';res.textContent=d.message||'Штрихкод не распознан.';}
    }
  }catch(e){}
  requestAnimationFrame(scanFrame);
}
function stopCameraScanner(){
  scanLoop=false;
  if(cameraStream){cameraStream.getTracks().forEach(t=>t.stop());cameraStream=null;}
  document.getElementById('camera-panel')?.classList.remove('active');
  const b=document.getElementById('camera-btn'); if(b){b.disabled=false;b.focus();}
  const s=document.getElementById('stop-camera-btn'); if(s)s.style.display='none';
}

function checkAllDone(){
  const cards=[...document.querySelectorAll('.item-card[data-status]')];
  const done=cards.every(c=>['found','missing','substituted'].includes(c.dataset.status));
  const btn=document.getElementById('done-btn');
  if(btn){btn.disabled=!done;btn.setAttribute('aria-disabled',done?'false':'true');btn.textContent=done?'✓ Заказ выполнен — Загрузить чек →':'Отметьте все товары';}
}

function addItemInfo(){
  showToast('Добавление товаров пока недоступно воркеру. Свяжитесь с поддержкой, чтобы изменить список заказа.');
}

function cancelOrder(){
  if(confirm('Отменить заказ можно только через поддержку. Перейти в чат с поддержкой?')){
    window.location.href = SUPPORT_URL;
  }
}

function finishShopping(){
  const form=document.createElement('form');
  form.method='POST';
  form.action=@json(route('worker.shopping.complete',$order));
  const token=document.createElement('input');
  token.type='hidden'; token.name='_token'; token.value=@json(csrf_token());
  form.appendChild(token);
  document.body.appendChild(form);
  form.submit();
}
document.getElementById('ean-input')?.addEventListener('keydown',e=>{if(e.key==='Enter')doScan();});
</script>
@endpush
