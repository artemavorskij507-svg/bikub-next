<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ __('bikube.delivery.page_title') }}</title>
<script>
window.__bkbCheckoutProfile = {!! json_encode([
    'name' => auth()->user()?->name,
    'email' => auth()->user()?->email,
    'phone' => auth()->user()?->phone ?? null,
    'address' => auth()->user()?->metadata['default_address'] ?? null,
], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!};
window.deliveryCommercePage = function(page) {
    return {
        page: page || {},
        activeSegment: page.default_segment || 'products',
        activeSlide: 0,
        timer: null,
        touchStart: null,
        isCartDrawerOpen: false,
        cart: [], isCheckoutLoading: false, checkoutError: null,
        customerName: (window.__bkbCheckoutProfile && window.__bkbCheckoutProfile.name) || '',
        customerEmail: (window.__bkbCheckoutProfile && window.__bkbCheckoutProfile.email) || '',
        customerPhone: (window.__bkbCheckoutProfile && window.__bkbCheckoutProfile.phone) || '',
        deliveryAddress: (window.__bkbCheckoutProfile && window.__bkbCheckoutProfile.address) || '',
        deliveryNotes: '',
        deliveryFor: 'self',
        recipientName: '',
        recipientPhone: '',
        searchQuery: '',
        searchResults: [],
        searchLoading: false,
        searchError: null,

        get checkoutUrl() {
            return '{{ url("services") }}/' + this.resolveScenario(this.activeSegment) + '/request';
        },
        get segmentList() { return Object.values(this.page.segments || {}); },
        get activeSegmentData() { return (this.page.segments || {})[this.activeSegment] || this.segmentList[0] || {}; },
        get currentSlides() { return (this.activeSegmentData.slides || []).filter(s => s.active !== false); },
        get currentSlide() { return this.currentSlides[this.activeSlide] || this.currentSlides[0] || {}; },
        get activeProducts() { return this.activeSegmentData.products || []; },
        get displayProducts() {
            if (this.activeSegment !== 'products') return this.activeProducts;
            if (this.searchQuery && this.searchQuery.length >= 2) return this.searchResults;
            return this.activeProducts;
        },
        get activePromos() { return this.activeSegmentData.promos || []; },
        get activeStores() { return this.activeSegmentData.stores || []; },
        get marqueeStores() { return [...this.activeStores, ...this.activeStores]; },
        get cartCount() { return this.cart.reduce((s, i) => s + i.qty, 0); },

        init() {
            if (!(this.page.segments || {})[this.activeSegment] && this.segmentList[0]) {
                this.activeSegment = this.segmentList[0].key;
            }
            this.resumeSlider();
        },
        setSegment(segment) {
            if (!(this.page.segments || {})[segment]) return;
            this.activeSegment = segment;
            this.activeSlide = 0;
            this.restartSlider();
        },
        setSlide(i) { this.activeSlide = i; this.restartSlider(); },
        nextSlide() { const t = this.currentSlides.length || 1; this.activeSlide = (this.activeSlide + 1) % t; },
        prevSlide() { const t = this.currentSlides.length || 1; this.activeSlide = (this.activeSlide - 1 + t) % t; },
        pauseSlider() { if (this.timer) { clearInterval(this.timer); this.timer = null; } },
        resumeSlider() { this.pauseSlider(); this.timer = setInterval(() => this.nextSlide(), 5600); },
        restartSlider() { this.resumeSlider(); },
        resolveScenario(seg) {
            if (seg === 'meals') return 'delivery-meals';
            if (seg === 'bulky') return 'delivery-bulky';
            return 'delivery-groceries';
        },
        goToOrder(scenario) {
            window.location.href = '{{ url("services") }}/' + scenario + '/request';
        },
        addToCart(product) {
            const key = (product.ean || product.id || product.title || '') + ':' + this.activeSegment;
            const existing = this.cart.find(i => i.cartKey === key);
            if (existing) {
                existing.qty++;
            } else {
                this.cart.push({
                    cartKey: key, name: product.title || product.name,
                    subtitle: product.subtitle || '',
                    price: product.price, price_raw: product.price_raw || null,
                    image: product.image || null, ean: product.ean || null,
                    id: product.id || null, store_name: product.store_name || product.badge || null,
                    store_code: product.store_code || null,
                    source: product.source || 'static', qty: 1,
                });
            }
            this.isCartDrawerOpen = true;
            document.body.style.overflow = 'hidden';
        },
        async searchProducts() {
            if (!this.searchQuery || this.searchQuery.length < 2) {
                this.searchResults = []; this.searchError = null; return;
            }
            this.searchLoading = true; this.searchError = null;
            try {
                const res = await fetch('/api/catalog/products?search=' + encodeURIComponent(this.searchQuery) + '&size=12', {headers:{'Accept':'application/json'}});
                const data = await res.json();
                if (res.ok) { this.searchResults = data.data || []; }
                else { this.searchError = data.message || 'Søk feilet.'; this.searchResults = []; }
            } catch(e) {
                this.searchError = 'Katalog midlertidig utilgjengelig.'; this.searchResults = [];
            }
            this.searchLoading = false;
        },
        clearSearch() { this.searchQuery = ''; this.searchResults = []; this.searchError = null; },
        changeQty(cartKey, delta) {
            const item = this.cart.find(i => i.cartKey === cartKey);
            if (!item) return;
            item.qty += delta;
            if (item.qty <= 0) this.removeItem(cartKey);
        },
        parsePrice(raw) {
            if (typeof raw === 'number' && Number.isFinite(raw)) return raw;
            if (raw === null || raw === undefined) return 0;
            // Strip currency text (e.g. "kr", "NOK"), keep digits/comma/dot/minus, then
            // normalize the Norwegian decimal comma ("22,90") to a dot before parsing.
            const cleaned = String(raw).replace(/[^\d,.\-]/g, '').replace(',', '.');
            const n = parseFloat(cleaned);
            return Number.isFinite(n) ? Math.round(n * 100) / 100 : 0;
        },
        normalizeCartItem(item) {
            return {
                cartKey: item.cartKey,
                name: item.name,
                subtitle: item.subtitle || '',
                quantity: parseInt(item.quantity ?? item.qty ?? 1, 10) || 1,
                price: this.parsePrice(item.price),
                ean: item.ean || null,
                id: item.id || null,
                store_name: item.store_name || null,
                store_code: item.store_code || null,
                source: item.source || 'static',
                image: item.image || null,
            };
        },
        async submitCheckout() {
            if (!this.cart.length) {
                this.checkoutError = 'Handlekurven er tom.'; return;
            }
            this.isCheckoutLoading = true;
            this.checkoutError = null;
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrf = csrfMeta ? csrfMeta.content : '';
                const res = await fetch('/api/delivery/grocery/checkout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        cart: this.cart.map(item => this.normalizeCartItem(item)),
                        customer_name: this.customerName || null,
                        customer_email: this.customerEmail || null,
                        customer_phone: this.customerPhone || null,
                        delivery_address: this.deliveryAddress || null,
                        delivery_notes: this.deliveryNotes || null,
                        delivery_for: this.deliveryFor || 'self',
                        recipient_name: this.deliveryFor === 'other' ? (this.recipientName || null) : null,
                        recipient_phone: this.deliveryFor === 'other' ? (this.recipientPhone || null) : null
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    const secret = data.payment && data.payment.client_secret
                        ? '?cs=' + encodeURIComponent(data.payment.client_secret) : '';
                    const num = data.order && data.order.number ? data.order.number : '';
                    window.location.href = '/orders/' + num + '/payment' + secret;
                } else if (res.status === 422 && data.errors) {
                    const firstField = Object.keys(data.errors)[0];
                    const firstMessage = firstField ? data.errors[firstField][0] : null;
                    this.checkoutError = firstMessage || data.message || 'Valideringsfeil i handlekurven.';
                } else {
                    this.checkoutError = data.error || data.message || 'Checkout feilet. Prøv igjen.';
                }
            } catch(e) {
                this.checkoutError = 'Nettverk feil: ' + e.message;
            } finally {
                this.isCheckoutLoading = false;
            }
        },
        removeItem(cartKey) { this.cart = this.cart.filter(i => i.cartKey !== cartKey); },
        clearCart() { this.cart = []; },
        openCartDrawer() { this.isCartDrawerOpen = true; document.body.style.overflow = 'hidden'; },
        closeCartDrawer() { this.isCartDrawerOpen = false; document.body.style.overflow = ''; },
        handleSwipe(endX) {
            if (this.touchStart === null) return;
            const delta = endX - this.touchStart;
            this.touchStart = null;
            if (Math.abs(delta) < 42) return;
            delta < 0 ? this.nextSlide() : this.prevSlide();
            this.restartSlider();
        },
        iconSvg(icon) {
            const icons = {
                bag: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M5 8h14l-1.3 11.3a2 2 0 0 1-2 1.7H8.3a2 2 0 0 1-2-1.7L5 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/><path d="M9 13h6"/></svg>',
                store: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-7h6v7"/><path d="M7 10h.01M17 10h.01"/></svg>',
                clock: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 6v6l4 2"/><path d="M19 12a7 7 0 1 1-2.05-4.95"/><path d="M19 5v5h-5"/></svg>',
                star: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg>',
                lock: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0 1 10 0v3"/><path d="M6 11h12v10H6z"/><path d="M12 15v2"/></svg>',
                gift: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 12v9H4v-9"/><path d="M2 7h20v5H2z"/><path d="M12 7v14"/><path d="M12 7H8.5A2.5 2.5 0 1 1 11 4.5C11 6 12 7 12 7Z"/><path d="M12 7h3.5A2.5 2.5 0 1 0 13 4.5C13 6 12 7 12 7Z"/></svg>',
                phone: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.7.6 2.5a2 2 0 0 1-.4 2.1L8 9.6a16 16 0 0 0 6.4 6.4l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.6.5 2.5.6A2 2 0 0 1 22 16.9Z"/></svg>',
                spark: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="m12 2 1.7 6.3L20 10l-6.3 1.7L12 18l-1.7-6.3L4 10l6.3-1.7L12 2Z"/><path d="m19 15 .8 2.8L22 19l-2.2.8L19 23l-.8-3.2L15 19l3.2-1.2L19 15Z"/></svg>',
            };
            return icons[icon] || icons.star;
        },
    };
};
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<style>
[x-cloak]{display:none!important}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;font-family:Inter,ui-sans-serif,system-ui,sans-serif}
.delivery-page{min-height:100vh;width:100%;overflow-x:hidden;background:#020713;color:#f8fafc}
.delivery-page a{text-decoration:none}
/* ── HERO ── */
.delivery-hero{position:relative;isolation:isolate;min-height:clamp(720px,78svh,820px);width:100%;overflow:hidden;background:#03070b}
.delivery-hero::before{content:"";position:absolute;inset:0 auto 0 0;z-index:1;width:min(760px,64vw);background:linear-gradient(90deg,rgba(2,6,23,.98) 0%,rgba(2,6,23,.92) 48%,rgba(2,6,23,.18) 100%);pointer-events:none}
.delivery-slide{position:absolute;inset:0;z-index:0;background-size:cover;background-position:center;transform:scale(1.01)}
.delivery-slide::after{content:"";position:absolute;inset:auto 0 0;height:34%;background:linear-gradient(180deg,transparent,#020713 94%)}
/* ── NAV ── */
.delivery-nav{position:relative;z-index:3;display:flex;align-items:center;justify-content:space-between;gap:24px;width:min(1760px,calc(100vw - 56px));margin:0 auto;padding-top:22px}
.delivery-brand{font-size:24px;font-weight:900;color:#fff;display:flex;align-items:center;gap:8px}
.delivery-nav__links{display:flex;align-items:center;gap:24px;color:#cbd5e1;font-size:13px;font-weight:800}
.delivery-nav__links a{color:#cbd5e1;transition:color .18s}
.delivery-nav__links a:hover,.delivery-nav__links a.active{color:#d9f99d}
.delivery-nav__actions{display:flex;align-items:center;gap:10px}
/* ── BUTTONS ── */
.delivery-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;border-radius:15px;border:1px solid rgba(148,163,184,.35);padding:11px 18px;color:#f8fafc;font-size:13px;font-weight:950;cursor:pointer;transition:transform .18s,border-color .18s,box-shadow .18s,color .18s;text-decoration:none;background:transparent}
.delivery-btn:hover{transform:translateY(-2px)}
.delivery-btn--primary{border-color:rgba(217,249,157,.88);background:linear-gradient(145deg,#e4ff68 0%,#a3e635 48%,#65a30d 100%);color:#07110a;box-shadow:0 14px 34px rgba(132,204,22,.34),inset 0 1px 0 rgba(255,255,255,.52)}
.delivery-btn--ghost{background:rgba(2,6,23,.42);backdrop-filter:blur(12px)}
.delivery-btn--soft{border-color:rgba(163,230,53,.48);background:rgba(132,204,22,.12);color:#d9f99d}
.delivery-btn--large{min-height:50px;padding:14px 22px;font-size:14px}
/* ── CART FAB ── */
.delivery-cart{position:relative;display:grid;width:42px;height:42px;place-items:center;border:1px solid rgba(163,230,53,.46);border-radius:999px;background:rgba(15,23,42,.58);box-shadow:inset 0 1px 0 rgba(255,255,255,.14),0 14px 24px rgba(2,6,23,.32)}
/* ── HERO COPY ── */
.delivery-hero__copy{position:relative;z-index:2;width:min(1760px,calc(100vw - 56px));margin:0 auto;padding-top:clamp(78px,9vw,130px);max-width:1760px}
.delivery-hero__copy > *{max-width:650px}
.delivery-eyebrow{display:inline-flex;width:auto;margin:0 0 17px;border:1px solid rgba(163,230,53,.42);border-radius:999px;background:rgba(132,204,22,.12);padding:7px 12px;color:#d9f99d;font-size:12px;font-weight:950;text-transform:uppercase}
.delivery-hero h1{margin:0;color:#fff;font-size:clamp(46px,5.8vw,88px);line-height:.95;font-weight:1000;letter-spacing:0;text-wrap:balance;text-shadow:0 18px 48px rgba(0,0,0,.46)}
.delivery-lead{margin:22px 0 0;color:#dbeafe;font-size:clamp(16px,1.35vw,20px);line-height:1.6;text-shadow:0 10px 28px rgba(0,0,0,.6)}
.delivery-hero-benefits{display:grid;gap:8px;margin:18px 0 0;padding:0;list-style:none}
.delivery-hero-benefits li{display:flex;align-items:center;gap:8px;color:#e2f8c0;font-size:14px;font-weight:800}
.delivery-hero-benefits li::before{content:"";width:10px;height:10px;border-radius:999px;background:#a3e635;box-shadow:0 0 12px rgba(163,230,53,.8)}
.delivery-cta-row{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}
/* ── SLIDER CONTROLS ── */
.delivery-slider-control{position:absolute;right:max(28px,calc((100vw - 1760px) / 2));bottom:20px;z-index:3;display:flex;align-items:center;gap:12px;color:#e2e8f0;font-weight:900}
.delivery-slider-control b{color:#bef264}
.delivery-slider-control button{width:44px;height:44px;border:1px solid rgba(163,230,53,.44);border-radius:999px;background:rgba(2,6,23,.48);color:#f8fafc;font-size:25px;line-height:1;backdrop-filter:blur(12px);cursor:pointer;transition:transform .18s,border-color .18s,box-shadow .18s}
.delivery-slider-control button:hover{transform:translateY(-2px);border-color:rgba(217,249,157,.85);box-shadow:0 14px 30px rgba(132,204,22,.22)}
.delivery-slider-dots{position:absolute;left:max(28px,calc((100vw - 1760px) / 2));bottom:28px;z-index:3;display:flex;gap:8px}
.delivery-slider-dots button{width:34px;height:4px;border:0;border-radius:999px;background:rgba(226,232,240,.32);cursor:pointer}
.delivery-slider-dots button.is-active{background:#bef264;box-shadow:0 0 18px rgba(132,204,22,.7)}
/* ── SHELL / LAYOUT ── */
.delivery-shell{width:min(1760px,calc(100vw - 56px));margin:0 auto;padding:0 0 34px}
/* ── SEGMENTS ── */
.delivery-segments{position:relative;z-index:5;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:-58px}
.delivery-segment{position:relative;min-height:200px;overflow:hidden;border:1px solid rgba(217,249,157,.24);border-radius:24px;background:#0f172a center top/cover no-repeat;color:#fff;cursor:pointer;text-align:left;box-shadow:0 26px 58px rgba(0,0,0,.34);transition:transform .22s,border-color .22s,box-shadow .22s}
.delivery-segment.segment-bulky{background-position:center 30%}
.delivery-segment:hover{transform:translateY(-4px)}
.delivery-segment.segment-products.is-active,.delivery-segment.segment-products:hover{border-color:#bef264;box-shadow:0 0 24px rgba(163,230,53,.45)}
.delivery-segment.segment-meals.is-active,.delivery-segment.segment-meals:hover{border-color:#f97316;box-shadow:0 0 24px rgba(249,115,22,.45)}
.delivery-segment.segment-bulky.is-active,.delivery-segment.segment-bulky:hover{border-color:#a855f7;box-shadow:0 0 24px rgba(168,85,247,.45)}
.delivery-segment::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(2,6,23,.05),rgba(2,6,23,.70))}
.delivery-segment span{position:absolute;left:22px;right:22px;bottom:20px;z-index:1}
.delivery-segment strong{display:block;font-size:24px;line-height:1.08;font-weight:1000;text-shadow:0 8px 22px rgba(0,0,0,.74)}
.delivery-segment.segment-products strong::after{content:"→";float:right;color:#bef264;font-size:22px;font-weight:900}
.delivery-segment.segment-meals strong::after{content:"→";float:right;color:#fdba74;font-size:22px;font-weight:900}
.delivery-segment.segment-bulky strong::after{content:"→";float:right;color:#c084fc;font-size:22px;font-weight:900}
.delivery-segment small{display:block;margin-top:7px;color:#ecfccb;font-size:13px;font-weight:800;text-shadow:0 6px 18px rgba(0,0,0,.72)}
/* ── SECTIONS ── */
.delivery-section{margin-top:28px}
.delivery-heading{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:16px}
.delivery-heading h2{margin:0;color:#fff;font-size:clamp(24px,2vw,34px);font-weight:1000}
.delivery-heading p{margin:5px 0 0;color:#a8b6c9;font-size:13px}
/* ── TABS ── */
.delivery-tabs{display:flex;flex-wrap:wrap;gap:8px}
.delivery-tab{border:1px solid rgba(148,163,184,.22);border-radius:999px;background:rgba(15,23,42,.72);color:#cbd5e1;padding:9px 14px;font-size:12px;font-weight:900;cursor:pointer}
.delivery-tab.is-active{border-color:rgba(190,242,100,.86);background:#a3e635;color:#07110a}
/* ── STATS & BENEFIT STRIP ── */
.delivery-stats,.delivery-benefit-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));overflow:hidden;border:1px solid rgba(148,163,184,.20);border-radius:26px;background:linear-gradient(180deg,rgba(4,11,20,.94),rgba(2,6,23,.86));box-shadow:inset 0 1px 0 rgba(255,255,255,.06),0 20px 46px rgba(0,0,0,.20)}
.delivery-stat,.delivery-benefit{display:flex;align-items:center;justify-content:center;gap:15px;min-height:92px;padding:18px 20px;border-right:1px solid rgba(148,163,184,.14)}
.delivery-stat:last-child,.delivery-benefit:last-child{border-right:0}
.delivery-icon{position:relative;display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;color:#a3e635}
.delivery-icon::before{content:"";position:absolute;inset:0;border:1px solid rgba(132,204,22,.50);border-radius:14px;background:radial-gradient(circle at 50% 34%,rgba(132,204,22,.18),rgba(132,204,22,.05));box-shadow:inset 0 0 18px rgba(132,204,22,.10),0 0 18px rgba(132,204,22,.10)}
.delivery-icon svg{position:relative;z-index:1;width:23px;height:23px;stroke-width:1.9}
.delivery-stat__body,.delivery-benefit__body{min-width:128px;max-width:190px;text-align:left}
.delivery-stat strong{display:block;color:#fff;font-size:24px;line-height:1;font-weight:1000}
.delivery-stat span span,.delivery-benefit span{display:block;margin-top:5px;color:#a5b4c7;font-size:12px;line-height:1.28}
.delivery-benefit strong{display:block;color:#fff;font-size:16px;line-height:1.1;font-weight:1000}
/* ── PRODUCTS ── */
.delivery-products{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:13px}
.delivery-product-card{position:relative;display:flex;min-height:320px;flex-direction:column;border:1px solid rgba(148,163,184,.24);border-radius:20px;background:linear-gradient(180deg,#172437,#0a1421);padding:10px;box-shadow:0 18px 40px rgba(0,0,0,.24);transition:transform .2s,border-color .2s,box-shadow .2s}
.delivery-product-card:hover{transform:translateY(-5px);border-color:rgba(163,230,53,.48);box-shadow:0 24px 48px rgba(0,0,0,.34),0 0 20px rgba(132,204,22,.12)}
.delivery-product-card__badge{position:absolute;top:11px;left:11px;z-index:1;border-radius:999px;background:#a3e635;color:#07110a;padding:4px 8px;font-size:11px;font-weight:950}
.delivery-product-card img{width:100%;aspect-ratio:1.28;object-fit:cover;border-radius:16px;background:#111827}
.delivery-product-card h3{margin:11px 0 0;color:#fff;font-size:16px;font-weight:950}
.delivery-product-card p{min-height:30px;margin:4px 0 0;color:#d0deef;font-size:12px}
.delivery-product-card__price{display:flex;align-items:baseline;gap:8px;margin:8px 0 12px}
.delivery-product-card__price strong{color:#bef264;font-size:17px}
.delivery-product-card__price span{color:#93a4bc;font-size:12px;text-decoration:line-through}
.delivery-product-card button{margin-top:auto;display:flex;justify-content:center;width:100%;border:0;border-radius:12px;background:linear-gradient(140deg,#bef264,#84cc16 56%,#65a30d);color:#07110a;padding:11px 12px;font-size:13px;font-weight:950;cursor:pointer;transition:opacity .18s}
.delivery-product-card button:hover{opacity:.88}
/* ── PROMOS ── */
.delivery-promos{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.delivery-promo{position:relative;min-height:182px;overflow:hidden;border:1px solid rgba(148,163,184,.24);border-radius:24px;background:#111827 center/cover no-repeat;box-shadow:0 18px 42px rgba(0,0,0,.32);cursor:pointer}
.delivery-promo::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(2,6,23,.10),rgba(2,6,23,.68))}
.delivery-promo span{position:absolute;left:16px;right:16px;bottom:15px;z-index:1;color:#fff;font-size:18px;font-weight:1000;text-shadow:0 8px 22px rgba(0,0,0,.78)}
.delivery-promo small{display:block;margin-top:5px;color:#d9f99d;font-size:12px;font-weight:850}
/* ── STORES MARQUEE ── */
.delivery-stores-marquee{position:relative;overflow:hidden;border:1px solid rgba(148,163,184,.18);border-radius:24px;background:linear-gradient(180deg,rgba(4,11,20,.90),rgba(2,6,23,.78));padding:14px 0}
.delivery-stores-track{display:flex;width:max-content;gap:12px;animation:deliveryMarquee 34s linear infinite}
.delivery-stores-marquee:hover .delivery-stores-track{animation-play-state:paused}
.delivery-store{display:grid;grid-template-columns:92px 1fr auto;align-items:center;gap:12px;width:330px;margin-left:12px;border:1px solid rgba(255,255,255,.10);border-radius:18px;background:rgba(15,23,42,.72);padding:12px;color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.05)}
.delivery-store__logo{display:grid;height:58px;place-items:center;overflow:hidden;border-radius:12px;background:rgba(255,255,255,.96)}
.delivery-store__logo img{max-width:82px;max-height:48px;object-fit:contain}
.delivery-store h3{margin:0;color:#fff;font-size:14px;font-weight:950}
.delivery-store p{margin:5px 0 0;color:#b3c5dd;font-size:12px}
.delivery-store a,.delivery-store button{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:0;border-radius:999px;background:#a3e635;color:#07110a;font-weight:1000;cursor:pointer;flex-shrink:0}
/* ── FOOTER ── */
.delivery-footer{display:grid;grid-template-columns:1.45fr repeat(4,minmax(0,1fr));gap:26px;margin-top:34px;border-top:1px solid rgba(148,163,184,.18);padding:28px 0 16px;color:#94a3b8}
.delivery-footer h3,.delivery-footer h4{margin:0 0 10px;color:#fff;font-size:14px;font-weight:950}
.delivery-footer p,.delivery-footer a{display:block;margin:0 0 8px;color:#94a3b8;font-size:12px;line-height:1.55}
.delivery-footer a:hover{color:#d9f99d}
.delivery-footer__brand img{width:136px;margin-bottom:12px;filter:brightness(0) invert(1)}
.delivery-footer__bottom{grid-column:1/-1;display:flex;flex-wrap:wrap;justify-content:space-between;gap:14px;border-top:1px solid rgba(148,163,184,.14);padding-top:16px;color:#64748b;font-size:11px}
/* ── FAB CART ── */
.delivery-fab-cart{position:fixed;right:20px;bottom:20px;z-index:70;display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(190,242,100,.8);border-radius:999px;background:linear-gradient(140deg,#bef264,#84cc16 56%,#65a30d);color:#07110a;padding:11px 14px;font-size:13px;font-weight:950;box-shadow:0 18px 34px rgba(0,0,0,.36);cursor:pointer}
.delivery-fab-cart span:last-child{display:inline-grid;min-width:20px;height:20px;place-items:center;border-radius:999px;background:#07110a;color:#d9f99d;font-size:11px;font-weight:900;padding:0 4px}
/* ── CART DRAWER ── */
.delivery-drawer-backdrop{position:fixed;inset:0;z-index:80;background:rgba(2,6,23,.68);backdrop-filter:blur(2px)}
.delivery-drawer{position:fixed;top:0;right:0;z-index:90;width:min(430px,96vw);height:100vh;display:grid;grid-template-rows:auto 1fr auto;border-left:1px solid rgba(148,163,184,.3);background:linear-gradient(180deg,#081225,#040a16);box-shadow:-24px 0 48px rgba(0,0,0,.48)}
.delivery-drawer__head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid rgba(148,163,184,.2)}
.delivery-drawer__head h3{margin:0;font-size:19px;font-weight:950;color:#f8fafc}
.delivery-drawer__close{display:grid;width:36px;height:36px;place-items:center;border:1px solid rgba(148,163,184,.36);border-radius:10px;background:rgba(15,23,42,.72);color:#e2e8f0;font-size:18px;cursor:pointer}
.delivery-drawer__body{overflow:auto;padding:12px 16px}
.delivery-drawer__empty{margin:18px 0;border:1px dashed rgba(148,163,184,.35);border-radius:14px;padding:18px;text-align:center;color:#cbd5e1;font-size:14px}
.delivery-drawer__foot{padding:12px 16px 16px;border-top:1px solid rgba(148,163,184,.2);background:rgba(2,6,23,.62)}
.delivery-cart-list{display:grid;gap:8px}
.delivery-cart-item{display:grid;grid-template-columns:56px 1fr auto;gap:10px;align-items:center;border:1px solid rgba(148,163,184,.2);border-radius:14px;padding:8px;background:rgba(2,6,23,.45)}
.delivery-cart-item img{width:56px;height:56px;object-fit:cover;border-radius:10px;background:#0b1320}
.delivery-cart-item h4{margin:0;font-size:13px;font-weight:900;color:#fff}
.delivery-cart-item p{margin:2px 0 0;font-size:12px;color:#bfd0e6}
.delivery-cart-qty{display:flex;align-items:center;gap:4px;margin-top:6px}
.delivery-cart-qty button{width:28px;height:28px;border:1px solid rgba(148,163,184,.35);border-radius:8px;background:#0f172a;color:#e2e8f0;font-weight:900;cursor:pointer}
.delivery-cart-qty span{min-width:22px;text-align:center;font-size:12px;color:#e2e8f0;font-weight:800}
.delivery-cart-item .remove-btn{border:1px solid rgba(251,113,133,.44);border-radius:8px;background:rgba(159,18,57,.24);color:#fecdd3;padding:5px 8px;font-size:11px;font-weight:800;cursor:pointer}
.delivery-cart-foot{margin-top:12px;border-top:1px solid rgba(148,163,184,.2);padding-top:12px;display:grid;gap:8px}
.delivery-cart-actions{display:flex;flex-wrap:wrap;gap:8px}
.delivery-cart-actions button,.delivery-cart-actions a{display:inline-flex;align-items:center;justify-content:center;min-height:40px;border-radius:10px;padding:8px 14px;font-size:13px;font-weight:900;text-decoration:none;cursor:pointer}
.delivery-cart-actions .clear-btn{border:1px solid rgba(148,163,184,.4);background:transparent;color:#e2e8f0}
.delivery-cart-actions .checkout-btn{border:1px solid rgba(190,242,100,.9);background:linear-gradient(145deg,#e4ff68,#84cc16);color:#07110a}
@keyframes deliveryMarquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
/* ── RESPONSIVE ── */
@media(max-width:1180px){
  .delivery-products{grid-template-columns:repeat(3,minmax(0,1fr))}
  .delivery-footer{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:820px){
  .delivery-nav,.delivery-hero__copy,.delivery-shell{width:min(100% - 28px,1760px)}
  .delivery-hero{min-height:680px}
  .delivery-hero::before{width:100%;background:linear-gradient(90deg,rgba(2,6,23,.96) 0%,rgba(2,6,23,.74) 56%,rgba(2,6,23,.20) 100%)}
  .delivery-nav__links,.delivery-btn--ghost,.delivery-nav__actions .delivery-btn--primary{display:none}
  .delivery-hero h1{font-size:clamp(36px,10.4vw,46px);line-height:1.02}
  .delivery-lead{font-size:14px;line-height:1.55}
  .delivery-segments{grid-template-columns:1fr;margin-top:-36px}
  .delivery-stats,.delivery-benefit-strip{grid-template-columns:repeat(2,minmax(0,1fr))}
  .delivery-stat:nth-child(2),.delivery-benefit:nth-child(2){border-right:0}
  .delivery-heading{align-items:flex-start;flex-direction:column}
  .delivery-products,.delivery-promos{grid-template-columns:1fr}
  .delivery-footer{grid-template-columns:1fr}
}
@media(max-width:480px){
  .delivery-hero{min-height:640px}
  .delivery-cta-row{flex-direction:column;align-items:stretch}
  .delivery-stats,.delivery-benefit-strip{grid-template-columns:1fr}
  .delivery-stat,.delivery-benefit{justify-content:flex-start;border-right:0;border-bottom:1px solid rgba(148,163,184,.14)}
  .delivery-stat:last-child,.delivery-benefit:last-child{border-bottom:0}
  .delivery-store{width:286px;grid-template-columns:74px 1fr auto}
  .delivery-fab-cart{right:12px;bottom:12px}
}
/* ── LOCALE SWITCHER ── */
.delivery-locale{display:flex;align-items:center;gap:4px}
.delivery-locale button{border:1px solid rgba(148,163,184,.28);border-radius:8px;background:transparent;color:#94a3b8;font-size:11px;font-weight:900;padding:5px 8px;cursor:pointer;transition:border-color .16s,color .16s,background .16s;letter-spacing:.04em}
.delivery-locale button:hover{border-color:rgba(163,230,53,.6);color:#d9f99d}
.delivery-locale button.is-active{border-color:rgba(163,230,53,.72);background:rgba(132,204,22,.14);color:#bef264}
/* ── SCROLL REVEAL ── */
.reveal{opacity:0;transform:translateY(22px);transition:opacity .56s cubic-bezier(.22,1,.36,1),transform .56s cubic-bezier(.22,1,.36,1)}
.reveal.is-visible{opacity:1;transform:none}
.reveal-left{opacity:0;transform:translateX(-18px);transition:opacity .52s cubic-bezier(.22,1,.36,1),transform .52s cubic-bezier(.22,1,.36,1)}
.reveal-left.is-visible{opacity:1;transform:none}
/* ── HERO slide ken-burns ── */
.delivery-slide{animation:slideKenBurns 9s ease-in-out infinite alternate}
@keyframes slideKenBurns{from{transform:scale(1.01)}to{transform:scale(1.06)}}
/* ── SEGMENT card pulse on active ── */
.delivery-segment.is-active::after{content:"";position:absolute;inset:0;border-radius:inherit;animation:segmentPulse 2.4s ease-in-out infinite;pointer-events:none}
@keyframes segmentPulse{0%,100%{box-shadow:0 0 0 0 rgba(163,230,53,.0)}50%{box-shadow:0 0 22px 4px rgba(163,230,53,.22)}}
</style>
</head>
<body>
@php
$page = [
    'default_segment' => 'products',
    'segments' => [
        'products' => [
            'key' => 'products',
            'label' => 'Products Delivery',
            'subtitle' => 'Groceries from Norwegian stores',
            'eyebrow' => 'BiKuBe Grocery',
            'description' => 'Dagligvarer, husholdningsprodukter og daglige essensielle varer med nøysom pakking og ordrestatus.',
            'cta_url' => route('public.orders.request', 'delivery-groceries'),
            'accent' => 'green',
            'category_image' => asset('images/bikube/delivery/category-products.jpg'),
            'slides' => [
                ['eyebrow'=>'BiKuBe Levering','title'=>'Ferske varer, pakket med omsorg','image'=>asset('images/bikube/delivery/segments/groceries/1.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Alt for uken i én bestilling','image'=>asset('images/bikube/delivery/segments/groceries/2.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Rask lokal levering','image'=>asset('images/bikube/delivery/segments/groceries/3.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Ferskvare alltid synlig','image'=>asset('images/bikube/delivery/segments/groceries/4.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Daglige varer, én kasse','image'=>asset('images/bikube/delivery/segments/groceries/5.jpg'),'active'=>true],
            ],
            'products' => $kassalGroceries ?: [],

            'promos' => [
                ['title'=>'Gratis levering','subtitle'=>'For første dagligvarebestilling','image'=>asset('images/bikube/delivery/promo-baner2.jpg')],
                ['title'=>'Sunn kurv','subtitle'=>'Grønnsaker, meieri og snacks','image'=>asset('images/bikube/delivery/segments/groceries/2.jpg')],
                ['title'=>'Familiens ukeshandel','subtitle'=>'Én bestilling for hele uken','image'=>asset('images/bikube/delivery/segments/groceries/5.jpg')],
            ],
            'stores' => $storeCards ?: [],

        ],
        'meals' => [
            'key' => 'meals',
            'label' => 'Ready Meals',
            'subtitle' => 'Hot food from restaurants',
            'eyebrow' => 'BiKuBe Mat',
            'description' => 'Varm mat, restaurantmåltider og takeaway. ETA bekreftes av dispatcher etter bestilling.',
            'cta_url' => route('public.orders.request', 'delivery-meals'),
            'accent' => 'amber',
            'category_image' => asset('images/bikube/delivery/category-meals.jpg'),
            'slides' => [
                ['eyebrow'=>'BiKuBe Levering','title'=>'Varm restaurantmat, levert','image'=>asset('images/bikube/delivery/segments/meals/1.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Middag uten ventetid','image'=>asset('images/bikube/delivery/segments/meals/2.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Lunsj, sushi, grill og bowls','image'=>asset('images/bikube/delivery/segments/meals/3.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Fersk fra partnerkjøkken','image'=>asset('images/bikube/delivery/segments/meals/4.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Levering','title'=>'Restaurantlevering i én kasse','image'=>asset('images/bikube/delivery/segments/meals/5.jpg'),'active'=>true],
            ],
            'products' => [
                ['title'=>'Laksebowl','subtitle'=>'Ferdig varm','price'=>'229 NOK','old_price'=>null,'badge'=>'Kokkens valg','image'=>asset('images/bikube/delivery/products-real/salmon-bowl.jpg')],
                ['title'=>'Sushisett','subtitle'=>'18 biter','price'=>'289 NOK','old_price'=>null,'badge'=>'Populær','image'=>asset('images/bikube/delivery/products-real/sushi-set.jpg')],
                ['title'=>'Pasta Carbonara','subtitle'=>'Porsjon','price'=>'189 NOK','old_price'=>null,'badge'=>'Varm','image'=>asset('images/bikube/delivery/products-real/pasta.jpg')],
                ['title'=>'Kyllinggrill','subtitle'=>'Restaurantmåltid','price'=>'249 NOK','old_price'=>null,'badge'=>'Hit','image'=>asset('images/bikube/delivery/products-real/grill.jpg')],
                ['title'=>'Tom Yum Suppe','subtitle'=>'500 ml','price'=>'169 NOK','old_price'=>null,'badge'=>'Ny','image'=>asset('images/bikube/delivery/products-real/sushi-set.jpg')],
                ['title'=>'Burger Combo','subtitle'=>'Menyvalg','price'=>'199 NOK','old_price'=>null,'badge'=>'Rask','image'=>asset('images/bikube/delivery/products-real/grill.jpg')],
            ],
            'promos' => [
                ['title'=>'Middag i kveld','subtitle'=>'Ferdigmat og restaurantmat','image'=>asset('images/bikube/delivery/segments/meals/1.jpg')],
                ['title'=>'Kokkens utvalg','subtitle'=>'Utvalgte varme retter i nærheten','image'=>asset('images/bikube/delivery/segments/meals/3.jpg')],
                ['title'=>'Rask lunsj','subtitle'=>'Send bestilling — dispatcher bekrefter ETA','image'=>asset('images/bikube/delivery/segments/meals/4.jpg')],
            ],
            'stores' => [
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/meals/1.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/meals/2.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/meals/3.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/meals/4.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/meals/5.jpg'),'label'=>'Confirm pickup in order form'],
            ],
        ],
        'bulky' => [
            'key' => 'bulky',
            'label' => 'Bulky Delivery',
            'subtitle' => 'Large goods and home items',
            'eyebrow' => 'BiKuBe Cargo',
            'description' => 'Møbler, hvitevarer og store gjenstander med håndtering, planlagte slots og kundebekreftelse.',
            'cta_url' => route('public.orders.request', 'delivery-bulky'),
            'accent' => 'violet',
            'category_image' => asset('images/bikube/delivery/category-bulky.jpg'),
            'slides' => [
                ['eyebrow'=>'BiKuBe Cargo','title'=>'Storlevering av hjemmeartikler','image'=>asset('images/bikube/delivery/segments/bulky/1.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Cargo','title'=>'To-person innbæringshjelp','image'=>asset('images/bikube/delivery/segments/bulky/2.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Cargo','title'=>'Hvitevarer, bokser og møbler','image'=>asset('images/bikube/delivery/segments/bulky/3.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Cargo','title'=>'Planlagte slots for tunge bestillinger','image'=>asset('images/bikube/delivery/segments/bulky/4.jpg'),'active'=>true],
                ['eyebrow'=>'BiKuBe Cargo','title'=>'Hjemmelogistikk i én kasse','image'=>asset('images/bikube/delivery/segments/bulky/5.jpg'),'active'=>true],
            ],
            'products' => [
                ['title'=>'Sofalevering','subtitle'=>'2-persons team','price'=>'690 NOK','old_price'=>null,'badge'=>'Stor','image'=>asset('images/bikube/delivery/products-real/sofa.jpg')],
                ['title'=>'Vaskemaskin','subtitle'=>'Løft + installasjon','price'=>'790 NOK','old_price'=>null,'badge'=>'Service','image'=>asset('images/bikube/delivery/products-real/washer.jpg')],
                ['title'=>'Sengeramme','subtitle'=>'Med innbæring','price'=>'620 NOK','old_price'=>null,'badge'=>'Hjem','image'=>asset('images/bikube/delivery/products-real/home-boxes.jpg')],
                ['title'=>'TV 65"','subtitle'=>'Skjømmsom håndtering','price'=>'540 NOK','old_price'=>null,'badge'=>'Omsorg','image'=>asset('images/bikube/delivery/products-real/washer.jpg')],
                ['title'=>'Flyttebokser','subtitle'=>'Bulktransport','price'=>'460 NOK','old_price'=>null,'badge'=>'Flytt','image'=>asset('images/bikube/delivery/products-real/home-boxes.jpg')],
                ['title'=>'Kontorstol','subtitle'=>'Montert henting','price'=>'390 NOK','old_price'=>null,'badge'=>'Express','image'=>asset('images/bikube/delivery/products-real/sofa.jpg')],
            ],
            'promos' => [
                ['title'=>'Hjemmeomsorg','subtitle'=>'Store varer og bulksupport','image'=>asset('images/bikube/delivery/segments/bulky/1.jpg')],
                ['title'=>'Hvitvare-rute','subtitle'=>'Innbæring og oppsettbestilling','image'=>asset('images/bikube/delivery/segments/bulky/3.jpg')],
                ['title'=>'Kontorflytt','subtitle'=>'Bokser, skrivebord og utstyr','image'=>asset('images/bikube/delivery/segments/bulky/5.jpg')],
            ],
            'stores' => [
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/bulky/1.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/bulky/2.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/bulky/3.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/bulky/4.jpg'),'label'=>'Confirm pickup in order form'],
                ['name'=>'Partner setup','logo'=>asset('images/bikube/delivery/segments/bulky/6.jpg'),'label'=>'Confirm pickup in order form'],
            ],
        ],
    ],
    'stats' => [
        ['value'=>'Pilot','label'=>'Narvik og Ballangen','icon'=>'bag'],
        ['value'=>'Partner setup','label'=>'Butikker tilknyttes','icon'=>'store'],
        ['value'=>'ETA etter bekreftelse','label'=>'Dispatcher bekrefter tid','icon'=>'clock'],
        ['value'=>'Rating after launch','label'=>'Kvalitetsvurdering','icon'=>'star'],
    ],
    'benefits' => [
        ['title'=>'Secure payment','subtitle'=>'Payment coming soon','icon'=>'lock'],
        ['title'=>'Careful packing','subtitle'=>'Freshness preserved','icon'=>'gift'],
        ['title'=>'Support 24/7','subtitle'=>'Always online','icon'=>'phone'],
        ['title'=>'Bonuses and offers','subtitle'=>'Useful promotions','icon'=>'spark'],
    ],
];
// Overlay DB-published content when available; static array is the fallback.
if (!empty($builderPageData) && ($builderPageData['_source'] ?? '') === 'db') {
    $page = app(\App\Services\PublicSite\DeliveryPageAssembler::class)->assemble($builderPageData, $page);
}
@endphp

<script>window.__deliveryPage = {!! json_encode($page, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};</script>
<section class="delivery-page"
    x-data="deliveryCommercePage(window.__deliveryPage)"
    x-init="init()"
    @keydown.escape.window="closeCartDrawer()">

    {{-- ── HERO SLIDER ── --}}
    <section class="delivery-hero"
        @mouseenter="pauseSlider()"
        @mouseleave="resumeSlider()"
        @touchstart.passive="touchStart = $event.changedTouches[0].clientX"
        @touchend.passive="handleSwipe($event.changedTouches[0].clientX)">

        <template x-for="(slide, i) in currentSlides" :key="`${activeSegment}-${i}`">
            <article
                x-show="activeSlide === i"
                x-transition.opacity.duration.500ms
                class="delivery-slide"
                :style="`background-image: linear-gradient(90deg, rgba(2,6,23,.96) 0%, rgba(2,6,23,.80) 30%, rgba(2,6,23,.12) 58%, rgba(2,6,23,.06) 100%), url('${slide.image}')`"
            ></article>
        </template>

        <header class="delivery-nav">
            <a href="{{ route('public.categories.delivery') }}" class="delivery-brand" aria-label="BiKuBe Delivery">
                <svg fill="none" stroke="#84cc16" stroke-width="2" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M5 8h14l-1.3 11.3a2 2 0 0 1-2 1.7H8.3a2 2 0 0 1-2-1.7L5 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
                <span>BiKuBe <span style="color:#84cc16">Delivery</span></span>
            </a>
            <nav class="delivery-nav__links" aria-label="Delivery sections">
                <a class="active" href="#" style="display:inline-flex;align-items:center;gap:6px;color:#84cc16">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M12 2C8.7 2 6 4.7 6 8c0 5 6 13 6 13s6-8 6-13c0-3.3-2.7-6-6-6Z"/><circle cx="12" cy="8" r="2"/></svg> Narvik
                </a>
                <a href="#popular-products" @click.prevent="setSegment('products')">{{ __('bikube.delivery.nav_products') }}</a>
                <a href="#popular-products" @click.prevent="setSegment('meals')">{{ __('bikube.delivery.nav_meals') }}</a>
                <a href="#popular-products" @click.prevent="setSegment('bulky')">{{ __('bikube.delivery.nav_bulky') }}</a>
                <a href="#delivery-support">{{ __('bikube.delivery.nav_support') }}</a>
            </nav>
            <div class="delivery-nav__actions">
                <form method="POST" action="{{ route('locale.update') }}" class="delivery-locale" aria-label="{{ __('bikube.delivery.locale_label') }}">
                    @csrf
                    @foreach(['nb' => 'NO', 'en' => 'EN', 'uk' => 'UA', 'ru' => 'RU'] as $loc => $lbl)
                        <button type="submit" name="locale" value="{{ $loc }}"
                            class="{{ app()->getLocale() === $loc ? 'is-active' : '' }}"
                            aria-label="{{ $loc }}">{{ $lbl }}</button>
                    @endforeach
                </form>
                @auth
                    <a class="delivery-btn delivery-btn--ghost" href="{{ route('account.dashboard') }}">{{ __('bikube.delivery.nav_account') }}</a>
                @else
                    <a class="delivery-btn delivery-btn--ghost" href="{{ route('login') }}">{{ __('bikube.delivery.nav_login') }}</a>
                @endauth
                <a class="delivery-btn delivery-btn--primary" href="{{ route('public.workers.apply') }}">{{ __('bikube.delivery.nav_become_driver') }}</a>
            </div>
        </header>

        <div class="delivery-hero__copy">
            <p class="delivery-eyebrow" x-text="currentSlide.eyebrow || activeSegmentData.eyebrow"></p>
            <h1>{{ __('bikube.delivery.hero_title_line1') }}<br>{{ __('bikube.delivery.hero_title_line2') }}</h1>
            <p class="delivery-lead">{{ __('bikube.delivery.hero_lead') }}</p>
            <ul class="delivery-hero-benefits">
                <li>{{ __('bikube.delivery.hero_bullet_1') }}</li>
                <li>{{ __('bikube.delivery.hero_bullet_2') }}</li>
                <li>{{ __('bikube.delivery.hero_bullet_3') }}</li>
            </ul>
            <div class="delivery-cta-row">
                <button type="button" class="delivery-btn delivery-btn--primary delivery-btn--large"
                    @click="goToOrder('delivery-groceries')">{{ __('bikube.delivery.cta_order') }}</button>
                <a class="delivery-btn delivery-btn--soft delivery-btn--large"
                    href="#popular-products">{{ __('bikube.delivery.cta_browse') }}</a>
            </div>
        </div>

        <div class="delivery-slider-control">
            <button type="button" @click="prevSlide()" aria-label="Forrige slide">&lsaquo;</button>
            <span><b x-text="String(activeSlide + 1).padStart(2,'0')"></b> / <span x-text="String(currentSlides.length||1).padStart(2,'0')"></span></span>
            <button type="button" @click="nextSlide()" aria-label="Neste slide">&rsaquo;</button>
        </div>
        <div class="delivery-slider-dots" aria-label="Slides">
            <template x-for="(slide, i) in currentSlides" :key="`dot-${activeSegment}-${i}`">
                <button type="button" @click="setSlide(i)"
                    :class="{'is-active': activeSlide === i}"
                    :aria-label="`Slide ${i + 1}`"></button>
            </template>
        </div>
    </section>

    <main class="delivery-shell">

        {{-- ── SEGMENTS ── --}}
        <section class="delivery-segments" aria-label="Delivery segments">
            <template x-for="segment in segmentList" :key="segment.key">
                <button type="button" class="delivery-segment"
                    :class="{
                        'is-active': activeSegment === segment.key,
                        'segment-products': segment.key === 'products',
                        'segment-meals': segment.key === 'meals',
                        'segment-bulky': segment.key === 'bulky'
                    }"
                    :style="`background-image: url('${segment.category_image || currentSlide.image}')`"
                    @click="setSegment(segment.key); document.getElementById('popular-products').scrollIntoView({behavior:'smooth'})">
                    <span>
                        <strong x-text="segment.label"></strong>
                        <small x-text="segment.subtitle"></small>
                    </span>
                </button>
            </template>
        </section>

        {{-- ── STATS ── --}}
        <section class="delivery-section delivery-stats">
            <template x-for="stat in page.stats || []" :key="stat.label">
                <div class="delivery-stat">
                    <span class="delivery-icon" x-html="iconSvg(stat.icon)"></span>
                    <span class="delivery-stat__body">
                        <strong x-text="stat.value"></strong>
                        <span x-text="stat.label"></span>
                    </span>
                </div>
            </template>
        </section>

        {{-- ── PRODUCTS ── --}}
        <section id="popular-products" class="delivery-section reveal is-visible">
            <div class="delivery-heading">
                <div>
                    <h2 x-text="activeSegment === 'meals' ? '{{ __('bikube.delivery.section_popular_meals') }}' : (activeSegment === 'bulky' ? '{{ __('bikube.delivery.section_popular_bulky') }}' : '{{ __('bikube.delivery.section_popular_products') }}')"></h2>
                    <p x-text="activeSegmentData.description"></p>
                </div>
                <div class="delivery-tabs">
                    <template x-for="segment in segmentList" :key="`tab-${segment.key}`">
                        <button type="button" class="delivery-tab"
                            :class="{'is-active': activeSegment === segment.key}"
                            @click="setSegment(segment.key)"
                            x-text="segment.label"></button>
                    </template>
                </div>
            </div>
            {{-- E1: search bar — uiverse Lakshay-art/curvy-earwig-22 adapted --}}
            <div x-show="activeSegment === 'products'" style="margin-bottom:1.5rem">
                <style>
                .bk-poda{display:flex;align-items:center;justify-content:flex-start;position:relative;width:100%;max-width:540px}
                .bk-poda .bk-white,.bk-poda .bk-border,.bk-poda .bk-darkBorderBg,.bk-poda .bk-glow{max-height:70px;width:100%;max-width:100%;height:100%;position:absolute;overflow:hidden;z-index:0;border-radius:12px;filter:blur(3px)}
                .bk-poda .bk-glow{overflow:hidden;filter:blur(30px);opacity:.4;max-height:130px}
                .bk-poda .bk-glow::before{content:"";z-index:-2;top:50%;left:50%;transform:translate(-50%,-50%) rotate(60deg);position:absolute;width:999px;height:999px;background-repeat:no-repeat;background-image:conic-gradient(#000,#402fb5 5%,#000 38%,#000 50%,#cf30aa 60%,#000 87%);transition:all 2s}
                .bk-poda .bk-darkBorderBg::before{content:"";z-index:-2;top:50%;left:50%;transform:translate(-50%,-50%) rotate(82deg);position:absolute;width:600px;height:600px;background-repeat:no-repeat;background-image:conic-gradient(rgba(0,0,0,0),#18116a,rgba(0,0,0,0) 10%,rgba(0,0,0,0) 50%,#6e1b60,rgba(0,0,0,0) 60%);transition:all 2s}
                .bk-poda .bk-white{max-height:63px;border-radius:10px;filter:blur(2px)}
                .bk-poda .bk-white::before{content:"";z-index:-2;top:50%;left:50%;transform:translate(-50%,-50%) rotate(83deg);position:absolute;width:600px;height:600px;background-repeat:no-repeat;filter:brightness(1.4);background-image:conic-gradient(rgba(0,0,0,0) 0%,#a099d8,rgba(0,0,0,0) 8%,rgba(0,0,0,0) 50%,#dfa2da,rgba(0,0,0,0) 58%);transition:all 2s}
                .bk-poda .bk-border{max-height:59px;border-radius:11px;filter:blur(0.5px)}
                .bk-poda .bk-border::before{content:"";z-index:-2;top:50%;left:50%;transform:translate(-50%,-50%) rotate(70deg);position:absolute;width:600px;height:600px;filter:brightness(1.3);background-repeat:no-repeat;background-image:conic-gradient(#1c191c,#402fb5 5%,#1c191c 14%,#1c191c 50%,#cf30aa 60%,#1c191c 64%);transition:all 2s}
                .bk-poda:hover .bk-darkBorderBg::before{transform:translate(-50%,-50%) rotate(-98deg)}
                .bk-poda:hover .bk-glow::before{transform:translate(-50%,-50%) rotate(-120deg)}
                .bk-poda:hover .bk-white::before{transform:translate(-50%,-50%) rotate(-97deg)}
                .bk-poda:hover .bk-border::before{transform:translate(-50%,-50%) rotate(-110deg)}
                .bk-poda:focus-within .bk-darkBorderBg::before{transform:translate(-50%,-50%) rotate(442deg);transition:all 4s}
                .bk-poda:focus-within .bk-glow::before{transform:translate(-50%,-50%) rotate(420deg);transition:all 4s}
                .bk-poda:focus-within .bk-white::before{transform:translate(-50%,-50%) rotate(443deg);transition:all 4s}
                .bk-poda:focus-within .bk-border::before{transform:translate(-50%,-50%) rotate(430deg);transition:all 4s}
                .bk-main{position:relative;z-index:1;width:100%}
                .bk-input{background-color:#010201;border:none;width:100%;height:56px;border-radius:10px;color:#fff;padding-inline:56px 52px;font-size:1rem;box-sizing:border-box}
                .bk-input::placeholder{color:#c0b9c0}
                .bk-input:focus{outline:none}
                .bk-input-mask{pointer-events:none;width:100px;height:20px;position:absolute;background:linear-gradient(90deg,transparent,black);top:18px;left:56px}
                .bk-main:focus-within .bk-input-mask{display:none}
                .bk-pink-mask{pointer-events:none;width:30px;height:20px;position:absolute;background:#cf30aa;top:10px;left:5px;filter:blur(20px);opacity:.8;transition:all 2s}
                .bk-main:hover .bk-pink-mask{opacity:0}
                .bk-search-icon{position:absolute;left:16px;top:14px;pointer-events:none;z-index:2}
                .bk-filter-area{position:absolute;top:7px;right:7px;z-index:2;display:flex;align-items:center;justify-content:center}
                .bk-filter-border{height:42px;width:40px;position:absolute;overflow:hidden;top:7px;right:7px;border-radius:10px;pointer-events:none}
                .bk-filter-border::before{content:"";top:50%;left:50%;transform:translate(-50%,-50%) rotate(90deg);position:absolute;width:600px;height:600px;background-repeat:no-repeat;filter:brightness(1.35);background-image:conic-gradient(rgba(0,0,0,0),#3d3a4f,rgba(0,0,0,0) 50%,rgba(0,0,0,0) 50%,#3d3a4f,rgba(0,0,0,0) 100%);animation:bkRotate 4s linear infinite}
                .bk-filter-icon{display:flex;align-items:center;justify-content:center;max-height:40px;max-width:38px;height:40px;width:38px;border-radius:10px;background:linear-gradient(180deg,#161329,black,#1d1b4b);border:1px solid transparent;cursor:pointer;position:relative;z-index:2;background-clip:padding-box}
                .bk-clear-btn{position:absolute;right:54px;top:50%;transform:translateY(-50%);background:transparent;border:none;color:#64748b;cursor:pointer;font-size:.9rem;padding:4px 6px;z-index:3;line-height:1;transition:color .15s}
                .bk-clear-btn:hover{color:#f8fafc}
                .bk-meta{min-height:1.3rem;margin:.35rem 0 0;font-size:.75rem;display:flex;align-items:center;gap:.4rem}
                .bk-loading{color:#a099d8;display:flex;align-items:center;gap:.35rem}
                .bk-loading::before{content:'';width:10px;height:10px;border:2px solid rgba(160,153,216,.25);border-top-color:#a099d8;border-radius:50%;animation:bkSpin .7s linear infinite;display:inline-block}
                .bk-err{color:#f87171}.bk-empty{color:#4b6a8a}
                @keyframes bkRotate{100%{transform:translate(-50%,-50%) rotate(450deg)}}
                @keyframes bkSpin{to{transform:rotate(360deg)}}
                </style>

                <div class="bk-poda">
                    <div class="bk-glow"></div>
                    <div class="bk-darkBorderBg"></div>
                    <div class="bk-darkBorderBg"></div>
                    <div class="bk-darkBorderBg"></div>
                    <div class="bk-white"></div>
                    <div class="bk-border"></div>

                    <div class="bk-main">
                        <input class="bk-input"
                               type="text"
                               placeholder="Søk i katalog: melk, brød, laks..."
                               aria-label="Søk produkt"
                               autocomplete="off"
                               spellcheck="false"
                               x-model="searchQuery"
                               @input.debounce.450ms="searchProducts()"
                               @keydown.enter.prevent="searchProducts()">

                        <div class="bk-input-mask"></div>
                        <div class="bk-pink-mask"></div>

                        {{-- clear button --}}
                        <button type="button" class="bk-clear-btn"
                                x-show="searchQuery"
                                @click="clearSearch()"
                                aria-label="Tøm søk">✕</button>

                        {{-- search icon left --}}
                        <div class="bk-search-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                 viewBox="0 0 24 24" stroke-width="2" stroke-linejoin="round"
                                 stroke-linecap="round" fill="none">
                                <circle stroke="url(#bkSearchG)" r="8" cy="11" cx="11"/>
                                <line stroke="url(#bkSearchL)" y2="16.65" y1="22" x2="16.65" x1="22"/>
                                <defs>
                                    <linearGradient gradientTransform="rotate(50)" id="bkSearchG">
                                        <stop stop-color="#f8e7f8" offset="0%"/>
                                        <stop stop-color="#b6a9b7" offset="50%"/>
                                    </linearGradient>
                                    <linearGradient id="bkSearchL">
                                        <stop stop-color="#b6a9b7" offset="0%"/>
                                        <stop stop-color="#837484" offset="50%"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>

                        {{-- filter icon right --}}
                        <div class="bk-filter-border"></div>
                        <div class="bk-filter-area">
                            <div class="bk-filter-icon">
                                <svg preserveAspectRatio="none" height="27" width="27"
                                     viewBox="4.8 4.56 14.832 15.408" fill="none">
                                    <path d="M8.16 6.65002H15.83C16.47 6.65002 16.99 7.17002 16.99 7.81002V9.09002C16.99 9.56002 16.7 10.14 16.41 10.43L13.91 12.64C13.56 12.93 13.33 13.51 13.33 13.98V16.48C13.33 16.83 13.1 17.29 12.81 17.47L12 17.98C11.24 18.45 10.2 17.92 10.2 16.99V13.91C10.2 13.5 9.97 12.98 9.73 12.69L7.52 10.36C7.23 10.08 7 9.55002 7 9.20002V7.87002C7 7.17002 7.52 6.65002 8.16 6.65002Z"
                                          stroke="#d6d6e6" stroke-width="1" stroke-miterlimit="10"
                                          stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bk-meta">
                    <span class="bk-loading" x-show="searchLoading">Søker...</span>
                    <span class="bk-err" x-show="searchError && !searchLoading" x-text="searchError"></span>
                    <span class="bk-empty"
                          x-show="searchQuery.length >= 2 && !searchLoading && !searchError && searchResults.length === 0">
                        Ingen treff for &ldquo;<span x-text="searchQuery"></span>&rdquo;
                    </span>
                </div>
            </div>

            <div class="delivery-products">
                <template x-for="product in displayProducts" :key="(product.ean || product.id || product.title || '') + activeSegment">
                    <article class="delivery-product-card">
                        <span class="delivery-product-card__badge" x-show="product.badge" x-text="product.badge"></span>
                        <template x-if="product.image">
                            <img :src="product.image" :alt="product.title" loading="lazy"
                                 style="width:100%;aspect-ratio:1.28;object-fit:cover;border-radius:16px;background:#111827"
                                 onerror="this.parentNode.style.display='none'">
                        </template>
                        <template x-if="!product.image">
                            <div style="width:100%;aspect-ratio:1.28;background:linear-gradient(135deg,#0f172a,#1e293b);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:2.2rem">🛒</div>
                        </template>
                        <h3 x-text="product.title" style="font-size:.92rem"></h3>
                        <p x-text="product.subtitle"></p>
                        <div class="delivery-product-card__price">
                            <strong x-text="product.price"></strong>
                            <span x-show="product.old_price" x-text="product.old_price"></span>
                        </div>
                        <button type="button" @click="addToCart(product)" x-show="product.price">+ Legg i kurv</button>
                        <p x-show="!product.price" style="font-size:.7rem;color:#64748b;text-align:center;margin-top:auto">Pris mangler</p>
                    </article>
                </template>
            </div>
        </section>

        {{-- ── PROMOS ── --}}
        <section class="delivery-section delivery-promos reveal is-visible">
            <template x-for="promo in activePromos" :key="promo.title">
                <div class="delivery-promo"
                    :style="`background-image: url('${promo.image}')`"
                    @click="goToOrder(resolveScenario(activeSegment))">
                    <span>
                        <span x-text="promo.title"></span>
                        <small x-text="promo.subtitle"></small>
                    </span>
                </div>
            </template>
        </section>

        {{-- ── STORES ── --}}
        <section id="stores-and-partners" class="delivery-section reveal is-visible">
            <div class="delivery-heading">
                <div>
                    <h2>{{ __('bikube.delivery.section_stores') }}</h2>
                    <p x-text="activeSegment === 'meals' ? '{{ __('bikube.delivery.stores_desc_meals') }}' : (activeSegment === 'bulky' ? '{{ __('bikube.delivery.stores_desc_bulky') }}' : '{{ __('bikube.delivery.stores_desc_products') }}')"></p>
                </div>
                <button type="button" class="delivery-btn delivery-btn--soft"
                    @click="goToOrder(resolveScenario(activeSegment))">{{ __('bikube.delivery.stores_open_btn') }}</button>
            </div>
            <div class="delivery-stores-marquee">
                <div class="delivery-stores-track">
                    <template x-for="(store, idx) in marqueeStores" :key="`${store.name}-${idx}`">
                        <article class="delivery-store">
                            <span class="delivery-store__logo"><img :src="store.logo" :alt="store.name" loading="lazy"></span>
                            <span>
                                <h3 x-text="store.name"></h3>
                                <p x-text="store.label || 'Pilot setup · confirm pickup in request'"></p>
                            </span>
                            <button type="button" @click="goToOrder(resolveScenario(activeSegment))" aria-label="Åpne">→</button>
                        </article>
                    </template>
                </div>
            </div>
        </section>

        {{-- ── BENEFIT STRIP ── --}}
        <section id="delivery-support" class="delivery-section delivery-benefit-strip">
            <template x-for="benefit in page.benefits || []" :key="benefit.title">
                <div class="delivery-benefit">
                    <span class="delivery-icon" x-html="iconSvg(benefit.icon)"></span>
                    <span class="delivery-benefit__body">
                        <strong x-text="benefit.title"></strong>
                        <span x-text="benefit.subtitle"></span>
                    </span>
                </div>
            </template>
        </section>

        {{-- ── FOOTER ── --}}
        <footer class="delivery-footer">
            <div class="delivery-footer__brand">
                <img src="{{ asset('images/bikube/delivery/logo-delivery.svg') }}" alt="BiKuBe Delivery">
                <p>{{ __('bikube.delivery.footer_tagline') }}</p>
            </div>
            <div>
                <h4>{{ __('bikube.delivery.footer_services') }}</h4>
                <a href="#" @click.prevent="setSegment('products')">{{ __('bikube.delivery.nav_products') }}</a>
                <a href="#" @click.prevent="setSegment('meals')">{{ __('bikube.delivery.nav_meals') }}</a>
                <a href="#" @click.prevent="setSegment('bulky')">{{ __('bikube.delivery.nav_bulky') }}</a>
            </div>
            <div>
                <h4>{{ __('bikube.delivery.footer_customers') }}</h4>
                <a href="{{ route('account.dashboard') }}">{{ __('bikube.delivery.footer_my_account') }}</a>
                <a href="{{ route('account.orders.index') }}">{{ __('bikube.delivery.footer_my_orders') }}</a>
                <a href="{{ route('account.support.index') }}">{{ __('bikube.delivery.footer_support_link') }}</a>
            </div>
            <div>
                <h4>{{ __('bikube.delivery.footer_become_driver') }}</h4>
                <a href="{{ route('public.workers.apply') }}">{{ __('bikube.delivery.footer_apply') }}</a>
                <a href="{{ route('worker.dashboard') }}">{{ __('bikube.delivery.footer_worker_portal') }}</a>
            </div>
            <div>
                <h4>{{ __('bikube.delivery.footer_support_title') }}</h4>
                <p>{{ __('bikube.delivery.footer_support_desc') }}</p>
                <a href="mailto:support@bikube.no">support@bikube.no</a>
            </div>
            <div class="delivery-footer__bottom">
                <span>© {{ date('Y') }} {{ __('bikube.delivery.footer_copyright') }}</span>
                <span>Vilkår · Personvern · Driftstatus</span>
            </div>
        </footer>
    </main>

    {{-- ── FAB CART ── --}}
    <button type="button" class="delivery-fab-cart" @click="openCartDrawer()" aria-label="{{ __('bikube.delivery.cart_title') }}">
        <span>{{ __('bikube.delivery.cart_title') }}</span>
        <span x-text="cartCount"></span>
    </button>

    {{-- ── CART DRAWER ── --}}
    <template x-if="isCartDrawerOpen">
        <div class="delivery-drawer-backdrop" @click="closeCartDrawer()"></div>
    </template>
    <aside class="delivery-drawer" x-show="isCartDrawerOpen" x-transition.opacity.duration.180ms>
        <header class="delivery-drawer__head">
            <h3>{{ __('bikube.delivery.cart_title') }} <span x-text="`(${cartCount})`"></span></h3>
            <button type="button" class="delivery-drawer__close" @click="closeCartDrawer()">×</button>
        </header>
        <div class="delivery-drawer__body">
            <template x-if="cart.length === 0">
                <div class="delivery-drawer__empty">{{ __('bikube.delivery.cart_empty') }}</div>
            </template>
            <div class="delivery-cart-list" x-show="cart.length > 0">
                <template x-for="item in cart" :key="item.cartKey">
                    <article class="delivery-cart-item">
                        <img :src="item.image" :alt="item.name">
                        <div>
                            <h4 x-text="item.name"></h4>
                            <p x-text="item.price"></p>
                            <div class="delivery-cart-qty">
                                <button type="button" @click="changeQty(item.cartKey, -1)">-</button>
                                <span x-text="item.qty"></span>
                                <button type="button" @click="changeQty(item.cartKey, 1)">+</button>
                            </div>
                        </div>
                        <button type="button" class="remove-btn" @click="removeItem(item.cartKey)">{{ __('bikube.delivery.cart_remove') }}</button>
                    </article>
                </template>
            </div>
        </div>
        <footer class="delivery-drawer__foot">
            <div class="delivery-cart-foot">
                <div style="display:grid;gap:8px;margin:0 0 12px">
                    <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                        Kontakt navn
                        <input x-model="customerName" type="text" autocomplete="name" placeholder="Navn" style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                    </label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                        <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                            E-post
                            <input x-model="customerEmail" type="email" autocomplete="email" placeholder="navn@example.no" style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                        </label>
                        <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                            Telefon
                            <input x-model="customerPhone" type="tel" autocomplete="tel" placeholder="+47 ..." style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                        </label>
                    </div>
                    <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                        Leveringsadresse
                        <input x-model="deliveryAddress" type="text" autocomplete="street-address" placeholder="Gate, nummer, Narvik/Ballangen" style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                    </label>
                    <label style="display:flex;gap:8px;align-items:center;font-size:12px;color:#cbd5e1;font-weight:800">
                        <input type="checkbox" :checked="deliveryFor === 'other'" @change="deliveryFor = $event.target.checked ? 'other' : 'self'">
                        Deliver to another person / another address
                    </label>
                    <div x-show="deliveryFor === 'other'" style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                        <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                            Mottaker navn
                            <input x-model="recipientName" type="text" placeholder="Mottaker" style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                        </label>
                        <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                            Mottaker telefon
                            <input x-model="recipientPhone" type="tel" placeholder="+47 ..." style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px">
                        </label>
                    </div>
                    <label style="display:grid;gap:4px;font-size:12px;color:#cbd5e1;font-weight:800">
                        Leveringsnotat
                        <textarea x-model="deliveryNotes" rows="2" placeholder="Etasje, dørkode, ring før levering..." style="width:100%;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:#07151f;color:#f8fafc;padding:10px;resize:vertical"></textarea>
                    </label>
                </div>
                <p style="font-size:13px;color:#94a3b8;margin:0 0 8px">{{ __('bikube.delivery.cart_note') }}</p>
                <p x-show="checkoutError" x-text="checkoutError" style="font-size:13px;color:#f87171;font-weight:700;margin:0 0 8px"></p>
                <div class="delivery-cart-actions">
                    <button type="button" class="clear-btn" @click="clearCart()">{{ __('bikube.delivery.cart_clear') }}</button>
                    <button type="button" class="checkout-btn"
                            @click="submitCheckout()"
                            x-bind:disabled="isCheckoutLoading"
                            :class="{'opacity-50 cursor-not-allowed': isCheckoutLoading}">
                        <span x-show="!isCheckoutLoading">{{ __('bikube.delivery.cart_checkout') }} →</span>
                        <span x-show="isCheckoutLoading">Behandler...</span>
                    </button>
                </div>
            </div>
        </footer>
    </aside>
</section>

<script>
(function(){
    const io = new IntersectionObserver(function(entries){
        entries.forEach(function(e){
            if(e.isIntersecting){
                e.target.classList.add('is-visible');
                io.unobserve(e.target);
            }
        });
    },{threshold:0.08,rootMargin:'0px 0px -40px 0px'});
    document.querySelectorAll('.reveal,.reveal-left').forEach(function(el){io.observe(el);});
})();
</script>
</body>
</html>
