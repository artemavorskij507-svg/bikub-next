<?php

declare(strict_types=1);

/*
 * Cookie consent banner + preferences (BiKuBe).
 * No tracking. Only necessary cookies are set by the platform today.
 * Analytics/marketing categories are shown but empty and default OFF.
 */
use App\Services\Privacy\CookieConsentService;

$hasConsent = app(CookieConsentService::class)->hasConsent();
$cookieName = CookieConsentService::COOKIE_NAME;
$version = CookieConsentService::VERSION;
$currentUrl = url()->current();
?>

@unless($hasConsent)
<div id="bkb-cookie-banner" role="dialog" aria-live="polite" aria-label="Cookie consent"
     style="position:fixed;left:0;right:0;bottom:0;z-index:9999;background:#0f1623;color:#e6edf3;border-top:1px solid #1f2a3a;box-shadow:0 -6px 24px rgba(0,0,0,.35);font-family:inherit;">
  <div style="max-width:1080px;margin:0 auto;padding:18px 20px;display:flex;gap:18px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
    <div style="flex:1 1 320px;min-width:260px;">
      <strong style="font-size:15px;">Informasjonskapsler / Cookies</strong>
      <p style="margin:6px 0 0;font-size:13px;line-height:1.5;color:#aeb9c7;">
        BiKuBe bruker kun nødvendige informasjonskapsler for innlogging, sikkerhet og økten din.
        Vi bruker ingen analyse- eller markedsføringskapsler nå. Du kan velge dine preferanser.
        <a href="{{ url('/privacy/cookies') }}" style="color:#7ee08a;text-decoration:underline;">Les mer</a>.
      </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button type="button" id="bkb-cc-necessary" style="background:#1c2740;color:#e6edf3;border:1px solid #2a3850;padding:10px 14px;border-radius:10px;cursor:pointer;">Kun nødvendige</button>
      <button type="button" id="bkb-cc-customize" style="background:#1c2740;color:#e6edf3;border:1px solid #2a3850;padding:10px 14px;border-radius:10px;cursor:pointer;">Tilpass</button>
      <button type="button" id="bkb-cc-accept" style="background:#7ee08a;color:#06140b;border:0;padding:10px 16px;border-radius:10px;font-weight:600;cursor:pointer;">Godta alle</button>
    </div>
  </div>
</div>
@endunless

{{-- Preferences modal (hidden by default; shown via JS) --}}
<div id="bkb-cookie-modal" role="dialog" aria-modal="true" aria-label="Cookie preferences" hidden
     style="position:fixed;inset:0;z-index:10000;background:rgba(3,8,16,.72);align-items:center;justify-content:center;padding:16px;display:none;">
  <div style="background:#0f1623;color:#e6edf3;border:1px solid #1f2a3a;border-radius:16px;max-width:520px;width:100%;padding:22px;">
    <h2 style="margin:0 0 4px;font-size:18px;">Cookie-innstillinger</h2>
    <p style="margin:0 0 16px;font-size:13px;color:#aeb9c7;">Velg hvilke kategorier du tillater. Nødvendige kan ikke slås av.</p>

    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #1f2a3a;">
      <div><strong>Nødvendige</strong><br><span style="font-size:12px;color:#aeb9c7;">Påkrevd for at siden skal fungere.</span></div>
      <span style="color:#7ee08a;font-weight:600;align-self:center;">På / On</span>
    </div>
    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #1f2a3a;">
      <div><strong>Funksjonelle</strong><br><span style="font-size:12px;color:#aeb9c7;">Grensesnittpreferanser (ingen sporing).</span></div>
      <label style="align-self:center;"><input type="checkbox" id="bkb-cc-functional"></label>
    </div>
    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #1f2a3a;">
      <div><strong>Analyse</strong><br><span style="font-size:12px;color:#aeb9c7;">Foreløpig tom. Ingen skript lastes.</span></div>
      <label style="align-self:center;"><input type="checkbox" id="bkb-cc-analytics"></label>
    </div>
    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #1f2a3a;">
      <div><strong>Markedsføring</strong><br><span style="font-size:12px;color:#aeb9c7;">Foreløpig tom. Ingen pixels lastes.</span></div>
      <label style="align-self:center;"><input type="checkbox" id="bkb-cc-marketing"></label>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;">
      <button type="button" id="bkb-cc-save" style="background:#7ee08a;color:#06140b;border:0;padding:10px 16px;border-radius:10px;font-weight:600;cursor:pointer;">Lagre preferanser</button>
      <button type="button" id="bkb-cc-accept2" style="background:#1c2740;color:#e6edf3;border:1px solid #2a3850;padding:10px 14px;border-radius:10px;cursor:pointer;">Godta alle</button>
      <button type="button" id="bkb-cc-necessary2" style="background:#1c2740;color:#e6edf3;border:1px solid #2a3850;padding:10px 14px;border-radius:10px;cursor:pointer;">Kun nødvendige</button>
    </div>
  </div>
</div>

<script>
(function () {
  // Raw output (not HTML-escaped) is required inside a <script> context.
  var NAME = {!! json_encode($cookieName) !!};
  var VERSION = {!! json_encode($version) !!};
  var CURRENT = {!! json_encode($currentUrl) !!};

  function setConsent(consent) {
    document.cookie = NAME + '=' + encodeURIComponent(JSON.stringify(consent)) +
      ';path=/;max-age=' + (60*60*24*180) + ';SameSite=Lax' +
      (location.protocol === 'https:' ? ';Secure' : '');
  }
  function hide() {
    var b = document.getElementById('bkb-cookie-banner');
    if (b) b.remove();
  }
  function openModal() {
    var m = document.getElementById('bkb-cookie-modal');
    if (m) { m.hidden = false; m.style.display = 'flex'; }
  }
  function closeModal() {
    var m = document.getElementById('bkb-cookie-modal');
    if (m) { m.hidden = true; m.style.display = 'none'; }
  }

  function consentFor(analytics, marketing, functional) {
    return { version: VERSION, necessary: true, functional: !!functional, analytics: !!analytics, marketing: !!marketing, ts: Math.floor(Date.now()/1000) };
  }

  document.getElementById('bkb-cc-accept')?.addEventListener('click', function () {
    setConsent(consentFor(true, true, true)); hide();
  });
  document.getElementById('bkb-cc-accept2')?.addEventListener('click', function () {
    setConsent(consentFor(true, true, true)); hide(); closeModal();
  });
  document.getElementById('bkb-cc-necessary')?.addEventListener('click', function () {
    setConsent(consentFor(false, false, false)); hide();
  });
  document.getElementById('bkb-cc-necessary2')?.addEventListener('click', function () {
    setConsent(consentFor(false, false, false)); hide(); closeModal();
  });
  document.getElementById('bkb-cc-customize')?.addEventListener('click', openModal);
  document.getElementById('bkb-cc-save')?.addEventListener('click', function () {
    var f = document.getElementById('bkb-cc-functional')?.checked;
    var a = document.getElementById('bkb-cc-analytics')?.checked;
    var m = document.getElementById('bkb-cc-marketing')?.checked;
    setConsent(consentFor(a, m, f)); hide(); closeModal();
  });
})();
</script>
