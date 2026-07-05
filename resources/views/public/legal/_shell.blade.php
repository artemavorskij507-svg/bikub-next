<style>
/* Legal document — honors public surface tokens (--bg/--panel/--line/--text/--muted/--accent) */
.lgl { --amber: #f5bd54; --amber-dim: rgba(245,189,84,.09); --amber-line: rgba(245,189,84,.32); }

.lgl-hero { max-width: 46rem; }
.lgl-title { font-size: clamp(2.2rem, 5.5vw, 3.6rem); line-height: 1.04; letter-spacing: -.02em; margin: .6rem 0 .9rem; text-wrap: balance; }
.lgl-sub { color: #c5d3da; font-size: clamp(1rem, 1.8vw, 1.18rem); max-width: 40rem; margin: 0; }
.lgl-meta { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.4rem; }
.lgl-meta-chip { border: 1px solid var(--line); border-radius: 999px; padding: .32rem .8rem; font-size: .78rem; color: var(--muted); background: rgba(255,255,255,.02); }
.lgl-meta-draft { color: var(--amber); border-color: var(--amber-line); background: var(--amber-dim); font-weight: 700; }

.lgl-warning { display: flex; gap: .9rem; align-items: flex-start; max-width: 58rem; margin: 2rem 0 0; padding: 1rem 1.2rem; border: 1px solid var(--amber-line); border-left-width: 3px; border-radius: .75rem; background: var(--amber-dim); color: #e8d5a8; font-size: .92rem; line-height: 1.6; }
.lgl-warning strong { color: var(--amber); }
.lgl-warning-mark { flex-shrink: 0; display: grid; place-items: center; width: 1.5rem; height: 1.5rem; margin-top: .1rem; border-radius: 50%; border: 1.5px solid var(--amber); color: var(--amber); font-weight: 900; font-size: .85rem; }
.lgl-warning-footer { margin-top: 2.5rem; }

.lgl-glance { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .8rem; margin: 2rem 0 0; }
.lgl-glance-card { border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); padding: 1rem 1.1rem; }
.lgl-glance-label { display: block; color: var(--accent); font-size: .72rem; font-weight: 850; letter-spacing: .1em; text-transform: uppercase; margin-bottom: .45rem; }
.lgl-glance-card p { margin: 0; color: #c5d3da; font-size: .86rem; line-height: 1.55; }

.lgl-layout { display: grid; grid-template-columns: 15rem minmax(0,1fr); gap: 2.5rem; margin-top: 2.6rem; padding-top: 2.2rem; border-top: 1px solid var(--line); align-items: start; }

.lgl-toc { position: sticky; top: 1.5rem; }
.lgl-toc summary { list-style: none; cursor: default; color: var(--muted); font-size: .72rem; font-weight: 850; letter-spacing: .12em; text-transform: uppercase; margin-bottom: .8rem; }
.lgl-toc summary::-webkit-details-marker { display: none; }
.lgl-toc ol { list-style: none; margin: 0; padding: 0; display: grid; gap: .1rem; border-left: 1px solid var(--line); }
.lgl-toc a { display: block; padding: .38rem .9rem; color: var(--muted); text-decoration: none; font-size: .84rem; line-height: 1.35; border-left: 2px solid transparent; margin-left: -1.5px; transition: color .15s, border-color .15s; }
.lgl-toc a:hover { color: var(--text); }
.lgl-toc a.is-active { color: var(--accent); border-left-color: var(--accent); font-weight: 700; }

.lgl-doc { max-width: 46rem; }
.lgl-section { padding: 1.6rem 0; border-bottom: 1px solid var(--line); scroll-margin-top: 1.5rem; }
.lgl-section:first-child { padding-top: 0; }
.lgl-section h2 { display: flex; align-items: baseline; gap: .8rem; font-size: 1.18rem; font-weight: 800; letter-spacing: -.01em; margin: 0 0 .8rem; color: var(--text); }
.lgl-num { flex-shrink: 0; min-width: 2rem; color: var(--accent); font-size: .82rem; font-weight: 850; font-variant-numeric: tabular-nums; opacity: .85; }
.lgl-section p, .lgl-section li { color: #cdd9df; font-size: .96rem; line-height: 1.75; }
.lgl-section p { margin: .45rem 0; }
.lgl-section ul { margin: .5rem 0; padding-left: 1.3rem; }
.lgl-section li { margin: .3rem 0; }
.lgl-section li::marker { color: var(--accent); }
.lgl-section a { color: var(--accent); text-decoration-color: rgba(37,220,145,.4); }
.lgl-section strong { color: var(--text); }

.lgl-verify { border: 1px dashed var(--amber-line); border-radius: .6rem; background: var(--amber-dim); padding: .65rem .9rem; font-size: .88rem !important; color: #e8d5a8 !important; }
.lgl-verify strong { color: var(--amber); }

.lgl-contact-cta { display: inline-flex; margin-top: .8rem; border-radius: .65rem; background: var(--accent); color: #03130d; padding: .75rem 1.1rem; font-weight: 850; text-decoration: none; font-size: .92rem; }
.lgl-contact-cta:hover { filter: brightness(1.08); }

.lgl-crosslink { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 1.8rem; padding: 1rem 1.2rem; border: 1px solid var(--line); border-radius: .9rem; background: var(--panel); }
.lgl-crosslink span { color: var(--muted); font-size: .78rem; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; }
.lgl-crosslink a { color: var(--accent); text-decoration: none; font-weight: 800; font-size: .95rem; }

@media (max-width: 900px) {
  .lgl-glance { grid-template-columns: repeat(2, minmax(0,1fr)); }
  .lgl-layout { grid-template-columns: 1fr; gap: 1.6rem; }
  .lgl-toc { position: static; }
  .lgl-toc-details:not([open]) summary { margin-bottom: 0; }
  .lgl-toc summary { cursor: pointer; display: flex; align-items: center; gap: .5rem; border: 1px solid var(--line); border-radius: .7rem; padding: .7rem 1rem; background: var(--panel); }
  .lgl-toc summary::after { content: '▾'; margin-left: auto; color: var(--accent); }
  .lgl-toc-details[open] summary::after { content: '▴'; }
  .lgl-toc ol { border-left: none; padding: .4rem .2rem; }
  .lgl-toc a.is-active { border-left-color: transparent; }
}
@media (max-width: 540px) {
  .lgl-glance { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: no-preference) {
  html { scroll-behavior: smooth; }
}
</style>

<script>
(function () {
  var links = document.querySelectorAll('.lgl-toc a');
  if (!links.length || !('IntersectionObserver' in window)) return;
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
  document.querySelectorAll('.lgl-section').forEach(function (s) { io.observe(s); });
  // Collapse mobile TOC after tapping a link
  var details = document.querySelector('.lgl-toc-details');
  links.forEach(function (a) {
    a.addEventListener('click', function () {
      if (window.matchMedia('(max-width: 900px)').matches && details) details.removeAttribute('open');
    });
  });
})();
</script>
