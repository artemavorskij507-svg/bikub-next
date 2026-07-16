(() => {
  const root = document.documentElement;
  const key = 'bkb.theme.hex';
  const enabledKey = 'bkb.theme.enabled';
  const surface = window.BKB_THEME_SURFACE || document.querySelector('[data-bkb-palette]')?.dataset.surface || 'account';
  let config;
  let initialized = false;
  let initRequest;

  const norm = value => /^#[0-9a-f]{6}$/i.test(String(value || '').trim()) ? String(value).trim().toLowerCase() : null;
  const rgb = hex => [parseInt(hex.slice(1, 3), 16), parseInt(hex.slice(3, 5), 16), parseInt(hex.slice(5, 7), 16)];
  const isAbort = error => error?.name === 'AbortError';
  const apply = hex => {
    hex = norm(hex);
    if (!hex) return;
    const [r, g, b] = rgb(hex);
    const factor = (r + g + b) / 3 < 120 ? 1.22 : .78;
    const accent2 = `#${[r, g, b].map(value => Math.min(255, Math.round(value * factor)).toString(16).padStart(2, '0')).join('')}`;
    root.classList.add('bkb-theme-palette-enabled');
    [['--bkb-accent', hex], ['--bkb-accent-2', accent2], ['--bkb-accent-rgb', `${r},${g},${b}`], ['--bkb-accent-contrast', (r * 299 + g * 587 + b * 114) / 1000 > 155 ? '#07111f' : '#fff']].forEach(pair => root.style.setProperty(...pair));
    localStorage.setItem(key, hex);
    localStorage.setItem(enabledKey, '1');
    document.querySelectorAll('[data-palette-hex],[data-palette-color]').forEach(input => { input.value = hex; });
  };
  const request = async (url, method = 'GET', body) => {
    const response = await fetch(url + (method === 'GET' ? `?surface=${surface}` : ''), {
      method,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
      credentials: 'same-origin',
      body: body ? JSON.stringify({ ...body, surface }) : undefined,
    });
    const contentType = response.headers.get('content-type') || '';
    const payload = contentType.includes('application/json') ? await response.json() : null;
    if (!response.ok) {
      throw new Error(payload?.message || `Theme palette request failed (${response.status}).`);
    }
    if (!payload) throw new Error(`Theme palette returned an unexpected response (${response.status}).`);
    return payload;
  };
  const status = (palette, message, error = false) => {
    const node = palette.querySelector('[data-palette-status]');
    node.textContent = message;
    node.style.color = error ? '#f87171' : '#8fa7c0';
  };
  const close = palette => {
    const panel = palette.querySelector('[data-palette-panel]');
    const toggle = palette.querySelector('[data-palette-toggle]');
    panel.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
  };
  const persist = async (palette, hex, closeOnSuccess = true) => {
    const value = norm(hex);
    if (!value) { status(palette, 'Use HEX format #RRGGBB.', true); return; }
    try {
      const result = await request('/theme-palette/save', 'POST', { hex: value });
      apply(result.hex);
      status(palette, 'Saved to your account.');
      if (closeOnSuccess) close(palette);
    } catch (error) { status(palette, error.message, true); }
  };
  const init = () => {
    if (initialized) return initRequest;
    initialized = true;
    initRequest = (async () => {
      try {
        config = await request('/theme-palette/config');
        if (!config.enabled) { root.classList.remove('bkb-theme-palette-enabled'); return; }
        apply(config.effectiveHex || localStorage.getItem(key) || config.defaultHex);
        document.querySelectorAll('[data-bkb-palette]').forEach(palette => {
          if (!config.allowed) { palette.hidden = true; return; }
          const panel = palette.querySelector('[data-palette-panel]');
          const toggle = palette.querySelector('[data-palette-toggle]');
          const hex = palette.querySelector('[data-palette-hex]');
          const color = palette.querySelector('[data-palette-color]');
          toggle.onclick = () => { panel.hidden = !panel.hidden; toggle.setAttribute('aria-expanded', String(!panel.hidden)); };
          palette.querySelectorAll('[data-palette-swatch]').forEach(button => { button.onclick = () => persist(palette, button.dataset.paletteSwatch); });
          color.onchange = () => { hex.value = color.value; persist(palette, color.value); };
          palette.querySelector('[data-palette-save]').onclick = () => persist(palette, hex.value);
          palette.querySelector('[data-palette-reset]').onclick = async () => {
            try { const result = await request('/theme-palette/reset', 'POST'); apply(result.hex); status(palette, 'Reset to platform default.'); close(palette); }
            catch (error) { status(palette, error.message, true); }
          };
        });
      } catch (error) {
        if (isAbort(error)) return;
        document.querySelectorAll('[data-bkb-palette]').forEach(palette => {
          status(palette, error instanceof Error ? error.message : 'Theme palette unavailable.', true);
        });
        console.error('Theme palette unavailable', error);
      }
    })();
    return initRequest;
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true }); else init();
})();
