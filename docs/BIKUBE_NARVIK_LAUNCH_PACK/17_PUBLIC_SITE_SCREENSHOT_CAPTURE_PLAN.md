# BiKuBe Public Site Screenshot Capture Plan

**Status**: ready for execution  
**Date**: 2026-06-19  
**Owner**: Валера (Visual Implementation)  
**Reference**: CMPAAA-152  

---

## Purpose

Provide clear, executable steps to capture desktop and mobile screenshots for public site UAT evidence pack. **No environment setup required** — uses existing dev server running on `http://127.0.0.1:8000`.

---

## Screenshot Inventory

### Desktop (1280×720)

| Page | Route | File | Evidence For |
| --- | --- | --- | --- |
| Home | `/` | `desktop_home.png` | Hero, categories, benefits, CTA buttons |
| Delivery Category | `/category/delivery` | `desktop_delivery-category.png` | Segment toggles, product cards, cart FAB |
| Classifieds | `/classifieds` | `desktop_classifieds.png` | Marketplace layout, category cards |
| Food Service | `/services/food` | `desktop_food-glf-mat.png` | Service landing, menu structure |
| Become Worker | `/become-worker` | `desktop_become-worker.png` | Application form, disclaimer |
| Service Request | `/services/delivery-groceries/request` | `desktop_request-form.png` | Order form, payment/GPS disclaimers |

### Mobile (375×667)

Same pages at mobile viewport — captures responsive layout, touch CTAs, and text overflow issues.

| Page | Route | File |
| --- | --- | --- |
| Home | `/` | `mobile_home.png` |
| Delivery Category | `/category/delivery` | `mobile_delivery-category.png` |
| Classifieds | `/classifieds` | `mobile_classifieds.png` |
| Food Service | `/services/food` | `mobile_food-glf-mat.png` |
| Become Worker | `/become-worker` | `mobile_become-worker.png` |

---

## Execution Steps

### Prerequisites

```bash
# Dev server must be running
# Check: curl http://127.0.0.1:8000/ should return HTML
curl -s http://127.0.0.1:8000/ | head -5
```

If server is not running:
```bash
cd /var/www/bikube-next
php artisan serve --host=127.0.0.1 --port=8000 &
sleep 2
```

### Method 1: Browser-Based (Recommended)

**Tool**: Playwright (already installed in previous run)

**Script**: `capture-screenshots.js`

```javascript
const { chromium } = require('playwright');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch();
  const baseUrl = 'http://127.0.0.1:8000';
  const outputDir = '/var/www/bikube-next/docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots';
  
  // Create output directory if needed
  if (!fs.existsSync(outputDir)) {
    fs.mkdirSync(outputDir, { recursive: true });
  }

  const pages = [
    { url: '/', name: 'home' },
    { url: '/category/delivery', name: 'delivery-category' },
    { url: '/classifieds', name: 'classifieds' },
    { url: '/services/food', name: 'food-glf-mat' },
    { url: '/become-worker', name: 'become-worker' },
  ];

  // Desktop screenshots (1280×720)
  console.log('Capturing desktop screenshots...');
  for (const page of pages) {
    try {
      const context = await browser.newContext({ 
        viewport: { width: 1280, height: 720 },
        locale: 'en-US'
      });
      const p = await context.newPage();
      await p.goto(baseUrl + page.url, { waitUntil: 'networkidle' });
      const filename = `${outputDir}/desktop_${page.name}.png`;
      await p.screenshot({ path: filename });
      console.log(`✓ ${filename}`);
      await context.close();
    } catch (e) {
      console.log(`✗ ${page.url}: ${e.message}`);
    }
  }

  // Mobile screenshots (375×667)
  console.log('Capturing mobile screenshots...');
  for (const page of pages) {
    try {
      const context = await browser.newContext({ 
        viewport: { width: 375, height: 667 },
        locale: 'en-US',
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X)'
      });
      const p = await context.newPage();
      await p.goto(baseUrl + page.url, { waitUntil: 'networkidle' });
      const filename = `${outputDir}/mobile_${page.name}.png`;
      await p.screenshot({ path: filename });
      console.log(`✓ ${filename}`);
      await context.close();
    } catch (e) {
      console.log(`✗ ${page.url} (mobile): ${e.message}`);
    }
  }

  await browser.close();
  console.log('Done.');
})();
```

**Run**:
```bash
cat > /tmp/capture-screenshots.js << 'EOF'
[paste script above]
EOF

node /tmp/capture-screenshots.js
```

**Output**: Screenshots saved to `/var/www/bikube-next/docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/`

---

### Method 2: Manual Browser Capture

If automation fails, manual browser screenshots (faster fallback):

1. Open Firefox or Chrome dev tools
2. Open device toolbar (F12 → device icon)
3. Set viewport to **Desktop (1280×720)** for desktop screenshots
4. Navigate to each route and screenshot (File → Save Screenshot)
5. Switch to **Mobile (375×667)** and repeat for each route

**Save as**: `desktop_{page}.png` and `mobile_{page}.png` in `docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/`

---

## Acceptance Criteria for Screenshots

Each screenshot must show:

### Home Page (`/`)
- ✓ Navigation bar visible
- ✓ Hero section with "BiKuBe — локальная операционная система услуг" heading
- ✓ Category grid (at least 3 categories visible)
- ✓ Call-to-action buttons ("Создать заказ", "Стать партнёром")
- ✓ Footer visible on mobile; truncated on desktop is OK

### Delivery Category (`/category/delivery`)
- ✓ Segment tabs (Products, Meals, Bulky) visible and interactive
- ✓ Product cards with prices displayed
- ✓ Cart FAB (floating action button) visible
- ✓ "Payment coming soon" or equivalent disclaimer visible in benefits
- ✓ "ETA after dispatcher confirms" or equivalent copy visible

### Classifieds (`/classifieds`)
- ✓ "Умная доска объявлений" heading
- ✓ Category filter cards (real estate, auto, electronics, etc.)
- ✓ Recommended listings section
- ✓ Search/filter interface

### Food Service (`/services/food`)
- ✓ "GLF MaT" branding visible
- ✓ Language toggle (UA/AZ buttons)
- ✓ Navigation menu
- ✓ Call-to-action buttons (menu, booking)

### Become Worker (`/become-worker`)
- ✓ "Apply to work with BiKuBe" heading
- ✓ Form fields visible: name, email, phone, service area, vehicle type, worker type, capabilities
- ✓ Compliance checkbox: "I understand approval and compliance review are required"
- ✓ Submit button
- ✓ Form is accessible and legible on mobile

---

## Quality Checks

After capturing screenshots:

1. **File size**: Each screenshot should be 50-400 KB (indicates proper render)
2. **No blank frames**: If screenshot is all white/black, page did not render correctly
3. **Text legibility**: All headlines, CTAs, and body copy should be readable
4. **Mobile stacking**: On mobile, elements should stack vertically; no horizontal overflow
5. **CTA buttons**: All buttons should be tappable (minimum 44×44px on mobile)

---

## Storage & Documentation

**Output directory**: `/var/www/bikube-next/docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/`

**Index file** (create after capture): `_INDEX.md`

```markdown
# Public Site Screenshot Evidence Index

**Captured**: [DATE]  
**Viewport**: Desktop 1280×720 | Mobile 375×667  
**Total screenshots**: 12  

## Desktop Evidence

| Page | Screenshot | Copy Audit | Accessible |
| --- | --- | --- | --- |
| Home | desktop_home.png | ✓ Honesty reviewed | ⚠️ Verify contrast |
| Delivery | desktop_delivery-category.png | ✓ "Payment coming soon" visible | ✓ Tab navigation OK |
| Classifieds | desktop_classifieds.png | ✓ Pending | ⚠️ Test keyboard |
| Food | desktop_food-glf-mat.png | ✓ Pending | ✓ |
| Worker App | desktop_become-worker.png | ✓ Approval disclaimer visible | ✓ |

## Mobile Evidence

[Same table for mobile screenshots]

## Known Issues

- Home page benefits green icons (#b8f829): contrast ratio needs verification
- Mobile at <375px may overflow buttons (not tested)

## Next Steps

1. Поплавок reviews screenshots against launch pack spec
2. Accessibility testing (keyboard, screen reader) if budget allows
3. Final approval for pilot launch
```

---

## Troubleshooting

| Issue | Solution |
| --- | --- |
| "Playwright not installed" | Run `npx playwright install` (already done in previous run) |
| "Dev server not running" | `php artisan serve --host=127.0.0.1 --port=8000 &` |
| "Cannot connect to 127.0.0.1:8000" | Check port conflicts: `lsof -i :8000` |
| "Screenshots are blank" | Add `waitUntil: 'networkidle'` delay or increase timeout to 10000ms |
| "Mobile screenshots cut off" | Ensure viewport height is 667px (not 720px) |

---

## Time Estimate

- **Automated capture** (Playwright): ~5-10 minutes
- **Manual capture** (browser): ~15-20 minutes
- **Quality check & indexing**: ~10 minutes

**Total**: 15-30 minutes to complete full evidence pack.

---

## Owner & Approval

- **Assigned to**: Валера (visual implementation)
- **Approved by**: Артём (audit oversight)
- **Final review by**: Поплавок (launch gate)

Once complete, update CMPAAA-152 comment with screenshot evidence path and mark UAT ready.
