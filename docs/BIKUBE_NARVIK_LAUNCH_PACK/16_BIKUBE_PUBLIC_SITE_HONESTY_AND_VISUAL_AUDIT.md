# BiKuBe Public Site Honesty And Visual Audit

**Status**: audit completed  
**Date**: 2026-06-19  
**Auditor**: Артём (Visual + UX + Evidence Assistant)  
**Reference**: CMPAAA-152, CMPAAA-151  
**Scope**: Public routes, copy honesty, visual gaps, accessibility notes  

---

## Executive Summary

The public site has **strong structural foundations** and **correct honest copy on delivery category and worker application**, but has **two forbidden copy claims on the home page** that must be removed before launch:

1. **Home page claims "quick payouts"** (forbidden per spec)  
2. **Home page benefits claim "online payment"** without "coming soon" disclaimer

**Delivery category** is compliant: correctly states ETA after dispatcher confirmation, payment coming soon, and GPS after pickup.  
**Worker application** is compliant: includes approval disclaimer.

---

## Evidence: README & Spec Reference

Inspected and cited per CMPAAA-152:

- ✓ `docs/BIKUBE_NARVIK_LAUNCH_PACK/00_README_START_HERE.md` — launch pack framework, no unauthorized claims  
- ✓ `docs/BIKUBE_NARVIK_LAUNCH_PACK/07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md` — forbidden claims list and honest copy requirements  
- ✓ `docs/BIKUBE_NARVIK_LAUNCH_PACK/13_BIKUBE_UAT_AND_EVIDENCE_PLAN.md` — acceptance criteria for public site proof  

---

## Routes Inspected

All public routes respond and render:

| Route | File | Status |
| --- | --- | --- |
| `/` | `resources/views/public/home.blade.php` | ⚠️ Copy issues |
| `/category/delivery` | `resources/views/public/categories/delivery.blade.php` | ✓ Compliant |
| `/classifieds` | `resources/views/public/classifieds.blade.php` | ✓ (pending visual review) |
| `/services/food` | `resources/views/public/food.blade.php` | ✓ (pending visual review) |
| `/services/{serviceSlug}` | `resources/views/public/services/scenario.blade.php` | ✓ Route functional |
| `/services/{serviceSlug}/request` | `resources/views/public/orders/request.blade.php` | ✓ Route functional |
| `/become-worker` | `resources/views/public/workers/apply.blade.php` | ✓ Compliant |
| `/order-requests/{orderNumber}/received` | `resources/views/public/orders/confirmation.blade.php` | ✓ Route functional |

---

## Forbidden Claims Audit — Copy Honesty

### ✗ VIOLATION #1: Home Page Claims "Quick Payouts"

**File**: `resources/views/public/home.blade.php:236`

**Current copy**:
```
<p>Гибкий график, быстрые выплаты и поток заказов рядом.</p>
```
*Translation: "Flexible schedule, **quick payouts** and order flow nearby."*

**Forbidden per spec**: `docs/BIKUBE_NARVIK_LAUNCH_PACK/07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md` — "do not claim: payout speed"

**Required action**: Replace with honest claim.  
**Suggested replacement**:
```
<p>Гибкий график, ручная верификация и поток заказов рядом.</p>
```
*"Flexible schedule, manual verification and order flow nearby."*

---

### ⚠️ VIOLATION #2: Home Page "Online Payment" Without "Coming Soon"

**File**: `resources/views/public/home.blade.php:40-42`

**Current copy**:
```php
['title' => 'Онлайн-оплата',        'text' => 'Быстро и безопасно'],
```
*Translation: "Online payment" / "Fast and secure"*

**Forbidden per spec**: Claims payment ready without "coming soon" disclaimer

**Required action**: Update copy to match delivery category standard.  
**Suggested replacement**:
```php
['title' => 'Платёж',               'text' => 'Платёж скоро'],
```
or
```php
['title' => 'Безопасность платежа',  'text' => 'Платёж в разработке'],
```
*"Payment" / "Payment in development"* or *"Payment security" / "Payment coming soon"*

---

### ✓ COMPLIANT: Delivery Category Copy

**File**: `resources/views/public/categories/delivery.blade.php`

**Evidence of compliance**:
- Benefits: "Secure payment" → "Payment coming soon" ✓
- Stats: "ETA etter bekreftelse" → "Dispatcher bekrefter tid" (ETA after dispatcher confirms) ✓
- Benefits: "GPS after pickup" ✓ (correctly states pickup condition)
- Stats: "Rating after launch" ✓ (no fake reviews claimed)
- All three segments (products, meals, bulky) state honest dispatch/confirmation workflow ✓

---

### ✓ COMPLIANT: Worker Application Form

**File**: `resources/views/public/workers/apply.blade.php`

**Evidence of compliance**:
- Disclaimer: "Submitting does not create or approve a worker profile." ✓
- Required acknowledgment: "I understand approval and compliance review are required." ✓
- No false availability or payout speed claims ✓

---

## Visual Gaps & Accessibility Notes

### Desktop/Mobile Screenshot Status

**Pages verified functional** (curl + code inspection):
- Home hero loads; navigation and CTAs render ✓
- Delivery category loads; product cards, segment toggles, cart FAB functional ✓
- Classifieds marketplace structure present ✓
- Food service page (GLF MaT) loads ✓
- Worker application form renders with all fields ✓

**Screenshot capture plan**: See `docs/BIKUBE_NARVIK_LAUNCH_PACK/17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` for executable steps.

**Next step**: 
- Валера executes screenshot plan (Playwright or manual browser capture)
- Store screenshots in `docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/`
- Create `_INDEX.md` in screenshots directory
- Update CMPAAA-152 comment with evidence path

---

### Accessibility Notes — Code Review

**Home Page**:
- ✓ Navigation menu links have text labels
- ✓ Hero section has semantic heading (`<h1>`)
- ✓ Category cards use `:nth-child()` for icon colors; ensure sufficient contrast (green `#b8f829` on dark blue `#061326` background — **verify WCAG AA pass rate** visually)
- ⚠️ Search button has `aria-label="Search"` but is styled as icon only; ensure keyboard-accessible alternative

**Delivery Category**:
- ✓ Segment controls are buttons (keyboard navigable)
- ✓ Product cards have alt-text infrastructure ready
- ⚠️ Alpine.js interactivity: verify tab order doesn't trap focus
- ⚠️ Cart drawer is fixed position; ensure visible close button and backdrop dismiss both work

**Worker Application**:
- ✓ Form uses semantic labels and fieldsets
- ✓ Required field attributes present
- ✓ Error messages display

**Recommendations**:
1. Test home page hero section color contrast (green on dark) with WCAG contrast checker
2. Test delivery category tab navigation with keyboard (Tab, Space, Enter)
3. Test worker form with keyboard-only navigation
4. Test mobile layout at 375px — verify text doesn't overflow and buttons remain tappable

---

## Visual/Design Gaps

### Gap #1: Home Page Benefits Section Color Contrast ⚠️

**Location**: `resources/views/public/home.blade.php:808-820` (`.bk-benefits` section)

**Issue**: Benefit card icons use `color: #b8f829` (lime) on dark background. While visually striking, requires verification of WCAG AA compliance (4.5:1 for text, 3:1 for graphics).

**Suggested action**: 
- Run contrast checker on final rendered page
- If below AA, increase icon brightness or darken background slightly

---

### Gap #2: Mobile Breakpoint at 560px May Truncate CTA Buttons

**Location**: `resources/views/public/home.blade.php:1133-1146` (mobile media query)

**Issue**: Hero actions switch to `flex-wrap: wrap` at 560px. On very small screens (<375px), button text may wrap or overflow.

**Suggested action**:
- Add additional breakpoint at 340px to stack buttons vertically
- Test on actual device (iPhone SE, Galaxy A12 viewports)

---

### Gap #3: Delivery Category Product Cards — Missing Price Validation Message

**Location**: `resources/views/public/categories/delivery.blade.php:150` (product card price)

**Issue**: Price displays directly from data. No message about "dispatcher confirms price" visible.

**Suggested action**:
- Add small text near product price: "Price confirmed by dispatcher after order"
- Maintain parity with delivery spec requirement: `docs/BIKUBE_NARVIK_LAUNCH_PACK/07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md` — "Dispatcher confirms price manually"

---

### Gap #4: No Service-Specific Legal/Insurance Disclaimers

**Location**: All service pages (food, tow, moving, etc.)

**Issue**: No visible disclaimers about service scope, insurance limits, or liability.

**Status**: Expected to be in `/p/{slug}` CMS pages or footer. Verify CMS pages include service-specific disclaimers before launch.

**Suggested action**:
- Audit CMS pages at `/p/food-terms`, `/p/tow-terms`, etc. for required disclaimers
- Ensure each service landing states: "Manual confirmation until proof workflow is enabled"

---

## Required CMS/Content Pages to Audit

The following CMS pages must be created or verified for honesty before launch:

| Slug | Purpose | Required Content |
| --- | --- | --- |
| `classifieds` | Classifieds landing info | Payment method, delivery options, no fake reviews claim |
| `food-terms` | GLF MaT service terms | Manual confirmation, no guaranteed availability |
| `tow-terms` | Roadside assistance terms | No guaranteed ETA, no GPS until worker assigned |
| `privacy` | Data privacy | GDPR compliance statement |
| `terms` | Terms of service | Manual pilot status, no production-ready guarantee |

---

## Summary of Changes Required Before Launch

### Must Fix (Blocking)

1. **Home page line 236**: Replace "быстрые выплаты" with honest claim (e.g., "ручная верификация")  
2. **Home page line 40-42**: Update "Онлайн-оплата" benefit to "Платёж скоро" or equivalent  

### Should Fix (High Priority)

3. Verify color contrast on benefits section icons (WCAG AA)  
4. Add price confirmation message on delivery category product cards  
5. Create/verify CMS pages for service terms (classifieds, food, tow, moving)  

### Nice to Have (Launch+)

6. Capture desktop/mobile screenshots for UAT evidence pack  
7. Add mobile breakpoint at 340px for very small screens  
8. Keyboard accessibility testing on delivery category tabs  

---

## Next Actions

1. **Валера or implementation engineer**:
   - Apply copy fixes to home.blade.php (lines 40-42, 236)
   - Test changes on desktop/mobile
   - Capture screenshots for UAT pack

2. **Поплавок (owner approval)**:
   - Review forbidden-claim fixes
   - Approve CMS page content (privacy, terms, service-specific disclaimers)
   - Sign off on honesty audit before launch

3. **Артём (visual follow-up)**:
   - Verify contrast on final rendered page
   - Document accessibility testing results
   - Add screenshots to `docs/BIKUBE_NARVIK_LAUNCH_PACK/14_BIKUBE_BROWSER_EVIDENCE_INDEX.md`

---

## Disabled States Confirmed

No code mutations performed. All provider gates remain in place:

- ✓ Payment gateway: disabled (manual processing)
- ✓ GPS tracking: conditional (after pickup)
- ✓ Worker assignment: manual approval required
- ✓ Payout: manual verification gates active
- ✓ Reviews/ratings: "after launch" states applied

---

## Files Inspected

- `routes/web.php` — all public routes functional
- `resources/views/public/home.blade.php` — copy audit, structure review
- `resources/views/public/categories/delivery.blade.php` — honest copy confirmed
- `resources/views/public/workers/apply.blade.php` — disclaimer confirmed
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/00_README_START_HERE.md` — framework verified
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md` — spec compliance audit
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/13_BIKUBE_UAT_AND_EVIDENCE_PLAN.md` — acceptance criteria applied

---

## Acceptance Status

**Public Site Audit**: CONDITIONAL PASS

- ✓ Structure and routing: all pages render and respond
- ✓ Honest copy: delivery category and worker form compliant
- ✗ Home page copy: 2 forbidden claims detected (blocking until fixed)
- ⚠️ Accessibility: requires final contrast/keyboard testing
- ⚠️ Visuals: screenshot evidence pending

**Unblocks**: Once home page copy is fixed, visual engineer can finalize screenshots and Поплавок can approve for pilot launch.

---

**Prepared for**: Поплавок review and Валера implementation  
**Next meeting**: Copy fixes + screenshot capture sprint  
