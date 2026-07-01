/**
 * services-3d.ts
 *
 * Lazy-loaded micro 3D effects for the wash service cards (Phase 3).
 *
 * Renders six lightweight GPU point-sprite effects (bubbles / steam /
 * sparkle) layered on top of the existing service card photo backgrounds.
 * A single shared WebGLRenderer + Scene is used for all six cards; each
 * card gets its own region of one full-viewport canvas via the scissor
 * test (see initServiceCardEffects() below for the exact algorithm).
 *
 * This module is imported exclusively through a dynamic import() in
 * app.js (triggered by an IntersectionObserver on the services section),
 * so Three.js never lands in the main bundle.
 *
 * Design budget: 6 cards, ~690 points total (cap 800), one render pass
 * per visible card per frame, fully paused via IntersectionObserver +
 * cancelled rAF when no card is on screen.
 */

import * as THREE from 'three';

interface EffectHandle {
    points: THREE.Points;
    update: (elapsedSeconds: number) => void;
    dispose: () => void;
}

// --- Bubble effect ---------------------------------------------------------
const bubbleVertexShader = /* glsl */ `
    attribute float aSize;
    attribute float aPhase;
    attribute float aSpeed;
    uniform float uTime;
    uniform float uPixelRatio;
    varying float vPhase;
    void main() {
        vec3 pos = position;
        float drift = mod(pos.y + uTime * aSpeed, 2.4) - 1.2;
        pos.y = drift;
        pos.x += sin(uTime * 0.6 + aPhase) * 0.08;
        vPhase = aPhase;
        vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
        gl_PointSize = aSize * uPixelRatio * (60.0 / -mvPosition.z);
        gl_Position = projectionMatrix * mvPosition;
    }
`;
const bubbleFragmentShader = /* glsl */ `
    precision mediump float;
    uniform vec3 uColor;
    varying float vPhase;
    void main() {
        vec2 uv = gl_PointCoord - vec2(0.5);
        float d = length(uv);
        if (d > 0.5) discard;
        float rim = smoothstep(0.5, 0.38, d) - smoothstep(0.38, 0.0, d) * 0.6;
        float alpha = clamp(rim, 0.0, 1.0) * 0.85;
        vec2 highlightUv = uv - vec2(-0.15, 0.15);
        float highlight = smoothstep(0.18, 0.0, length(highlightUv));
        vec3 color = mix(uColor, vec3(1.0), highlight * 0.6);
        gl_FragColor = vec4(color, alpha);
    }
`;
function createBubbleEffect(color: number, count = 100): EffectHandle {
    const positions = new Float32Array(count * 3);
    const sizes = new Float32Array(count);
    const phases = new Float32Array(count);
    const speeds = new Float32Array(count);
    for (let i = 0; i < count; i++) {
        positions[i * 3 + 0] = (Math.random() - 0.5) * 1.6;
        positions[i * 3 + 1] = Math.random() * 2.4 - 1.2;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 0.6;
        sizes[i] = 0.04 + Math.random() * 0.07;
        phases[i] = Math.random() * Math.PI * 2;
        speeds[i] = 0.08 + Math.random() * 0.1;
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('aSize', new THREE.BufferAttribute(sizes, 1));
    geometry.setAttribute('aPhase', new THREE.BufferAttribute(phases, 1));
    geometry.setAttribute('aSpeed', new THREE.BufferAttribute(speeds, 1));
    const material = new THREE.ShaderMaterial({
        uniforms: { uTime: { value: 0 }, uColor: { value: new THREE.Color(color) }, uPixelRatio: { value: Math.min(window.devicePixelRatio, 2) } },
        vertexShader: bubbleVertexShader, fragmentShader: bubbleFragmentShader,
        transparent: true, depthWrite: false, depthTest: false,
    });
    const points = new THREE.Points(geometry, material);
    function update(elapsedSeconds: number): void { material.uniforms.uTime.value = elapsedSeconds; }
    function dispose(): void { geometry.dispose(); material.dispose(); }
    return { points, update, dispose };
}

// --- Steam effect ------------------------------------------------------------
const steamVertexShader = /* glsl */ `
    attribute float aSize;
    attribute float aSeed;
    attribute float aRiseSpeed;
    uniform float uTime;
    uniform float uPixelRatio;
    varying float vLife;
    void main() {
        vec3 pos = position;
        float loopDuration = 3.0 + aSeed * 2.0;
        float life = mod(uTime * aRiseSpeed + aSeed * 10.0, loopDuration) / loopDuration;
        vLife = life;
        pos.y += life * 1.4;
        pos.x += sin(life * 6.2831 + aSeed * 10.0) * 0.05 * life;
        vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
        gl_PointSize = aSize * uPixelRatio * (1.0 + life * 0.8) * (60.0 / -mvPosition.z);
        gl_Position = projectionMatrix * mvPosition;
    }
`;
const steamFragmentShader = /* glsl */ `
    precision mediump float;
    uniform vec3 uColor;
    varying float vLife;
    void main() {
        vec2 uv = gl_PointCoord - vec2(0.5);
        float d = length(uv);
        if (d > 0.5) discard;
        float soft = smoothstep(0.5, 0.0, d);
        float fade = smoothstep(0.0, 0.15, vLife) * (1.0 - smoothstep(0.7, 1.0, vLife));
        float alpha = soft * fade * 0.35;
        gl_FragColor = vec4(uColor, alpha);
    }
`;
function createSteamEffect(color: number, count = 120, useNormalBlending = false): EffectHandle {
    const positions = new Float32Array(count * 3);
    const sizes = new Float32Array(count);
    const seeds = new Float32Array(count);
    const riseSpeeds = new Float32Array(count);
    for (let i = 0; i < count; i++) {
        positions[i * 3 + 0] = (Math.random() - 0.5) * 1.0;
        positions[i * 3 + 1] = -1.0 + Math.random() * 0.3;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 0.4;
        sizes[i] = 0.05 + Math.random() * 0.09;
        seeds[i] = Math.random();
        riseSpeeds[i] = 0.9 + Math.random() * 0.4;
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('aSize', new THREE.BufferAttribute(sizes, 1));
    geometry.setAttribute('aSeed', new THREE.BufferAttribute(seeds, 1));
    geometry.setAttribute('aRiseSpeed', new THREE.BufferAttribute(riseSpeeds, 1));
    const material = new THREE.ShaderMaterial({
        uniforms: { uTime: { value: 0 }, uColor: { value: new THREE.Color(color) }, uPixelRatio: { value: Math.min(window.devicePixelRatio, 2) } },
        vertexShader: steamVertexShader, fragmentShader: steamFragmentShader,
        transparent: true, depthWrite: false, depthTest: false,
        blending: useNormalBlending ? THREE.NormalBlending : THREE.NormalBlending,
    });
    const points = new THREE.Points(geometry, material);
    function update(elapsedSeconds: number): void { material.uniforms.uTime.value = elapsedSeconds; }
    function dispose(): void { geometry.dispose(); material.dispose(); }
    return { points, update, dispose };
}

// --- Sparkle effect -----------------------------------------------------------
const sparkleVertexShader = /* glsl */ `
    attribute float aSize;
    attribute float aSeed;
    attribute float aFlickerSpeed;
    uniform float uTime;
    uniform float uPixelRatio;
    varying float vTwinkle;
    void main() {
        vec3 pos = position;
        pos.x += sin(uTime * 0.15 + aSeed * 6.2831) * 0.02;
        pos.y += cos(uTime * 0.12 + aSeed * 6.2831) * 0.02;
        float t = uTime * aFlickerSpeed + aSeed * 100.0;
        float pulse = pow(max(sin(t) * sin(t * 0.37 + 1.7), 0.0), 6.0);
        vTwinkle = pulse;
        vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
        gl_PointSize = aSize * uPixelRatio * (0.6 + pulse * 0.8) * (60.0 / -mvPosition.z);
        gl_Position = projectionMatrix * mvPosition;
    }
`;
const sparkleFragmentShader = /* glsl */ `
    precision mediump float;
    uniform vec3 uColor;
    varying float vTwinkle;
    void main() {
        vec2 uv = gl_PointCoord - vec2(0.5);
        float d = length(uv) * 2.0;
        float glow = pow(max(1.0 - d, 0.0), 3.0);
        float alpha = glow * vTwinkle;
        if (alpha < 0.01) discard;
        gl_FragColor = vec4(uColor * (1.0 + vTwinkle * 0.8), alpha);
    }
`;
function createSparkleEffect(color: number, count = 100): EffectHandle {
    const positions = new Float32Array(count * 3);
    const sizes = new Float32Array(count);
    const seeds = new Float32Array(count);
    const flickerSpeeds = new Float32Array(count);
    for (let i = 0; i < count; i++) {
        positions[i * 3 + 0] = (Math.random() - 0.5) * 1.8;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 1.4;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 0.5;
        sizes[i] = 0.05 + Math.random() * 0.06;
        seeds[i] = Math.random();
        flickerSpeeds[i] = 1.2 + Math.random() * 2.0;
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('aSize', new THREE.BufferAttribute(sizes, 1));
    geometry.setAttribute('aSeed', new THREE.BufferAttribute(seeds, 1));
    geometry.setAttribute('aFlickerSpeed', new THREE.BufferAttribute(flickerSpeeds, 1));
    const material = new THREE.ShaderMaterial({
        uniforms: { uTime: { value: 0 }, uColor: { value: new THREE.Color(color) }, uPixelRatio: { value: Math.min(window.devicePixelRatio, 2) } },
        vertexShader: sparkleVertexShader, fragmentShader: sparkleFragmentShader,
        transparent: true, depthWrite: false, depthTest: false, blending: THREE.AdditiveBlending,
    });
    const points = new THREE.Points(geometry, material);
    function update(elapsedSeconds: number): void { material.uniforms.uTime.value = elapsedSeconds; }
    function dispose(): void { geometry.dispose(); material.dispose(); }
    return { points, update, dispose };
}

const EFFECT_COLORS: Record<string, number> = {
    cyan: 0x06b6d4,
    emerald: 0x10b981,
    orange: 0xf97316,
    navy: 0x64748b, // muted slate, paired with NormalBlending (not additive) so it does not glow unnaturally
    pink: 0xec4899,
    purple: 0x9333ea,
};

export interface ServiceEffectsHandle {
    destroy: () => void;
}

interface CardEntry {
    el: HTMLElement;
    effect: EffectHandle;
    camera: THREE.OrthographicCamera;
    visible: boolean;
}

/**
 * Finds all [data-card-effect-id] placeholders in the document, builds one
 * Points object + orthographic camera per card, and renders all of them
 * into a single full-viewport canvas using the WebGL scissor test so
 * each card's effect is clipped to its own screen rectangle.
 */
export function initServiceCardEffects(): ServiceEffectsHandle {
    const placeholders = Array.from(
        document.querySelectorAll<HTMLElement>('[data-card-effect-id]')
    );

    if (placeholders.length === 0 || !window.WebGLRenderingContext) {
        return { destroy: () => {} };
    }

    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    Object.assign(canvas.style, {
        position: 'fixed',
        top: '0',
        left: '0',
        width: '100vw',
        height: '100vh',
        pointerEvents: 'none',
        zIndex: '1',
    } as Partial<CSSStyleDeclaration>);
    document.body.appendChild(canvas);

    let renderer: THREE.WebGLRenderer;
    try {
        renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: false });
    } catch {
        canvas.remove();
        return { destroy: () => {} };
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.autoClear = false;

    const scene = new THREE.Scene();
    const entries: CardEntry[] = [];

    for (const el of placeholders) {
        const effectType = el.dataset.cardEffect ?? 'bubble';
        const colorToken = el.dataset.cardColor ?? 'cyan';
        const count = parseInt(el.dataset.cardCount ?? '100', 10);
        const color = EFFECT_COLORS[colorToken] ?? 0xffffff;

        let effect: EffectHandle;
        if (effectType === 'steam') {
            effect = createSteamEffect(color, count, colorToken === 'navy');
        } else if (effectType === 'sparkle') {
            effect = createSparkleEffect(color, count);
        } else {
            effect = createBubbleEffect(color, count);
        }

        const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 10);
        camera.position.z = 2;

        effect.points.visible = false;
        scene.add(effect.points);

        entries.push({ el, effect, camera, visible: false });
    }

    let anyVisible = false;
    const io = new IntersectionObserver(
        (observerEntries) => {
            for (const obsEntry of observerEntries) {
                const entry = entries.find((e) => e.el === obsEntry.target);
                if (entry) entry.visible = obsEntry.isIntersecting;
            }
            anyVisible = entries.some((e) => e.visible);
            if (anyVisible && rafId === null) {
                clock.getDelta();
                rafId = requestAnimationFrame(renderLoop);
            } else if (!anyVisible && rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        },
        { threshold: 0.01 }
    );
    for (const entry of entries) io.observe(entry.el);

    const clock = new THREE.Clock();
    let rafId: number | null = null;

    function resizeRendererToViewport(): void {
        const w = window.innerWidth;
        const h = window.innerHeight;
        const current = renderer.getSize(new THREE.Vector2());
        if (current.width !== w || current.height !== h) {
            renderer.setSize(w, h, true);
        }
    }

    function renderLoop(): void {
        rafId = requestAnimationFrame(renderLoop);

        const elapsed = clock.getElapsedTime();
        resizeRendererToViewport();

        const dpr = renderer.getPixelRatio();
        const cssHeight = window.innerHeight;
        const cssWidth = window.innerWidth;

        renderer.clear();
        renderer.setScissorTest(true);

        for (const entry of entries) {
            if (!entry.visible) continue;

            const rect = entry.el.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) continue;
            if (rect.bottom < 0 || rect.top > cssHeight || rect.right < 0 || rect.left > cssWidth) {
                continue;
            }

            const glX = Math.round(rect.left * dpr);
            const glY = Math.round((cssHeight - rect.bottom) * dpr);
            const glWidth = Math.round(rect.width * dpr);
            const glHeight = Math.round(rect.height * dpr);

            renderer.setViewport(glX, glY, glWidth, glHeight);
            renderer.setScissor(glX, glY, glWidth, glHeight);

            entry.effect.update(elapsed);
            entry.effect.points.visible = true;
            renderer.render(scene, entry.camera);
            entry.effect.points.visible = false;
        }

        renderer.setScissorTest(false);
    }

    function destroy(): void {
        if (rafId !== null) cancelAnimationFrame(rafId);
        rafId = null;
        io.disconnect();
        for (const entry of entries) {
            scene.remove(entry.effect.points);
            entry.effect.dispose();
        }
        renderer.dispose();
        canvas.remove();
    }

    return { destroy };
}
