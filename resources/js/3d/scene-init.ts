/**
 * scene-init.ts
 *
 * Hero 3D scene (Phase 2).
 *
 * Loads the wash car GLTF model, sets up lighting, and auto-rotates the
 * model via GSAP. This module is imported exclusively through a dynamic
 * import() in app.js (triggered by IntersectionObserver) so Three.js/GSAP
 * never land in the main bundle.
 *
 * initScene() returns a Promise that resolves once the model has loaded
 * successfully, or rejects if WebGL/model loading fails — callers should
 * treat a rejection as "fall back to the video hero" and must NOT show
 * the canvas in that case.
 */

import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { gsap } from 'gsap';

export interface SceneHandle {
    renderer: THREE.WebGLRenderer;
    scene: THREE.Scene;
    camera: THREE.PerspectiveCamera;
    destroy: () => void;
}

const MODEL_URL = '/models/test-car.glb';

/**
 * Initializes the hero 3D scene inside the given container element.
 * Resolves with scene handles once the model has loaded and rendering
 * has started; rejects if WebGL init or model loading fails.
 */
export function initScene(container: HTMLElement): Promise<SceneHandle> {
    return new Promise((resolve, reject) => {
        let renderer: THREE.WebGLRenderer;

        try {
            const width = container.clientWidth || window.innerWidth;
            const height = container.clientHeight || window.innerHeight;

            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            renderer.setSize(width, height);
            container.appendChild(renderer.domElement);

            const scene = new THREE.Scene();

            const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000);
            camera.position.set(0, 1.5, 5);
            camera.lookAt(0, 0, 0);

            const ambient = new THREE.AmbientLight(0xffffff, 0.8);
            scene.add(ambient);

            const directional = new THREE.DirectionalLight(0xffffff, 1.2);
            directional.position.set(5, 8, 5);
            scene.add(directional);

            let frameId: number | null = null;
            let model: THREE.Object3D | null = null;
            let rotationTween: gsap.core.Tween | null = null;
            let destroyed = false;

            function render(): void {
                frameId = requestAnimationFrame(render);
                renderer.render(scene, camera);
            }

            function handleResize(): void {
                const newWidth = container.clientWidth || window.innerWidth;
                const newHeight = container.clientHeight || window.innerHeight;
                camera.aspect = newWidth / newHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(newWidth, newHeight);
            }

            window.addEventListener('resize', handleResize);

            function destroy(): void {
                destroyed = true;
                if (frameId !== null) {
                    cancelAnimationFrame(frameId);
                }
                if (rotationTween) {
                    rotationTween.kill();
                }
                window.removeEventListener('resize', handleResize);
                renderer.dispose();
                if (renderer.domElement.parentElement === container) {
                    container.removeChild(renderer.domElement);
                }
            }

            const loader = new GLTFLoader();
            loader.load(
                MODEL_URL,
                (gltf) => {
                    if (destroyed) return;

                    model = gltf.scene;
                    scene.add(model);

                    rotationTween = gsap.to(model.rotation, {
                        y: Math.PI * 2,
                        duration: 20,
                        repeat: -1,
                        ease: 'none',
                    });

                    render();
                    resolve({ renderer, scene, camera, destroy });
                },
                undefined,
                (err) => {
                    // Model failed to load (e.g. 404). Clean up and reject so
                    // the caller falls back to the video hero instead of
                    // showing an empty/black canvas.
                    destroy();
                    reject(err instanceof Error ? err : new Error('Failed to load 3D model'));
                }
            );
        } catch (err) {
            if (renderer) {
                renderer.dispose();
            }
            reject(err instanceof Error ? err : new Error('Failed to initialize 3D scene'));
        }
    });
}
