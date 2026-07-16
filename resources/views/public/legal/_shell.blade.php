<style>
/* Legal document — premium interactive shell.
   Honors public surface tokens (--bg/--panel/--line/--text/--muted/--accent).
   Perf rules: no backdrop-filter, transform/opacity-only animation. */
.lgl { --amber: #f5bd54; --amber-dim: rgba(245,189,84,.09); --amber-line: rgba(245,189,84,.32);
       --glow: rgba(37,220,145,.35); --glow-soft: rgba(37,220,145,.12); --lift: cubic-bezier(.16,1,.3,1);
       position: relative; overflow-x: clip; }
.lgl > * { position: relative; z-index: 1; }

/* ---- Ambient hero backdrop (JS-injected, decorative) ---- */
.lgl-bg { position: absolute; z-index: 0; top: -4rem; right: 0; left: 0; height: 34rem; overflow: hidden; pointer-events: none;
  background:
    radial-gradient(56rem 34rem at 12% -8%, rgba(37,220,145,.13), transparent 62%),
    radial-gradient(48rem 30rem at 96% 12%, rgba(56,189,248,.09), transparent 60%),
    radial-gradient(42rem 30rem at 50% 108%, rgba(37,220,145,.07), transparent 62%); }
.lgl-bg::before { content: ''; position: absolute; inset: 0;
  background-image: linear-gradient(rgba(148,163,184,.06) 1px, transparent 1px), linear-gradient(90deg, rgba(148,163,184,.06) 1px, transparent 1px);
  background-size: 44px 44px;
  -webkit-mask-image: radial-gradient(75% 70% at 40% 20%, #000 0%, transparent 80%);
          mask-image: radial-gradient(75% 70% at 40% 20%, #000 0%, transparent 80%); }
.lgl-bg span { position: absolute; border-radius: 50%; will-change: transform; }
.lgl-bg span:nth-child(1) { width: 42rem; height: 42rem; top: -22rem; left: -12rem;
  background: radial-gradient(circle, rgba(37,220,145,.16) 0%, rgba(37,220,145,.05) 42%, transparent 68%); }
.lgl-bg span:nth-child(2) { width: 36rem; height: 36rem; top: -14rem; right: -14rem;
  background: radial-gradient(circle, rgba(56,189,248,.10) 0%, rgba(56,189,248,.03) 45%, transparent 70%); }
.lgl-bg span:nth-child(3) { width: 26rem; height: 26rem; top: 8rem; left: 34%;
  background: radial-gradient(circle, rgba(37,220,145,.07) 0%, transparent 65%); }

/* ---- Hero ---- */
.lgl-hero { max-width: 46rem; }
.lgl-title { font-size: clamp(2.25rem, 5.5vw, 3.6rem); line-height: 1.04; letter-spacing: -.02em; margin: .6rem 0 .9rem; text-wrap: balance;
  color: var(--text); }
.lgl-sub { color: #c5d3da; font-size: clamp(1rem, 1.8vw, 1.18rem); max-width: 40rem; margin: 0; }
.lgl-meta { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.4rem; }
.lgl-meta-chip { border: 1px solid var(--line); border-radius: 999px; padding: .32rem .8rem; font-size: .78rem; color: var(--muted); background: rgba(255,255,255,.02);
  transition: border-color .25s, color .25s, transform .25s var(--lift); }
.lgl-meta-chip:hover { border-color: rgba(37,220,145,.4); color: var(--text); transform: translateY(-2px); }
.lgl-meta-draft { color: var(--amber); border-color: var(--amber-line); background: var(--amber-dim); font-weight: 700; }
.lgl-meta-draft:hover { color: var(--amber); border-color: var(--amber); }

/* ---- Draft warnings ---- */
.lgl-warning { display: flex; gap: .9rem; align-items: flex-start; max-width: 58rem; margin: 2rem 0 0; padding: 1rem 1.2rem; border: 1px solid var(--amber-line); border-left-width: 3px; border-radius: .75rem; background: var(--amber-dim); color: #e8d5a8; font-size: .92rem; line-height: 1.6; }
.lgl-warning strong { color: var(--amber); }
.lgl-warning-mark { flex-shrink: 0; display: grid; place-items: center; width: 1.5rem; height: 1.5rem; margin-top: .1rem; border-radius: 50%; border: 1.5px solid var(--amber); color: var(--amber); font-weight: 900; font-size: .85rem; }
.lgl-warning-footer { margin-top: 2.5rem; }

/* ---- At-a-glance cards ---- */
.lgl-glance { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .8rem; margin: 2rem 0 0; }
.lgl-glance-card { border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); padding: 1rem 1.1rem;
  transition: transform .3s var(--lift), border-color .3s, box-shadow .3s; }
.lgl-glance-card:hover { transform: translateY(-4px); border-color: rgba(37,220,145,.45);
  box-shadow: 0 14px 34px -14px rgba(0,0,0,.65), 0 0 0 1px var(--glow-soft), 0 10px 42px -18px var(--glow); }
.lgl-glance-label { display: block; color: var(--accent); font-size: .72rem; font-weight: 850; letter-spacing: .1em; text-transform: uppercase; margin-bottom: .45rem; }
.lgl-glance-card p { margin: 0; color: #c5d3da; font-size: .86rem; line-height: 1.55; }

/* ---- Layout + TOC ---- */
.lgl-layout { display: grid; grid-template-columns: 15rem minmax(0,1fr); gap: 2.5rem; margin-top: 2.6rem; padding-top: 2.2rem; border-top: 1px solid var(--line); align-items: start; }
.lgl-toc { position: sticky; top: 1.5rem; }
.lgl-toc summary { list-style: none; cursor: default; color: var(--muted); font-size: .72rem; font-weight: 850; letter-spacing: .12em; text-transform: uppercase; margin-bottom: .8rem; }
.lgl-toc summary::-webkit-details-marker { display: none; }
.lgl-toc ol { list-style: none; margin: 0; padding: 0; display: grid; gap: .1rem; border-left: 1px solid var(--line); position: relative; }

.lgl-toc a { display: block; padding: .38rem .9rem; color: var(--muted); text-decoration: none; font-size: .84rem; line-height: 1.35; border-left: 2px solid transparent; margin-left: -1.5px; border-radius: 0 .45rem .45rem 0;
  transition: color .18s, border-color .18s, background-color .18s, transform .22s var(--lift); }
.lgl-toc a:hover { color: var(--text); transform: translateX(3px); }
.lgl-toc a:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.lgl-toc a.is-active { color: var(--accent); border-left-color: var(--accent); font-weight: 700; background: var(--glow-soft); }

/* ---- Document sections ---- */
.lgl-doc { max-width: 46rem; display: grid; gap: .8rem; }
.lgl-section { position: relative; overflow: hidden; padding: 1.4rem 1.5rem; border: 1px solid var(--line); border-radius: .85rem; background: var(--panel); scroll-margin-top: 4.5rem;
  transition: border-color .2s, box-shadow .2s; }
.lgl-section:hover { border-color: rgba(37,220,145,.28); box-shadow: 0 10px 28px -20px rgba(0,0,0,.55); }
.lgl-section::before { content: attr(data-n); position: absolute; top: -1.4rem; right: -.4rem; font-size: 7.5rem; font-weight: 900; line-height: 1; color: transparent;
  -webkit-text-stroke: 1.5px rgba(37,220,145,.13); pointer-events: none; font-variant-numeric: tabular-nums; }

.lgl-section h2 { display: flex; align-items: baseline; gap: .8rem; font-size: 1.18rem; font-weight: 800; letter-spacing: -.01em; margin: 0 0 .8rem; color: var(--text); }
.lgl-num { flex-shrink: 0; min-width: 2rem; color: var(--accent); font-size: .82rem; font-weight: 850; font-variant-numeric: tabular-nums; opacity: .85; }
.lgl-section p, .lgl-section li { color: #cdd9df; font-size: .96rem; line-height: 1.75; }
.lgl-section p { margin: .45rem 0; }
.lgl-section ul { margin: .5rem 0; padding-left: 1.3rem; }
.lgl-section li { margin: .3rem 0; }
.lgl-section li::marker { color: var(--accent); }
.lgl-section a { color: var(--accent); text-decoration-color: rgba(37,220,145,.4); }
.lgl-section strong { color: var(--text); }

/* ---- Anchor copy button (JS-injected) ---- */
.lgl-anchor { flex-shrink: 0; display: inline-grid; place-items: center; width: 1.55rem; height: 1.55rem; margin-left: .1rem; padding: 0; border: 1px solid transparent; border-radius: .45rem; background: transparent; color: var(--muted); cursor: pointer; opacity: 0; align-self: center;
  transition: opacity .18s, color .18s, border-color .18s, transform .22s var(--lift); }
.lgl-section h2:hover .lgl-anchor, .lgl-anchor:focus-visible { opacity: 1; }
.lgl-anchor:hover { color: var(--accent); border-color: rgba(37,220,145,.4); transform: scale(1.12); }
.lgl-anchor:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.lgl-anchor svg { width: .85rem; height: .85rem; }
@media (hover: none) { .lgl-anchor { opacity: .55; } }

/* ---- Verify notes / CTA / crosslinks ---- */
.lgl-verify { border: 1px dashed var(--amber-line); border-radius: .6rem; background: var(--amber-dim); padding: .65rem .9rem; font-size: .88rem !important; color: #e8d5a8 !important; }
.lgl-verify strong { color: var(--amber); }
.lgl-contact-cta { display: inline-flex; margin-top: .8rem; border-radius: .65rem; background: var(--accent); color: #03130d; padding: .75rem 1.1rem; font-weight: 850; text-decoration: none; font-size: .92rem;
  transition: transform .25s var(--lift), box-shadow .25s, filter .2s; }
.lgl-contact-cta:hover { filter: brightness(1.08); transform: translateY(-2px); box-shadow: 0 10px 28px -12px var(--glow); }
.lgl-contact-cta:focus-visible { outline: 2px solid var(--text); outline-offset: 2px; }
.lgl-crosslink { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 1.8rem; padding: 1rem 1.2rem; border: 1px solid var(--line); border-radius: .9rem; background: var(--panel);
  transition: transform .3s var(--lift), border-color .3s, box-shadow .3s; }
.lgl-crosslink:hover { transform: translateY(-3px); border-color: rgba(37,220,145,.45); box-shadow: 0 12px 30px -14px rgba(0,0,0,.6), 0 8px 36px -18px var(--glow); }
.lgl-crosslink span { color: var(--muted); font-size: .78rem; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; }
.lgl-crosslink a { color: var(--accent); text-decoration: none; font-weight: 800; font-size: .95rem; }

/* ---- Cookie rows (cookies page) ---- */
.lgl-cookies { display: grid; gap: .6rem; margin: .7rem 0; }
.lgl-cookie { border: 1px solid var(--line); border-radius: .8rem; background: var(--panel);
  transition: transform .28s var(--lift), border-color .28s, box-shadow .28s; }
.lgl-cookie:hover { transform: translateY(-2px); border-color: rgba(37,220,145,.42); box-shadow: 0 10px 26px -14px rgba(0,0,0,.6), 0 8px 32px -20px var(--glow); }
.lgl-cookie summary { display: flex; align-items: center; gap: .7rem; padding: .8rem 1rem; cursor: pointer; list-style: none; color: var(--text); font-size: .95rem; border-radius: .8rem; }
.lgl-cookie summary::-webkit-details-marker { display: none; }
.lgl-cookie summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.lgl-cookie summary::before { content: ''; flex-shrink: 0; width: .5rem; height: .5rem; border-radius: 50%; background: #34d399; box-shadow: 0 0 8px rgba(52,211,153,.55); }
.lgl-cookie summary::after { content: ''; margin-left: auto; flex-shrink: 0; width: .5rem; height: .5rem; border-right: 2px solid var(--muted); border-bottom: 2px solid var(--muted); transform: rotate(45deg); transition: transform .25s var(--lift); }
.lgl-cookie[open] summary::after { transform: rotate(225deg) translate(-2px,-2px); }
.lgl-cookie-body { padding: 0 1rem .9rem 2.2rem; }
.lgl-cookie-body p { margin: 0; color: #cdd9df; font-size: .93rem; line-height: 1.7; }

/* ---- Category cards (cookies page) ---- */
.lgl-cats { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: .7rem; margin: .7rem 0; }
.lgl-cat { border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); padding: .95rem 1.05rem;
  transition: transform .3s var(--lift), border-color .3s, box-shadow .3s; }
.lgl-cat:hover { transform: translateY(-3px); box-shadow: 0 12px 30px -14px rgba(0,0,0,.6); }
.lgl-cat p { margin: 0; font-size: .9rem !important; line-height: 1.65 !important; }
.lgl-cat-dot { display: inline-block; width: .55rem; height: .55rem; border-radius: 50%; margin-right: .55rem; vertical-align: baseline; }
.lgl-cat[data-cat="necessary"] .lgl-cat-dot { background: #34d399; box-shadow: 0 0 8px rgba(52,211,153,.55); }
.lgl-cat[data-cat="functional"] .lgl-cat-dot { background: #38bdf8; box-shadow: 0 0 8px rgba(56,189,248,.55); }
.lgl-cat[data-cat="analytics"] .lgl-cat-dot { background: #fbbf24; box-shadow: 0 0 8px rgba(251,191,36,.55); }
.lgl-cat[data-cat="marketing"] .lgl-cat-dot { background: #f87171; box-shadow: 0 0 8px rgba(248,113,113,.55); }
.lgl-cat[data-cat="necessary"]:hover { border-color: rgba(52,211,153,.45); }
.lgl-cat[data-cat="functional"]:hover { border-color: rgba(56,189,248,.45); }
.lgl-cat[data-cat="analytics"]:hover { border-color: rgba(251,191,36,.45); }
.lgl-cat[data-cat="marketing"]:hover { border-color: rgba(248,113,113,.45); }

/* ---- Reading progress bar (JS-injected) ---- */
.lgl-progress { position: fixed; top: 0; left: 0; right: 0; height: 3px; z-index: 60; background: linear-gradient(90deg, #25dc91, #9bef5e); transform: scaleX(0); transform-origin: 0 50%; box-shadow: 0 0 10px rgba(37,220,145,.5); pointer-events: none; }


/* ---- Back to top (JS-injected) ---- */
.lgl-btt { position: fixed; right: 1.25rem; bottom: 1.25rem; z-index: 55; display: grid; place-items: center; width: 2.9rem; height: 2.9rem; padding: 0; border: 1px solid rgba(148,163,184,.28); border-radius: 50%; background: var(--panel); color: var(--text); cursor: pointer;
  box-shadow: 0 10px 30px -10px rgba(0,0,0,.7); opacity: 0; transform: translateY(12px) scale(.9); pointer-events: none;
  transition: opacity .3s, transform .3s var(--lift), border-color .25s, color .25s; }
.lgl-btt.is-show { opacity: 1; transform: none; pointer-events: auto; }
.lgl-btt:hover { border-color: rgba(37,220,145,.55); color: var(--accent); transform: translateY(-3px); }
.lgl-btt:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.lgl-btt svg { width: 1.1rem; height: 1.1rem; }

/* ---- Copied toast (JS-injected) ---- */
.lgl-toast { position: fixed; left: 50%; bottom: 1.5rem; z-index: 70; padding: .65rem 1.15rem; border: 1px solid rgba(37,220,145,.45); border-radius: 999px; background: #0b1924; color: var(--text); font-size: .88rem; font-weight: 700;
  box-shadow: 0 12px 34px -10px rgba(0,0,0,.7), 0 0 24px -8px var(--glow); opacity: 0; transform: translate(-50%, 10px); pointer-events: none;
  transition: opacity .25s, transform .3s var(--lift); }
.lgl-toast.is-show { opacity: 1; transform: translate(-50%, 0); }
.lgl-toast strong { color: var(--accent); margin-right: .35rem; }

/* ---- Scroll reveal (JS adds .lgl-rv, then .lgl-in) ---- */
.lgl-rv { opacity: 0; transform: translateY(16px); }
.lgl-rv.lgl-in { opacity: 1; transform: none; transition: opacity .55s ease, transform .6s var(--lift); }
.lgl-glance .lgl-rv.lgl-in:nth-child(2) { transition-delay: .07s; }
.lgl-glance .lgl-rv.lgl-in:nth-child(3) { transition-delay: .14s; }
.lgl-glance .lgl-rv.lgl-in:nth-child(4) { transition-delay: .21s; }

/* ---- 3D depth scene (hex wireframes, scroll parallax; JS-injected) ---- */
.lgl-scene { display: none; }
.lgl-hex { position: absolute; transform: translate3d(0, 0, calc(var(--dz, 0) * 1px)) rotate(var(--ra, 0deg)); }
.lgl-hex svg { display: block; width: 100%; height: 100%; overflow: hidden; }
.lgl-hex svg polygon { fill: none; stroke: rgba(37,220,145,var(--so, .22)); stroke-width: 1.4; }
.lgl-hex svg polygon:last-child { stroke-width: .6; opacity: .5; transform: scale(1.18); transform-origin: 50% 50%; }
.lgl-hex--b svg polygon { stroke: rgba(56,189,248,var(--so, .18)); }
.lgl-hex--fill svg polygon { fill: rgba(37,220,145,.045); }


/* ---- Responsive ---- */
@media (max-width: 900px) {
  .lgl-glance { grid-template-columns: repeat(2, minmax(0,1fr)); }
  .lgl-layout { grid-template-columns: 1fr; gap: 1.6rem; }
  .lgl-toc { position: static; }
  .lgl-toc-details:not([open]) summary { margin-bottom: 0; }
  .lgl-toc summary { cursor: pointer; display: flex; align-items: center; gap: .5rem; border: 1px solid var(--line); border-radius: 999px; padding: .7rem 1.1rem; background: var(--panel); box-shadow: 0 8px 24px -14px rgba(0,0,0,.6); }
  .lgl-toc summary::after { content: '▾'; margin-left: auto; color: var(--accent); }
  .lgl-toc-details[open] summary::after { content: '▴'; }
  .lgl-toc ol { border-left: none; padding: .4rem .2rem; }
  .lgl-toc a { border-left: none; margin-left: 0; border-radius: .5rem; }
  .lgl-toc a.is-active { border-left-color: transparent; }
  .lgl-bg { top: -2rem; height: 24rem; }
}
@media (max-width: 540px) {
  .lgl-glance { grid-template-columns: 1fr; }
  .lgl-cats { grid-template-columns: 1fr; }
  .lgl-btt { right: 1rem; bottom: 1rem; }
}

/* ---- Motion (only when the visitor allows it) ---- */
@media (prefers-reduced-motion: no-preference) {
  html { scroll-behavior: smooth; }
  .lgl-rv { opacity: 0; transform: perspective(900px) rotateX(7deg) translateY(22px); transform-origin: 50% 0; }
  .lgl-rv.lgl-in { opacity: 1; transform: perspective(900px) rotateX(0) translateY(0); transition: opacity .6s ease, transform .7s var(--lift); }
  .lgl-hero .eyebrow, .lgl-hero .lgl-title, .lgl-hero .lgl-sub, .lgl-hero .lgl-meta { animation: lglUp .65s var(--lift) both; }
  .lgl-hero .lgl-sub { animation-delay: .16s; }
  .lgl-hero .lgl-meta { animation-delay: .24s; }
  .lgl-cookie[open] .lgl-cookie-body { animation: lglUp .3s var(--lift) both; }
}
@media (prefers-reduced-motion: reduce) {
  .lgl-bg span { display: none; }
  .lgl-scene { display: none; }
  .lgl-rv { opacity: 1; transform: none; }
}
@keyframes lglUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

</style>

<script>
(function () {
  var doc = document;
  var root = doc.querySelector('.lgl');
  if (!root) return;
  if (root.dataset.legalShellReady === 'true') return;
  root.dataset.legalShellReady = 'true';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var labels = {
    backToTop: @json(__('legal_shell.back_to_top')),
    copySectionLink: @json(__('legal_shell.copy_section_link')),
    linkCopied: @json(__('legal_shell.link_copied')),
    linkFallback: @json(__('legal_shell.link_fallback'))
  };

  /* Ambient hero backdrop (decorative; animation gated by CSS media query) */
  var bg = doc.createElement('div');
  bg.className = 'lgl-bg';
  bg.setAttribute('aria-hidden', 'true');
  bg.innerHTML = '<span></span><span></span><span></span>';
  root.insertBefore(bg, root.firstChild);

  /* Static decorative depth scene; legal content remains primary. */
  if (!reduce) {
    var scene = doc.createElement('div');
    scene.className = 'lgl-scene';
    scene.setAttribute('aria-hidden', 'true');
    var HEXES = [
      { x: '4%',  y: '6%',  s: 150, dp: .10, dz: -180, ra: 8,   o: .30, cls: '' },
      { x: '15%', y: '58%', s: 72,  dp: .16, dz: -60,  ra: -14, o: .36, cls: 'lgl-hex--fill' },
      { x: '38%', y: '12%', s: 48,  dp: .22, dz: 40,   ra: 22,  o: .42, cls: '' },
      { x: '60%', y: '44%', s: 96,  dp: .13, dz: -120, ra: -6,  o: .28, cls: 'lgl-hex--b' },
      { x: '78%', y: '8%',  s: 170, dp: .08, dz: -220, ra: 14,  o: .26, cls: 'lgl-hex--b lgl-hex--fill' },
      { x: '90%', y: '46%', s: 60,  dp: .19, dz: 10,   ra: -20, o: .40, cls: '' },
      { x: '48%', y: '74%', s: 42,  dp: .25, dz: 70,   ra: 30,  o: .36, cls: 'lgl-hex--b' },
      { x: '24%', y: '86%', s: 120, dp: .11, dz: -150, ra: -10, o: .24, cls: 'lgl-hex--fill' },
      { x: '68%', y: '88%', s: 84,  dp: .15, dz: -90,  ra: 18,  o: .28, cls: '' },
      { x: '8%',  y: '34%', s: 54,  dp: .20, dz: 20,   ra: -26, o: .34, cls: 'lgl-hex--b' }
    ];
    HEXES.forEach(function (hx, i) {
      var el = doc.createElement('span');
      el.className = ('lgl-hex ' + hx.cls).trim();
      el.style.cssText = 'left:' + hx.x + ';top:' + hx.y + ';width:' + hx.s + 'px;height:' + (hx.s * 0.87) + 'px;' +
        '--dz:' + hx.dz + ';--ra:' + hx.ra + 'deg;--so:' + hx.o + ';';
      el.innerHTML = '<svg viewBox="0 0 100 87" preserveAspectRatio="none"><polygon points="25,0 75,0 100,43.5 75,87 25,87 0,43.5"/><polygon points="25,0 75,0 100,43.5 75,87 25,87 0,43.5"/></svg>';
      scene.appendChild(el);
    });
    bg.appendChild(scene);
  }


  /* Ghost section numbers from .lgl-num */
  doc.querySelectorAll('.lgl-section').forEach(function (s) {
    var num = s.querySelector('.lgl-num');
    if (num) s.setAttribute('data-n', num.textContent.trim());
  });


  /* Reading progress bar */
  var bar = doc.createElement('div');
  bar.className = 'lgl-progress';
  bar.setAttribute('aria-hidden', 'true');
  doc.body.appendChild(bar);

  /* Back to top */
  var btt = doc.createElement('button');
  btt.type = 'button';
  btt.className = 'lgl-btt';
  btt.setAttribute('aria-label', labels.backToTop);
  btt.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>';
  btt.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
  });
  doc.body.appendChild(btt);

  var ticking = false;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () {
      var h = doc.documentElement;
      var max = h.scrollHeight - h.clientHeight;
      var y = window.pageYOffset || h.scrollTop;
      bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(y / max, 1) : 0) + ')';
      btt.classList.toggle('is-show', y > 500);
      ticking = false;
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true });

  onScroll();

  /* Copied toast */
  var toast = doc.createElement('div');
  toast.className = 'lgl-toast';
  toast.setAttribute('role', 'status');
  toast.setAttribute('aria-live', 'polite');
  doc.body.appendChild(toast);
  var toastTimer = null;
  function showToast(msg) {
    toast.textContent = msg;
    toast.classList.add('is-show');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 1900);
  }

  /* Anchor copy buttons on section headings */
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = doc.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      doc.body.appendChild(ta);
      ta.select();
      try { doc.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
      doc.body.removeChild(ta);
    });
  }
  doc.querySelectorAll('.lgl-section[id] > h2').forEach(function (h) {
    var id = h.parentElement.id;
    var b = doc.createElement('button');
    b.type = 'button';
    b.className = 'lgl-anchor';
    b.setAttribute('aria-label', labels.copySectionLink);
    b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
    b.addEventListener('click', function () {
      var url = location.origin + location.pathname + '#' + id;
      if (history.replaceState) history.replaceState(null, '', '#' + id);
      copyText(url).then(function () { showToast(labels.linkCopied); }, function () { showToast(labels.linkFallback + ': #' + id); });
    });
    h.appendChild(b);
  });

  /* Scroll reveal (once, IntersectionObserver) */
  if (!reduce && 'IntersectionObserver' in window) {
    var revealables = doc.querySelectorAll('.lgl-section, .lgl-glance-card, .lgl-warning, .lgl-crosslink');
    var ro = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add('lgl-in');
          ro.unobserve(e.target);
        }
      });
    }, { rootMargin: '0px 0px -7% 0px', threshold: 0 });
    revealables.forEach(function (el) {
      el.classList.add('lgl-rv');
      ro.observe(el);
    });
  }

  /* Scroll-spy TOC */
  var links = doc.querySelectorAll('.lgl-toc a');
  if (links.length && 'IntersectionObserver' in window) {
    var map = {};
    links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var current = null;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          if (current) current.classList.remove('is-active');
          current = map[e.target.id];
          if (current) current.classList.add('is-active');
        }
      });
    }, { rootMargin: '-15% 0px -70% 0px' });
    doc.querySelectorAll('.lgl-section').forEach(function (s) { io.observe(s); });
    /* Collapse mobile TOC after tapping a link */
    var details = doc.querySelector('.lgl-toc-details');
    links.forEach(function (a) {
      a.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 900px)').matches && details) details.removeAttribute('open');
      });
    });
  }
})();
</script>
