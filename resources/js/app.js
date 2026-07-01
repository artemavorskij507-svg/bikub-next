//
// Phase 2: Lazy-loaded 3D hero scene.
//
// The 3D scene (Three.js + GSAP) is loaded ONLY via dynamic import() below,
// triggered by an IntersectionObserver when the hero canvas scrolls into
// view. This keeps Three.js/GSAP out of the main app.js bundle entirely —
// they ship as a separate chunk that's fetched on demand.
//
// If WebGL/model loading fails for any reason, the catch() below leaves
// #hero-3d-canvas hidden so the existing <video> hero remains the fallback.
//
const heroCanvas = document.getElementById('hero-3d-canvas');
if (heroCanvas && window.IntersectionObserver) {
    const observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            observer.disconnect();
            import('./3d/scene-init.ts').then(({ initScene }) => {
                return initScene(heroCanvas);
            }).then(() => {
                heroCanvas.classList.remove('hidden');
            }).catch((err) => {
                console.warn('3D scene failed to load, video fallback active', err);
            });
        }
    });
    observer.observe(heroCanvas);
}

//
// Phase 3: Lazy-loaded service card micro 3D effects.
//
// Same lazy-load pattern as the hero scene above, but independently
// triggered by the services section ("#tjenester") scrolling into view.
// services-3d.ts is only fetched when this section is visible — it never
// blocks or grows the main app.js bundle, and Three.js is reused from
// the bundler's perspective but each module is only loaded on its own
// trigger (the hero scene can load without the cards ever loading, and
// vice versa).
//
const servicesSection = document.getElementById('tjenester');
if (servicesSection && window.IntersectionObserver) {
    const servicesObserver = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            servicesObserver.disconnect();
            import('./3d/services-3d.ts').then(({ initServiceCardEffects }) => {
                initServiceCardEffects();
            }).catch((err) => {
                console.warn('Service card 3D effects failed to load, static photos remain', err);
            });
        }
    });
    servicesObserver.observe(servicesSection);
}
