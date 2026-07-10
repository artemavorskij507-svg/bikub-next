<x-filament-panels::page>
@php
    $res = \App\Filament\Resources\WorkerApplications\WorkerApplicationResource::class;
    $hex = fn (string $c) => match ($c) { 'info' => '#38bdf8', 'warning' => '#fbbf24', 'success' => '#34d399', 'danger' => '#f87171', default => '#94a3b8' };
    $docState = fn (string $s) => match ($s) {
        'approved' => ['#34d399', __('bikube.worker_board.doc_ok')],
        'submitted' => ['#fbbf24', __('bikube.worker_board.doc_submitted')],
        'rejected', 'expired' => ['#f87171', __('bikube.worker_board.doc_missing')],
        default => ['#94a3b8', __('bikube.worker_board.doc_pending')],
    };
    $initials = fn ($n) => \Illuminate\Support\Str::upper(collect(explode(' ', trim((string) $n)))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('')) ?: '?';
    $avatarHue = fn ($a) => abs(crc32((string) $a->email)) % 360;
@endphp

<style>
.fi-page-header,.fi-header,.fi-breadcrumbs{display:none!important}
.wb{--panel:rgba(255,255,255,.66);--line:rgba(2,6,23,.09);--t:#0f172a;--t2:#334155;--m:#64748b;display:flex;flex-direction:column;gap:1rem;position:relative;z-index:1}
.dark .wb{--panel:rgba(17,28,48,.82);--line:rgba(255,255,255,.08);--t:#f1f5f9;--t2:#cbd5e1;--m:#94a3b8}
.wb-glass{position:relative;overflow:hidden;border:1px solid var(--line);border-top-color:rgba(255,255,255,.22);border-radius:14px;background:var(--panel);box-shadow:0 10px 30px rgba(2,6,23,.18),inset 0 1px 0 rgba(255,255,255,.07)}
.wb-head{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
.wb-head>div{margin-right:auto}
.wb-title{font-size:1.35rem;font-weight:800;color:var(--t);letter-spacing:-.01em;line-height:1.25}
.wb-sub{font-size:.78rem;color:var(--m)}
.wb-stats{display:grid;grid-template-columns:repeat(5,1fr);gap:.8rem}
@media(max-width:1100px){.wb-stats{grid-template-columns:repeat(2,1fr)}}
.wb-tile{--h:#0b7cff;--h2:#003b95;display:flex;gap:.9rem;align-items:center;padding:1rem 1.15rem;min-height:104px;cursor:pointer;border-radius:18px;border:1px solid color-mix(in srgb,var(--h) 52%,transparent);background:radial-gradient(circle at 18% 18%,color-mix(in srgb,var(--h) 34%,transparent),transparent 36%),linear-gradient(135deg,color-mix(in srgb,var(--h) 28%,#071327),var(--h2));box-shadow:0 20px 60px rgba(0,0,0,.32),0 0 36px color-mix(in srgb,var(--h) 38%,transparent),inset 0 1px 0 rgba(255,255,255,.16);transform-style:preserve-3d;transition:transform 220ms ease,box-shadow 220ms ease,border-color 220ms ease;opacity:0;animation:wbEnter 520ms cubic-bezier(.2,.8,.2,1) forwards}
.wb-tile:nth-child(1){animation-delay:80ms}.wb-tile:nth-child(2){animation-delay:140ms}.wb-tile:nth-child(3){animation-delay:200ms}.wb-tile:nth-child(4){animation-delay:260ms}.wb-tile:nth-child(5){animation-delay:320ms}
@keyframes wbEnter{from{opacity:0;transform:translateY(18px) scale(.97);filter:blur(8px)}to{opacity:1;transform:translateY(0) scale(1);filter:blur(0)}}
.wb-tile::after{content:'';position:absolute;right:-110px;bottom:-130px;width:330px;height:250px;background:radial-gradient(circle,color-mix(in srgb,var(--h) 55%,transparent) 1px,transparent 2px);background-size:14px 14px;opacity:.25;animation:wbKpiDots 8s linear infinite;pointer-events:none;will-change:transform}
@keyframes wbKpiDots{from{transform:rotate(-12deg) translate3d(0,0,0)}to{transform:rotate(-12deg) translate3d(56px,-56px,0)}}
.wb-tile:hover{transform:translateY(-4px) rotateX(2deg) rotateY(-2deg);box-shadow:0 26px 80px rgba(0,0,0,.42),0 0 54px color-mix(in srgb,var(--h) 42%,transparent),inset 0 1px 0 rgba(255,255,255,.22)}
.wb-tile.on{border-color:var(--h);box-shadow:0 0 0 1px var(--h),0 20px 60px rgba(0,0,0,.36),0 0 44px color-mix(in srgb,var(--h) 48%,transparent)}
.wb-tile-ic{width:52px;height:52px;flex-shrink:0;border-radius:16px;display:grid;place-items:center;color:var(--h);background:linear-gradient(145deg,rgba(255,255,255,.18),rgba(255,255,255,.04)),color-mix(in srgb,var(--h) 22%,transparent);border:1px solid rgba(255,255,255,.18);box-shadow:0 12px 28px rgba(0,0,0,.32),0 0 24px color-mix(in srgb,var(--h) 36%,transparent),inset 0 1px 0 rgba(255,255,255,.28)}
.wb-tile-ic svg{width:25px;height:25px;filter:drop-shadow(0 0 10px color-mix(in srgb,var(--h) 45%,transparent))}
.wb-tile-n{font-size:1.55rem;font-weight:700;color:#f8fafc;line-height:1.1;text-shadow:0 2px 12px rgba(0,0,0,.35)}
.wb-tile-l{font-size:.72rem;color:rgba(226,232,240,.85)}
.wb-tile-d{display:inline-block;white-space:nowrap;margin-top:2px;font-size:.66rem;color:#bbf7d0;background:rgba(34,197,94,.16);border:1px solid rgba(34,197,94,.3);border-radius:999px;padding:.08rem .45rem;font-weight:700}
.wb-bgfx{position:fixed;inset:0;z-index:-1;pointer-events:none;overflow:hidden;display:none;background:radial-gradient(circle at 20% 10%,rgba(44,120,255,.16),transparent 34%),radial-gradient(circle at 80% 20%,rgba(0,255,194,.12),transparent 30%),radial-gradient(circle at 50% 90%,rgba(139,92,246,.12),transparent 35%),linear-gradient(180deg,#041022 0%,#06111e 45%,#030815 100%)}
.dark .wb-bgfx{display:block}
.wb-bg-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);background-size:48px 48px;-webkit-mask-image:radial-gradient(circle at center,black,transparent 75%);mask-image:radial-gradient(circle at center,black,transparent 75%)}
.wb-bgfx::after{content:'';position:absolute;inset:0;opacity:.04;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.6'/%3E%3C/svg%3E")}
.wb-blob{position:absolute;width:520px;height:520px;border-radius:999px;opacity:.5;background:radial-gradient(circle,var(--b) 0%,transparent 62%);animation:wbBlob 18s ease-in-out infinite alternate;will-change:transform}
@keyframes wbBlob{from{transform:translate3d(0,0,0) scale(1)}to{transform:translate3d(60px,-40px,0) scale(1.15)}}
#wbParticles{position:absolute;inset:0;width:100%;height:100%}
.wb-bar{display:flex;flex-wrap:wrap;gap:.7rem;align-items:center;padding:.7rem .9rem}
.wb-search{flex:1;min-width:230px;display:flex;align-items:center;gap:.5rem;border:1px solid var(--line);border-radius:.7rem;padding:.45rem .7rem;background:rgba(2,6,23,.12)}
.wb-search svg{width:1rem;height:1rem;color:var(--m);flex-shrink:0}
.wb-search input{all:unset;flex:1;font-size:.8rem;color:var(--t)}
.wb-search:focus-within{border-color:rgba(132,255,42,.45);box-shadow:0 0 0 3px rgba(132,255,42,.12)}
.wb-bar::after{content:'';position:absolute;inset:0;border-radius:14px;padding:1px;background:linear-gradient(110deg,transparent 25%,rgba(132,255,42,.55) 45%,rgba(0,229,255,.55) 55%,transparent 75%);background-size:250% 100%;-webkit-mask:linear-gradient(#fff 0 0) content-box,linear-gradient(#fff 0 0);-webkit-mask-composite:xor;mask:linear-gradient(#fff 0 0) content-box,linear-gradient(#fff 0 0);mask-composite:exclude;animation:wbBorderFlow 7s linear infinite;pointer-events:none}
@keyframes wbBorderFlow{from{background-position:200% 0}to{background-position:-200% 0}}
.wb-tabs{display:flex;flex-wrap:wrap;gap:.35rem}
.wb-tab{display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:999px;padding:.32rem .8rem;font-size:.74rem;color:var(--t2);cursor:pointer;background:transparent;transition:all .15s}
.wb-tab b{font-size:.68rem;padding:.05rem .45rem;border-radius:999px;background:rgba(148,163,184,.18);color:var(--t2)}
.wb-tab.on{color:#0f172a;background:#34d399;border-color:#34d399;font-weight:600}
.wb-tab.on b{background:rgba(15,23,42,.18);color:#0f172a}
.wb-body{display:grid;grid-template-columns:minmax(300px,370px) 1fr;gap:1rem;align-items:start}
@media(max-width:1100px){.wb-body{grid-template-columns:1fr}}
.wb-list{display:flex;flex-direction:column;gap:.6rem;position:sticky;top:5rem;max-height:calc(100vh - 6.5rem);overflow-y:auto;padding-right:.25rem;scrollbar-width:thin;scrollbar-color:rgba(148,163,184,.3) transparent}
.wb-list::-webkit-scrollbar{width:8px}
.wb-list::-webkit-scrollbar-track{background:transparent}
.wb-list::-webkit-scrollbar-thumb{background:rgba(148,163,184,.28);border-radius:999px;border:2px solid transparent;background-clip:content-box}
.wb-list::-webkit-scrollbar-button{display:none;height:0}
.wb-item{--h:#38bdf8;flex-shrink:0;display:flex;flex-direction:column;gap:.5rem;padding:.8rem .9rem;cursor:pointer;transition:transform .15s,border-color .15s}
.wb-item:hover{transform:translateY(-1px);border-color:rgba(132,255,42,.32);box-shadow:0 18px 46px rgba(0,0,0,.26),0 0 26px rgba(132,255,42,.08)}
.wb-item.on{border-color:rgba(132,255,42,.72);box-shadow:0 0 0 1px rgba(132,255,42,.18),0 0 34px rgba(132,255,42,.16),inset 0 1px 0 rgba(255,255,255,.08)}
.wb-item-h{display:flex;gap:.6rem;align-items:center}
.wb-ava{width:2.3rem;height:2.3rem;flex-shrink:0;border-radius:.75rem;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff}
.wb-item-n{font-weight:600;font-size:.85rem;color:var(--t);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wb-item-m{font-size:.68rem;color:var(--m);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wb-chip{display:inline-block;padding:.14rem .55rem;border-radius:999px;font-size:.63rem;font-weight:600;white-space:nowrap}
.wb-dots{display:flex;gap:.6rem;align-items:center}
.wb-tl{position:relative;display:flex;justify-content:space-between;align-items:center;flex:1;height:16px}
.wb-tl::before{content:'';position:absolute;left:5px;right:5px;top:7px;height:2px;background:rgba(148,163,184,.24)}
.wb-tl::after{content:'';position:absolute;left:5px;top:7px;width:var(--pw,0%);height:2px;background:linear-gradient(90deg,#33e26f,var(--h));box-shadow:0 0 14px rgba(51,226,111,.4)}
.wb-dot{width:11px;height:11px;border-radius:999px;background:#0b1425;border:1px solid rgba(148,163,184,.45);z-index:1;position:relative}
.wb-dot.done{background:#33e26f;border-color:#33e26f;box-shadow:0 0 0 3px rgba(51,226,111,.16),0 0 12px rgba(51,226,111,.45)}
.wb-dot.current{background:var(--h);border-color:var(--h);box-shadow:0 0 10px color-mix(in srgb,var(--h) 55%,transparent)}
.wb-dot.current::after{content:'';position:absolute;inset:-2px;border-radius:999px;border:2px solid var(--h);animation:wbRing 1.8s ease-out infinite;will-change:transform,opacity}
.wb-dot.danger{background:#f87171;border-color:#f87171}
.wb-dot.locked{background:transparent;border-style:dashed}
@keyframes wbRing{from{transform:scale(.7);opacity:.9}to{transform:scale(1.9);opacity:0}}
.wb-item-f{display:flex;justify-content:space-between;align-items:center;font-size:.66rem;color:var(--m)}
.wb-prog{height:.32rem;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;flex:1}
.wb-prog i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#34d399,#38bdf8);box-shadow:0 0 14px rgba(56,189,248,.5)}
.wb-detail{display:flex;flex-direction:column;gap:1rem;padding:1.1rem}
.wb-dhead{display:flex;flex-wrap:wrap;gap:.9rem;align-items:center}
.wb-dhead .wb-ava{width:3rem;height:3rem;font-size:1rem}
.wb-dname{font-size:1.15rem;font-weight:700;color:var(--t)}
.wb-dmeta{display:flex;flex-wrap:wrap;gap:.35rem .45rem;font-size:.72rem;color:var(--t2)}
.wb-dmeta svg{width:.8rem;height:.8rem;flex-shrink:0}
.wb-ic{display:inline-flex;align-items:center;gap:6px;min-height:24px;padding:2px 9px;border-radius:999px;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09);color:#dbeafe;overflow-wrap:anywhere}
.wb-ic.loc{color:#93c5fd;background:rgba(59,130,246,.12);border-color:rgba(59,130,246,.28)}
.wb-ic.veh{color:#c084fc;background:rgba(168,85,247,.12);border-color:rgba(168,85,247,.28)}
.wb-ic.ph{color:#22d3ee;background:rgba(34,211,238,.12);border-color:rgba(34,211,238,.28)}
.wb-steps{display:flex;gap:0;overflow-x:auto;padding:1.15rem .6rem .95rem;border-radius:20px;background:linear-gradient(180deg,rgba(15,35,65,.78),rgba(6,17,34,.88));border:1px solid rgba(148,163,184,.18);box-shadow:inset 0 1px 0 rgba(255,255,255,.08),0 20px 50px rgba(0,0,0,.28);position:relative}
.wb-steps::before{content:'';position:absolute;left:18px;right:18px;top:0;height:1px;background:linear-gradient(90deg,transparent,rgba(0,229,255,.5),transparent)}
.wb-step{flex:1;min-width:5.4rem;display:flex;flex-direction:column;align-items:center;gap:.35rem;position:relative}
.wb-step::before{content:'';position:absolute;top:.8rem;left:-50%;width:100%;height:2px;background:rgba(148,163,184,.25)}
.wb-step:first-child::before{display:none}
.wb-step.done::before{background:#34d399;box-shadow:0 0 12px rgba(52,211,153,.35)}
.wb-step.current{--h:#38bdf8}
.wb-step.current::before{background:linear-gradient(90deg,#7cff2e,#00e5ff,#1677ff);background-size:200% 100%;box-shadow:0 0 22px rgba(0,229,255,.42);animation:wbFlow 2.8s linear infinite}
@keyframes wbFlow{from{background-position:0% 50%}to{background-position:200% 50%}}
.wb-step-b{width:1.65rem;height:1.65rem;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(148,163,184,.18);color:var(--m);z-index:1;font-size:.7rem}
.wb-step-b svg{width:.9rem;height:.9rem}
.wb-step.done .wb-step-b{background:#34d399;color:#052e22}
.wb-step.current .wb-step-b{background:#38bdf8;color:#082f49;box-shadow:0 0 14px rgba(56,189,248,.6);position:relative}
.wb-step.current .wb-step-b::after{content:'';position:absolute;inset:-3px;border-radius:999px;border:2px solid #38bdf8;animation:wbRing 1.8s ease-out infinite;will-change:transform,opacity}
.wb-step.danger .wb-step-b{background:#f87171;color:#450a0a}
.wb-step.locked .wb-step-b{background:transparent;border:1px dashed rgba(148,163,184,.5)}
.wb-step-l{font-size:.62rem;text-align:center;color:var(--m);max-width:7rem}
.wb-step.current .wb-step-l{color:var(--t);font-weight:600}
.wb-dtabs{display:flex;gap:.3rem;border-bottom:1px solid var(--line);padding-bottom:.5rem}
.wb-dtab{border:none;background:transparent;padding:.35rem .8rem;border-radius:.6rem;font-size:.76rem;color:var(--m);cursor:pointer}
.wb-dtab.on{background:rgba(56,189,248,.14);color:#38bdf8;font-weight:600}
.wb-cols{display:grid;grid-template-columns:1fr 15rem;gap:1rem;align-items:start}
@media(max-width:900px){.wb-cols{grid-template-columns:1fr}}
.wb-sec{border:1px solid var(--line);border-radius:.8rem;padding:.85rem .95rem;display:flex;flex-direction:column;gap:.55rem;background:rgba(2,6,23,.1)}
.wb-sec-t{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--m)}
.wb-doc{display:grid;grid-template-columns:28px 1fr auto;align-items:center;gap:10px;min-height:36px;padding:5px 8px;border-radius:10px;font-size:.77rem;color:var(--t2);transition:background 160ms ease,transform 160ms ease}
.wb-doc:hover{background:rgba(255,255,255,.055);transform:translateX(2px)}
.wb-doc>span:first-child{width:26px;height:26px;border-radius:8px;display:grid;place-items:center;background:color-mix(in srgb,currentColor 13%,transparent);border:1px solid color-mix(in srgb,currentColor 28%,transparent)}
.wb-doc-s{margin-left:auto;font-size:.64rem;font-weight:700;white-space:nowrap;padding:4px 8px;border-radius:999px;background:color-mix(in srgb,currentColor 13%,transparent)}
.wb-kv{display:flex;gap:.6rem;font-size:.76rem}
.wb-kv b{color:var(--m);font-weight:500;min-width:7.5rem;flex-shrink:0}
.wb-kv span{color:var(--t2);overflow-wrap:anywhere}
.wb-note{border-left:3px solid var(--h,#fbbf24);border-radius:.5rem;background:color-mix(in srgb,var(--h,#fbbf24) 9%,transparent);padding:.6rem .75rem;font-size:.75rem;color:var(--t2)}
.wb-acts{display:flex;flex-direction:column;gap:.45rem}
.wb-btn{--h:#38bdf8;display:flex;align-items:center;gap:.5rem;width:100%;border:1px solid color-mix(in srgb,var(--h) 45%,transparent);background:color-mix(in srgb,var(--h) 10%,transparent);color:var(--h);border-radius:.65rem;padding:.5rem .7rem;font-size:.74rem;font-weight:600;cursor:pointer;transition:all .15s;text-align:left}
.wb-btn:hover{background:color-mix(in srgb,var(--h) 20%,transparent);box-shadow:0 0 18px color-mix(in srgb,var(--h) 30%,transparent)}
.wb-bar::before,.wb-detail::before{content:'';position:absolute;left:18px;right:18px;top:0;height:1px;background:linear-gradient(90deg,transparent,rgba(0,229,255,.45),transparent);pointer-events:none}

.wb-btn.solid{background:var(--h);color:#052e22;border-color:var(--h)}
.wb-btn svg{width:.95rem;height:.95rem;flex-shrink:0}
.wb-empty{padding:2.5rem 1rem;text-align:center;color:var(--m);font-size:.85rem}
.wb-ev{display:flex;gap:.6rem;font-size:.74rem;color:var(--t2);padding:.4rem 0;border-bottom:1px dashed var(--line)}
.wb-ev:last-child{border-bottom:none}
.wb-ev time{color:var(--m);white-space:nowrap;font-size:.68rem}
.wb-modal{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;background:rgba(2,6,23,.6);backdrop-filter:blur(4px)}
.wb-modal-c{width:min(30rem,92vw);padding:1.2rem;display:flex;flex-direction:column;gap:.8rem}
.wb-modal-t{font-size:.95rem;font-weight:700;color:var(--t)}
.wb-modal textarea,.wb-modal select{width:100%;border:1px solid var(--line);border-radius:.6rem;background:rgba(2,6,23,.25);color:var(--t);font-size:.8rem;padding:.55rem .7rem}
.wb select,.wb-modal select{color-scheme:dark}
.wb-modal select option{background:#0b192b;color:#e2e8f0}
.wb-modal textarea{min-height:6rem;resize:vertical}
.wb-modal-f{display:flex;gap:.5rem;justify-content:flex-end}
.wb-modal-f .wb-btn{width:auto}
.wb-spark{width:46px;height:18px;margin-left:auto;align-self:center;flex-shrink:0;opacity:.85}
.wb-spark polyline{fill:none;stroke:rgba(255,255,255,.8);stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:130;stroke-dashoffset:130;animation:wbDraw 1.1s ease .45s forwards;filter:drop-shadow(0 0 4px rgba(255,255,255,.4))}
@keyframes wbDraw{to{stroke-dashoffset:0}}
.wb-live{display:inline-flex;align-items:center;gap:.35rem;font-size:.66rem;font-weight:800;letter-spacing:.06em;color:#34d399}
.wb-live i{width:7px;height:7px;border-radius:999px;background:#34d399;box-shadow:0 0 8px #34d399;animation:wbLive 2s ease-in-out infinite}
@keyframes wbLive{50%{opacity:.35}}
.wb-chip-live{position:relative;overflow:hidden}
.wb-chip-live::after{content:'';position:absolute;inset:0;transform:translateX(-120%);background:linear-gradient(90deg,transparent,rgba(255,255,255,.24),transparent);animation:wbShimmer 2.8s ease-in-out infinite;will-change:transform}
@keyframes wbShimmer{100%{transform:translateX(120%)}}
.wb-fadein{animation:wbFadeIn .35s ease}
@keyframes wbFadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
.wb-ava-ring{display:inline-flex;padding:4px;border-radius:999px;background:conic-gradient(var(--h) calc(var(--pc,0)*1%),rgba(148,163,184,.18) 0);flex-shrink:0}
.wb-ava-ring .wb-ava{border-radius:999px}
[data-copy]{cursor:copy}
[data-copy].on-copied::before{content:attr(data-copied);position:absolute;top:-1.7rem;left:50%;transform:translateX(-50%);background:#052e22;color:#6ee7b7;border:1px solid rgba(52,211,153,.4);border-radius:.5rem;padding:.15rem .5rem;font-size:.62rem;white-space:nowrap;z-index:5}
.wb-ic{position:relative}
.wb-empty-ic{width:2.2rem;height:2.2rem;opacity:.4;margin:0 auto .55rem;display:block}
.wb-lite .wb-live i,.wb-lite .wb-step.current::before,.wb-lite .wb-chip-live::after,.wb-lite .wb-bar::after{animation:none}
.wb-lite .wb-dot.current::after{display:none}
.wb-lite .wb-blob,.wb-lite .wb-tile::after{animation:none}
.wb-lite .wb-step.current .wb-step-b::after{display:none}
.wb-lite #wbParticles{display:none}
@media (prefers-reduced-motion:reduce){.wb-tile,.wb-item,.wb-btn,.wb-doc{transition:none}.wb-tile:hover,.wb-item:hover,.wb-doc:hover{transform:none}.wb-tile{animation:none;opacity:1}.wb-tile::after,.wb-blob,.wb-live i,.wb-step.current::before,.wb-chip-live::after,.wb-bar::after{animation:none}.wb-step.current .wb-step-b::after,.wb-dot.current::after{display:none}.wb-spark polyline{animation:none;stroke-dashoffset:0}.wb-fadein{animation:none}}
</style>

<div class="wb" wire:poll.60s>

    <div class="wb-bgfx" wire:ignore aria-hidden="true">
        <div class="wb-bg-grid"></div>
        <div class="wb-blob" style="--b:rgba(0,119,255,.35);top:-6%;left:-4%"></div>
        <div class="wb-blob" style="--b:rgba(138,255,37,.26);top:28%;right:-7%;animation-delay:-6s"></div>
        <div class="wb-blob" style="--b:rgba(0,245,255,.22);bottom:-10%;left:28%;animation-delay:-12s"></div>
        <canvas id="wbParticles"></canvas>
    </div>

    <div class="wb-head">
        <div>
            <div class="wb-title">{{ __('bikube.worker_board.title') }}</div>
            <div class="wb-sub">{{ __('bikube.worker_board.subtitle') }}</div>
        </div>
        <span class="wb-live" title="{{ __('bikube.worker_board.auto_refresh') }}"><i></i>LIVE</span>
        <button type="button" class="wb-btn" style="--h:#84ff2a;width:auto" wire:click="exportCsv">@svg('heroicon-m-arrow-down-tray'){{ __('bikube.worker_board.export_csv') }}</button>
    </div>

    {{-- KPI tiles --}}
    <div class="wb-stats">
        @foreach ($stats as $s)
            <div class="wb-glass wb-tile {{ $tab === $s['key'] ? 'on' : '' }}" style="--h:{{ $s['hue'] }};--h2:{{ $s['hue2'] }}" wire:click="setTab('{{ $s['key'] }}')">
                <span class="wb-tile-ic">@svg($s['icon'])</span>
                <span>
                    <span class="wb-tile-n">{{ $s['count'] }}</span>
                    <div class="wb-tile-l">{{ __('bikube.worker_board.tile_' . $s['key']) }}</div>
                    @if ($s['delta'] > 0)<div class="wb-tile-d">+{{ $s['delta'] }} {{ __('bikube.worker_board.delta_7d') }}</div>@endif
                </span>
                @php $mx = max(max($s['spark']), 1); $pts = collect($s['spark'])->values()->map(fn ($v, $i) => ($i * 10) . ',' . round(16 - $v / $mx * 14, 1))->implode(' '); @endphp
                <svg class="wb-spark" viewBox="0 0 60 18" preserveAspectRatio="none" aria-hidden="true"><polyline points="{{ $pts }}"/></svg>
            </div>
        @endforeach
    </div>

    {{-- search + tabs --}}
    <div class="wb-glass wb-bar">
        <label class="wb-search">
            @svg('heroicon-m-magnifying-glass')
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="{{ __('bikube.worker_board.search_placeholder') }}">
        </label>
        <div class="wb-tabs">
            @foreach (['all', 'new', 'review', 'missing', 'ready', 'closed'] as $t)
                <button type="button" class="wb-tab {{ $tab === $t ? 'on' : '' }}" wire:click="setTab('{{ $t }}')">
                    {{ __('bikube.worker_board.tab_' . $t) }} <b>{{ $tabs[$t] }}</b>
                </button>
            @endforeach
        </div>
    </div>

    <div class="wb-body">

        {{-- applicant list --}}
        <div class="wb-list">
            @forelse ($apps as $a)
                @php $sc = $hex($res::statusColor($a->status)); $p = $this->docProgress($a); @endphp
                <div class="wb-glass wb-item {{ $selectedId === $a->id ? 'on' : '' }}" style="--h:{{ $sc }}" wire:click="selectRecord({{ $a->id }})">
                    <div class="wb-item-h">
                        <span class="wb-ava" style="background:hsl({{ $avatarHue($a) }} 55% 42%)">{{ $initials($a->name) }}</span>
                        <span style="min-width:0;flex:1;overflow:hidden">
                            <div class="wb-item-n">{{ $a->name }}</div>
                            <div class="wb-item-m">{{ $a->email }}</div>
                        </span>
                        <span class="wb-chip" style="margin-left:auto;color:{{ $sc }};background:{{ $sc }}1f;border:1px solid {{ $sc }}40">{{ $res::statusLabel($a->status) }}</span>
                    </div>
                    @php $sts = $this->steps($a); $doneN = collect($sts)->where('state', 'done')->count(); $curN = collect($sts)->firstWhere('state', 'current') ? 1 : 0; $pw = (int) round(($doneN + $curN * .5) / count($sts) * 100); @endphp
                    <div class="wb-dots">
                        <span class="wb-tl" style="--pw:{{ $pw }}%">
                            @foreach ($sts as $st)<span class="wb-dot {{ $st['state'] }}" title="{{ $st['label'] }}"></span>@endforeach
                        </span>
                        <span style="font-size:.66rem;color:var(--m);white-space:nowrap">{{ __('bikube.worker_board.docs_short') }} {{ $p['ok'] }}/{{ $p['total'] }}</span>
                    </div>
                    <div class="wb-item-f">
                        <span>{{ $a->desired_service_area ?: '—' }}</span>
                        <span>{{ $a->submitted_at?->diffForHumans() }}</span>
                    </div>
                </div>
            @empty
                <div class="wb-glass wb-empty">@svg('heroicon-o-inbox', 'wb-empty-ic'){{ __('bikube.worker_board.no_results') }}</div>
            @endforelse
        </div>

        {{-- detail --}}
        @if ($sel)
            @php
                $sc = $hex($res::statusColor($sel->status));
                $p = $this->docProgress($sel);
                $ready = ($sel->metadata['owner_activation_status'] ?? 'blocked') === 'ready_for_owner_approval';
                $open = in_array($sel->status, ['application_submitted', 'submitted', 'under_admin_review'], true);
            @endphp
            <div class="wb-glass wb-detail wb-fadein" wire:key="det-{{ $sel->id }}-{{ $detailTab }}">
                <div class="wb-dhead">
                    <span class="wb-ava-ring" style="--pc:{{ $p['pct'] }};--h:{{ $sc }}" title="{{ __('bikube.worker_board.docs_completed') }} {{ $p['ok'] }}/{{ $p['total'] }}"><span class="wb-ava" style="background:hsl({{ $avatarHue($sel) }} 55% 42%)">{{ $initials($sel->name) }}</span></span>
                    <span style="min-width:0">
                        <div class="wb-dname">{{ $sel->name }}</div>
                        <div class="wb-dmeta">
                            <span class="wb-ic" data-copy="{{ $sel->email }}" data-copied="{{ __('bikube.worker_board.copied') }}">@svg('heroicon-m-envelope'){{ $sel->email }}</span>
                            @if ($sel->phone)<span class="wb-ic ph" data-copy="{{ $sel->phone }}" data-copied="{{ __('bikube.worker_board.copied') }}">@svg('heroicon-m-phone'){{ $sel->phone }}</span>@endif
                            @if ($sel->desired_service_area)<span class="wb-ic loc">@svg('heroicon-m-map-pin'){{ $sel->desired_service_area }}</span>@endif
                            @if ($sel->vehicle_type)<span class="wb-ic veh">@svg('heroicon-m-truck'){{ $res::vehicleLabel((string) $sel->vehicle_type) }}</span>@endif
                        </div>
                    </span>
                    <span class="wb-chip wb-chip-live" style="margin-left:auto;color:{{ $sc }};background:{{ $sc }}1f;border:1px solid {{ $sc }}40">{{ $res::statusLabel($sel->status) }}</span>
                </div>

                {{-- pipeline --}}
                <div class="wb-steps">
                    @foreach ($this->steps($sel) as $i => $st)
                        <div class="wb-step {{ $st['state'] }}">
                            <span class="wb-step-b">
                                @if ($st['state'] === 'done') @svg('heroicon-m-check')
                                @elseif ($st['state'] === 'locked') @svg('heroicon-m-lock-closed')
                                @elseif ($st['state'] === 'danger') @svg('heroicon-m-x-mark')
                                @else {{ $i + 1 }} @endif
                            </span>
                            <span class="wb-step-l">{{ $st['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="wb-dtabs">
                    <button type="button" class="wb-dtab {{ $detailTab === 'overview' ? 'on' : '' }}" wire:click="setDetailTab('overview')">{{ __('bikube.worker_board.dt_overview') }}</button>
                    <button type="button" class="wb-dtab {{ $detailTab === 'documents' ? 'on' : '' }}" wire:click="setDetailTab('documents')">{{ __('bikube.worker_board.dt_documents') }} ({{ $p['ok'] }}/{{ $p['total'] }})</button>
                    <button type="button" class="wb-dtab {{ $detailTab === 'activity' ? 'on' : '' }}" wire:click="setDetailTab('activity')">{{ __('bikube.worker_board.dt_activity') }}</button>
                </div>

                <div class="wb-cols">
                    <div style="display:flex;flex-direction:column;gap:1rem;min-width:0">

                        @if ($detailTab === 'overview')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.sec_verification') }}</div>
                                @forelse ($sel->documents as $d)
                                    @php [$dc, $dl] = $docState($d->status); @endphp
                                    <div class="wb-doc">
                                        <span style="color:{{ $dc }}">@svg($d->status === 'approved' ? 'heroicon-m-check-circle' : ($d->status === 'submitted' ? 'heroicon-m-clock' : (in_array($d->status, ['rejected', 'expired']) ? 'heroicon-m-x-circle' : 'heroicon-m-minus-circle')), 'w-4 h-4')</span>
                                        {{ $res::docTypeLabel((string) $d->document_type) }}
                                        <span class="wb-doc-s" style="color:{{ $dc }}">{{ $dl }}</span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_admin.no_checklist_yet') }}</div>
                                @endforelse
                                @if ($p['total'] > 0)
                                    <div style="display:flex;align-items:center;gap:.6rem;margin-top:.2rem">
                                        <div class="wb-prog"><i style="width:{{ $p['pct'] }}%"></i></div>
                                        <span style="font-size:.68rem;color:var(--m);white-space:nowrap">{{ __('bikube.worker_board.docs_completed') }} {{ $p['ok'] }}/{{ $p['total'] }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.sec_summary') }}</div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_services') }}</b><span>{{ collect(is_array($sel->capabilities) ? $sel->capabilities : [])->map(fn ($v) => $res::capabilityLabel((string) $v))->implode(', ') ?: '—' }}</span></div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_transport') }}</b><span>{{ $sel->vehicle_type ? $res::vehicleLabel((string) $sel->vehicle_type) : '—' }}</span></div>
                                <div class="wb-kv"><b>{{ __('bikube.worker_board.sum_area') }}</b><span>{{ $sel->desired_service_area ?: '—' }}</span></div>
                                @if (filled($sel->experience_notes))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_experience') }}</b><span>{{ $sel->experience_notes }}</span></div>@endif
                                @if (filled($sel->metadata['availability_note'] ?? null))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_availability') }}</b><span>{{ $sel->metadata['availability_note'] }}</span></div>@endif
                                @if (filled($sel->decision_reason))<div class="wb-kv"><b>{{ __('bikube.worker_board.sum_decision') }}</b><span>{{ $sel->decision_reason }}</span></div>@endif
                            </div>

                            {{-- recommendation --}}
                            @if ($ready)
                                <div class="wb-note" style="--h:#34d399"><b>{{ __('bikube.worker_board.ready_title') }}</b> — {{ __('bikube.worker_board.ready_text') }}</div>
                            @elseif (! empty($selEval['blockers']))
                                <div class="wb-note" style="--h:#fbbf24">
                                    <b>{{ __('bikube.worker_board.blockers_title') }}</b>
                                    <ul style="margin:.35rem 0 0;padding-left:1rem;display:flex;flex-direction:column;gap:.2rem">
                                        @foreach ($selEval['blockers'] as $b)<li>{{ $b }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif
                        @endif

                        @if ($detailTab === 'documents')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.dt_documents') }}</div>
                                @forelse ($sel->documents as $d)
                                    @php [$dc, $dl] = $docState($d->status); @endphp
                                    <div class="wb-doc">
                                        <span style="color:{{ $dc }}">@svg('heroicon-m-document-text', 'w-4 h-4')</span>
                                        <span style="min-width:0">
                                            {{ $res::docTypeLabel((string) $d->document_type) }}
                                            <div style="font-size:.64rem;color:var(--m)">{{ $d->required ? __('bikube.worker_board.doc_required') : __('bikube.worker_board.doc_optional') }} · {{ $d->updated_at?->translatedFormat('j M Y, H:i') }}</div>
                                        </span>
                                        <span class="wb-doc-s" style="color:{{ $dc }}">{{ $dl }}</span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_admin.no_checklist_yet') }}</div>
                                @endforelse
                            </div>
                        @endif

                        @if ($detailTab === 'activity')
                            <div class="wb-sec">
                                <div class="wb-sec-t">{{ __('bikube.worker_board.dt_activity') }}</div>
                                @forelse ($sel->events as $e)
                                    <div class="wb-ev">
                                        <time>{{ $e->created_at?->translatedFormat('j M, H:i') }}</time>
                                        <span style="min-width:0">
                                            {{ str($e->event_type)->replace(['.', '_'], ' ') }}
                                            @if ($e->from_status || $e->to_status)<span style="color:var(--m)"> · {{ $e->from_status ?: '∅' }} → {{ $e->to_status ?: '∅' }}</span>@endif
                                            @if ($e->note)<div style="color:var(--m);font-size:.68rem">{{ $e->note }}</div>@endif
                                        </span>
                                    </div>
                                @empty
                                    <div style="font-size:.75rem;color:var(--m);font-style:italic">{{ __('bikube.worker_board.no_events') }}</div>
                                @endforelse
                            </div>
                        @endif
                    </div>

                    {{-- action rail --}}
                    <div class="wb-acts">
                        <div class="wb-sec-t" style="padding:.1rem .1rem 0">{{ __('bikube.worker_board.sec_actions') }}</div>
                        @if ($canManage)
                            @if ($ready)
                                <div class="wb-note" style="--h:#34d399;font-size:.68rem">{{ __('bikube.worker_board.owner_gate_note') }}</div>
                            @endif
                            @if (in_array($sel->status, ['application_submitted', 'submitted'], true))
                                <button type="button" class="wb-btn solid" style="--h:#34d399" wire:click="openModal('review')">@svg('heroicon-m-eye'){{ __('bikube.worker_board.act_mark_review') }}</button>
                            @endif
                            @if ($sel->status === 'under_admin_review' && $p['total'] === 0)
                                <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('checklist')">@svg('heroicon-m-clipboard-document-list'){{ __('bikube.worker_board.act_prepare_checklist') }}</button>
                            @endif
                            @if (! ($sel->user_id && $p['total'] > 0))
                                <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('handoff')">@svg('heroicon-m-key'){{ __('bikube.worker_board.act_handoff') }}</button>
                            @endif
                            @if (($selEval['ready_for_owner_approval'] ?? false) && ! $ready)
                                <button type="button" class="wb-btn solid" style="--h:#fbbf24" wire:click="openModal('ready')">@svg('heroicon-m-shield-check'){{ __('bikube.worker_board.act_mark_ready') }}</button>
                            @endif
                            <button type="button" class="wb-btn" style="--h:#38bdf8" wire:click="openModal('email')">@svg('heroicon-m-paper-airplane'){{ __('bikube.worker_board.act_send_email') }}</button>
                            <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="actRefresh">@svg('heroicon-m-arrow-path'){{ __('bikube.worker_board.act_refresh') }}</button>
                            @if ($open)
                                <button type="button" class="wb-btn" style="--h:#f87171" wire:click="openModal('reject')">@svg('heroicon-m-x-circle'){{ __('bikube.worker_board.act_reject') }}</button>
                                <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="openModal('withdraw')">@svg('heroicon-m-archive-box'){{ __('bikube.worker_board.act_withdraw') }}</button>
                            @endif
                        @endif
                        <a class="wb-btn" style="--h:#a78bfa;text-decoration:none" href="{{ $res::getUrl('edit', ['record' => $sel]) }}">@svg('heroicon-m-pencil-square'){{ __('bikube.worker_board.act_edit') }}</a>
                    </div>
                </div>
            </div>
        @else
            <div class="wb-glass wb-empty">@svg('heroicon-o-cursor-arrow-rays', 'wb-empty-ic'){{ __('bikube.worker_board.select_hint') }}</div>
        @endif
    </div>

    {{-- modal --}}
    @if ($modal !== '')
        @php
            $conf = match ($modal) {
                'review' => ['t' => __('bikube.worker_board.act_mark_review'), 'a' => 'actMarkReview', 'text' => 'optional'],
                'checklist' => ['t' => __('bikube.worker_board.act_prepare_checklist'), 'a' => 'actPrepareChecklist', 'text' => 'optional'],
                'handoff' => ['t' => __('bikube.worker_board.act_handoff'), 'a' => 'actHandoff', 'text' => 'none'],
                'email' => ['t' => __('bikube.worker_board.act_send_email'), 'a' => 'actSendEmail', 'text' => 'optional'],
                'ready' => ['t' => __('bikube.worker_board.act_mark_ready'), 'a' => 'actMarkReady', 'text' => 'required'],
                'reject' => ['t' => __('bikube.worker_board.act_reject'), 'a' => 'actReject', 'text' => 'required'],
                'withdraw' => ['t' => __('bikube.worker_board.act_withdraw'), 'a' => 'actWithdraw', 'text' => 'optional'],
                default => null,
            };
        @endphp
        @if ($conf)
            <div class="wb-modal" wire:click.self="closeModal">
                <div class="wb-glass wb-modal-c">
                    <div class="wb-modal-t">{{ $conf['t'] }}</div>
                    @if ($modal === 'handoff')
                        <div style="font-size:.78rem;color:var(--t2)">{{ __('bikube.worker_board.handoff_confirm') }}</div>
                    @endif
                    @if ($modal === 'email')
                        <select wire:model="emailKind">
                            @foreach ($emailKinds as $k)<option value="{{ $k }}">{{ __('bikube.worker_board.kind_' . $k) }}</option>@endforeach
                        </select>
                    @endif
                    @if ($modal === 'reject')
                        <select wire:model.live="rejectTemplate">
                            <option value="">{{ __('bikube.worker_board.reject_template_placeholder') }}</option>
                            @foreach (range(1, 8) as $i)
                                <option value="{{ __('bikube.worker_board.rt_' . $i) }}">{{ \Illuminate\Support\Str::limit(__('bikube.worker_board.rt_' . $i), 70) }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($conf['text'] !== 'none')
                        <textarea wire:model="modalText" placeholder="{{ $conf['text'] === 'required' ? __('bikube.worker_board.m_reason_required') : __('bikube.worker_board.m_note_optional') }}"></textarea>
                    @endif
                    <div class="wb-modal-f">
                        <button type="button" class="wb-btn" style="--h:#94a3b8" wire:click="closeModal">{{ __('bikube.worker_board.m_cancel') }}</button>
                        <button type="button" class="wb-btn solid" style="--h:#34d399" wire:click="{{ $conf['a'] }}" wire:loading.attr="disabled">{{ __('bikube.worker_board.m_confirm') }}</button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <script>
    (function () {
        if (window.__wbFx) return; window.__wbFx = 1;
        var root = document.querySelector('.wb');
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { if (root) root.classList.add('wb-lite'); return; }
        var c = document.getElementById('wbParticles');
        if (!c) return;
        setTimeout(function () {
            var _f = 0, _t0 = performance.now();
            (function probe() {
                _f++;
                if (performance.now() - _t0 < 1100) return requestAnimationFrame(probe);
                var measured = _f / ((performance.now() - _t0) / 1000);
                if (measured < 32) { if (root) root.classList.add('wb-lite'); return; }
                start();
            })();
        }, 2200);
        function start() {
        var x = c.getContext('2d'), W, H, n = 22, ps, fr = 0;
        function rs() { W = c.width = window.innerWidth; H = c.height = window.innerHeight; }
        rs(); window.addEventListener('resize', rs);
        ps = Array.from({ length: n }, function () {
            return { x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - .5) * .18, vy: (Math.random() - .5) * .18, r: Math.random() * 1.6 + .5 };
        });
        (function tick() {
            if (++fr % 3) return requestAnimationFrame(tick);
            var c2 = document.getElementById('wbParticles');
            if (!c2) return requestAnimationFrame(tick);
            if (c2 !== c) { c = c2; x = c.getContext('2d'); rs(); }
            if (!document.hidden && x) {
                x.clearRect(0, 0, W, H);
                for (var i = 0; i < n; i++) {
                    var p = ps[i];
                    p.x = (p.x + p.vx + W) % W; p.y = (p.y + p.vy + H) % H;
                    x.beginPath(); x.arc(p.x, p.y, p.r, 0, 7); x.fillStyle = 'rgba(148,197,255,.14)'; x.fill();
                    for (var j = i + 1; j < n; j++) {
                        var q = ps[j], dx = p.x - q.x, dy = p.y - q.y, d = dx * dx + dy * dy;
                        if (d < 8100) { x.beginPath(); x.moveTo(p.x, p.y); x.lineTo(q.x, q.y); x.strokeStyle = 'rgba(120,180,255,' + (0.09 * (1 - d / 8100)).toFixed(3) + ')'; x.stroke(); }
                    }
                }
            }
            requestAnimationFrame(tick);
        })();
        }
    })();
    </script>

    <script>
    (function () {
        if (window.__wbUx) return; window.__wbUx = 1;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelectorAll('.wb-tile-n').forEach(function (el) {
                var target = parseInt(el.textContent.trim(), 10);
                if (!target || target < 1) return;
                var t0 = performance.now(), dur = 800;
                requestAnimationFrame(function step(t) {
                    var k = Math.min((t - t0) / dur, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - k, 3)));
                    if (k < 1) requestAnimationFrame(step);
                });
            });
        }
        document.addEventListener('click', function (e) {
            var el = e.target.closest('[data-copy]');
            if (!el || !navigator.clipboard) return;
            navigator.clipboard.writeText(el.getAttribute('data-copy')).then(function () {
                el.classList.add('on-copied');
                setTimeout(function () { el.classList.remove('on-copied'); }, 1200);
            });
        });
    })();
    </script>
</div>
</x-filament-panels::page>
