<?php

declare(strict_types=1);

/*
 * Cookie & tracking information page (BiKuBe).
 * No 100% GDPR guarantee claim. States current audit findings.
 */
?>
@extends('public.layouts.app')
@section('content')
@php $seo = ['title' => 'Cookies & Tracking — BiKuBe V1']; @endphp

<article class="lgl">

  <header class="lgl-hero">
    <p class="eyebrow">Legal · V1 Draft</p>
    <h1 class="lgl-title">Cookies &amp; Tracking</h1>
    <p class="lgl-sub">What BiKuBe stores in your browser, and how you can change your choice.</p>
    <div class="lgl-meta">
      <span class="lgl-meta-chip">Last updated: 2026-07-09</span>
      <span class="lgl-meta-chip">Contact: support@bikube.no</span>
      <span class="lgl-meta-chip lgl-meta-draft">Draft — not legally verified</span>
    </div>
  </header>

  <div class="lgl-warning" role="note">
    <span class="lgl-warning-mark">!</span>
    <div>
      <strong>DRAFT — NOT LEGALLY VERIFIED.</strong>
      The current cookie audit (platform-cookie-audit) found only strictly necessary cookies and no third-party tracking.
      This page describes that state. It is not a final GDPR-compliance guarantee; a Norwegian lawyer / DPO should review before public launch.
    </div>
  </div>

  <div class="lgl-layout">
    <nav class="lgl-toc" aria-label="Contents">
      <details class="lgl-toc-details" open>
        <summary>Contents</summary>
        <ol>
          <li><a href="#s1">Current cookies</a></li>
          <li><a href="#s2">Categories</a></li>
          <li><a href="#s3">External resources</a></li>
          <li><a href="#s4">Your choice</a></li>
          <li><a href="#s5">Contact</a></li>
        </ol>
      </details>
    </nav>

    <div class="lgl-doc">

      <section id="s1" class="lgl-section">
        <h2><span class="lgl-num">1</span>Current cookies</h2>
        <p>Our latest audit found BiKuBe sets only the following first-party cookies:</p>
        <div class="lgl-cookies">
          <details class="lgl-cookie">
            <summary><strong>bikube-session</strong></summary>
            <div class="lgl-cookie-body"><p>— encrypted session identifier (login/state). Necessary. Lifetime ~2 hours.</p></div>
          </details>
          <details class="lgl-cookie">
            <summary><strong>XSRF-TOKEN</strong></summary>
            <div class="lgl-cookie-body"><p>— CSRF protection for forms and ajax. Necessary. Lifetime ~2 hours. Readable by JavaScript only for security.</p></div>
          </details>
          <details class="lgl-cookie">
            <summary><strong>remember_web_*</strong></summary>
            <div class="lgl-cookie-body"><p>— persistent login, set <em>only</em> if you choose “Keep me signed in”. Necessary (opt-in).</p></div>
          </details>
          <details class="lgl-cookie">
            <summary><strong>bikube_cookie_consent</strong></summary>
            <div class="lgl-cookie-body"><p>— stores your privacy choice (which categories you allowed). Contains NO personal data, NO user id, NO order id. First-party, ~180 days.</p></div>
          </details>
        </div>
        <p>We do <strong>not</strong> currently set any analytics or marketing cookies.</p>
      </section>

      <section id="s2" class="lgl-section">
        <h2><span class="lgl-num">2</span>Categories</h2>
        <div class="lgl-cats">
          <div class="lgl-cat" data-cat="necessary">
            <p><span class="lgl-cat-dot" aria-hidden="true"></span><strong>Necessary</strong> — always on; required for the site to work (login, security, CSRF). Cannot be disabled.</p>
          </div>
          <div class="lgl-cat" data-cat="functional">
            <p><span class="lgl-cat-dot" aria-hidden="true"></span><strong>Functional</strong> — UI preferences only (first-party local storage). No tracking. Off by default.</p>
          </div>
          <div class="lgl-cat" data-cat="analytics">
            <p><span class="lgl-cat-dot" aria-hidden="true"></span><strong>Analytics</strong> — currently <em>empty</em>. No scripts are loaded. Reserved for future opt-in analytics.</p>
          </div>
          <div class="lgl-cat" data-cat="marketing">
            <p><span class="lgl-cat-dot" aria-hidden="true"></span><strong>Marketing</strong> — currently <em>empty</em>. No pixels are loaded. Reserved for future opt-in marketing.</p>
          </div>
        </div>
      </section>

      <section id="s3" class="lgl-section">
        <h2><span class="lgl-num">3</span>External resources</h2>
        <p>To render maps, fonts and some interactive UI, BiKuBe loads a few first-party-requested external resources:</p>
        <ul>
          <li><strong>Google Fonts</strong> (Inter typeface) — typography.</li>
          <li><strong>jsDelivr / unpkg CDNs</strong> — JavaScript libraries (e.g. Alpine.js, Leaflet for maps).</li>
          <li><strong>OpenStreetMap / Carto tiles</strong> — map imagery for order tracking and dispatch views.</li>
        </ul>
        <p>When your browser fetches these resources, the provider may receive technical request data such as your IP address, browser type and request time. BiKuBe currently uses these only to display content and maps — <strong>not</strong> for advertising or cross-site tracking. We do not share personal data with these providers for marketing.</p>
      </section>

      <section id="s4" class="lgl-section">
        <h2><span class="lgl-num">4</span>Your choice</h2>
        <p>You can change your cookie preferences at any time:</p>
        <ul>
          <li>Use the “Cookie settings” link in the site footer.</li>
          <li>Open the preferences from the banner when it appears.</li>
          <li>Necessary cookies cannot be turned off. Rejecting optional categories is as easy as accepting all.</li>
        </ul>
        <p>If you previously accepted, clearing the <code>bikube_cookie_consent</code> cookie (or all cookies) will show the banner again.</p>
      </section>

      <section id="s5" class="lgl-section">
        <h2><span class="lgl-num">5</span>Contact</h2>
        <p>Privacy questions: <a href="mailto:support@bikube.no">support@bikube.no</a></p>
        <div class="lgl-crosslink">
          <span>Related documents</span>
          <a href="{{ route('public.legal.privacy') }}">Privacy Policy →</a>
          <a href="{{ route('public.legal.terms') }}">Terms of Service →</a>
        </div>
      </section>

      <div class="lgl-warning lgl-warning-footer" role="note">
        <span class="lgl-warning-mark">!</span>
        <div><strong>DRAFT STATUS:</strong> This page reflects the current engineering state and requires legal review before BiKuBe publicly accepts customers at scale.</div>
      </div>

    </div>
  </div>
</article>

@include('public.legal._shell')
@endsection
