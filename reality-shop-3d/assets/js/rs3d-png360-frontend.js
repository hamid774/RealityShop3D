(function () {
    'use strict';

    function clamp(v, min, max) {
        return Math.max(min, Math.min(max, v));
    }

    function isArray(a) { return Array.isArray(a); }

    function parseFrames(el) {
        const raw = el.getAttribute('data-rs3d-frames') || el.getAttribute('data-rs3d-frames'.toLowerCase()) || el.dataset.rs3dFrames || el.dataset.rs3dFrames;
        if (!raw) return [];
        try {
            const frames = JSON.parse(raw);
            return isArray(frames) ? frames.filter(Boolean) : [];
        } catch (e) {
            return [];
        }
    }



    function parseReverse(viewer) {
        const v = (viewer.getAttribute('data-rs3d-reverse') || viewer.dataset.rs3dReverse || '').toString().toLowerCase();
        return v === '1' || v === 'true' || v === 'yes';
    }

    function parseNumberAttr(viewer, attrName, datasetKey) {
        let v = viewer.getAttribute(attrName);
        if (v === null || v === undefined || v === '') {
            // datasetKey is in camelCase; browser maps data-foo-bar -> dataset.fooBar
            v = viewer.dataset[datasetKey];
        }
        const n = parseFloat(v);
        return isNaN(n) ? null : n;
    }

    function parseBoolAttr(viewer, attrName, datasetKey, defaultVal) {
        let v = viewer.getAttribute(attrName);
        if (v === null || v === undefined || v === '') {
            v = viewer.dataset[datasetKey];
        }
        if (v === null || v === undefined || v === '') return !!defaultVal;
        v = String(v).toLowerCase().trim();
        return (v === '1' || v === 'true' || v === 'yes' || v === 'on');
    }

    function parseSensitivity(viewer) {
        const n = parseNumberAttr(viewer, 'data-rs3d-sensitivity', 'rs3dSensitivity');
        const val = (n === null ? 1.2 : n);
        return clamp(val, 0.2, 3);
    }

    function parseAutoRotate(viewer) {
        return parseBoolAttr(viewer, 'data-rs3d-autorotate', 'rs3dAutorotate', false);
    }

    function parseAutoRotateSpeed(viewer) {
        const n = parseNumberAttr(viewer, 'data-rs3d-autorotate-speed', 'rs3dAutorotateSpeed');
        const val = (n === null ? 6 : n);
        return clamp(val, 0.1, 30);
    }



    function ensureLoadingUI(viewer) {
        let box = viewer.querySelector('.rs3d-png360-loading');
        if (!box) {
            // Ensure viewer can host an absolute overlay without changing global CSS
            if (!viewer.style.position) viewer.style.position = 'relative';

            box = document.createElement('div');
            box.className = 'rs3d-png360-loading';
            box.style.cssText = 'position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;background:rgba(255,255,255,0.78);z-index:2;gap:10px;text-align:center;pointer-events:none;';

            const text = document.createElement('div');
            text.className = 'rs3d-png360-loading-text';
            text.style.cssText = 'font:14px Arial;color:#111;';
            text.textContent = 'Loading 0%';

            const track = document.createElement('div');
            track.style.cssText = 'width:70%;height:8px;background:rgba(0,0,0,0.15);border-radius:999px;overflow:hidden;';

            const bar = document.createElement('div');
            bar.className = 'rs3d-png360-loading-bar';
            bar.style.cssText = 'width:0%;height:100%;background:rgba(0,0,0,0.45);';

            track.appendChild(bar);
            box.appendChild(text);
            box.appendChild(track);
            viewer.appendChild(box);
        }

        const textEl = box.querySelector('.rs3d-png360-loading-text');
        const barEl = box.querySelector('.rs3d-png360-loading-bar');

        function setProgress(loaded, total) {
            total = total || 0;
            loaded = loaded || 0;
            const pct = total ? Math.round((loaded / total) * 100) : 0;
            if (textEl) textEl.textContent = 'Loading ' + pct + '% (' + loaded + '/' + total + ')';
            if (barEl) barEl.style.width = pct + '%';
        }

        function hide() {
            if (box) box.style.display = 'none';
        }

        function show() {
            if (box) box.style.display = 'flex';
        }

        return { box: box, setProgress: setProgress, hide: hide, show: show };
    }

    function fitCanvas(canvas) {
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        canvas.width = Math.max(1, Math.round(rect.width * dpr));
        canvas.height = Math.max(1, Math.round(rect.height * dpr));
        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { ctx: ctx, width: rect.width, height: rect.height, dpr: dpr };
    }

    function drawContain(ctx, img, cw, ch) {
        if (!img || !img.complete) return;
        const iw = img.naturalWidth || img.width;
        const ih = img.naturalHeight || img.height;
        if (!iw || !ih) return;

        const s = Math.min(cw / iw, ch / ih);
        const w = iw * s;
        const h = ih * s;
        const x = (cw - w) / 2;
        const y = (ch - h) / 2;
        ctx.drawImage(img, x, y, w, h);
    }

    function basenameFromUrl(url) {
        const s = String(url || '');
        const noHash = s.split('#')[0];
        const noQuery = noHash.split('?')[0];
        const parts = noQuery.split('/');
        return parts[parts.length - 1] || noQuery;
    }

    function initViewer(viewer) {
        const frames = parseFrames(viewer);
        if (!frames || frames.length < 2) return;

        // Ensure a consistent 360 order: natural sort by filename
        frames.sort(function (a, b) {
            return basenameFromUrl(a).localeCompare(basenameFromUrl(b), undefined, { numeric: true, sensitivity: 'base' });
        });

        const reverse = parseReverse(viewer);
        const dir = reverse ? -1 : 1;

        const sensitivity = parseSensitivity(viewer);
        const autoRotate = parseAutoRotate(viewer);
        const autoRotateSpeed = parseAutoRotateSpeed(viewer);

        const canvas = viewer.querySelector('canvas');
        if (!canvas) return;

        // Prevent the browser from handling touch scrolling while dragging
        canvas.style.touchAction = 'none';

        const loadingUI = ensureLoadingUI(viewer);
        loadingUI.show();
        loadingUI.setProgress(0, frames.length);

        const state = {
            idx: 0,
            vel: 0,
            dragging: false,
            lastX: 0,
            lastT: 0,
            images: new Array(frames.length).fill(null),
            loaded: new Array(frames.length).fill(false),
            readyCount: 0
        };

        let ctxInfo = fitCanvas(canvas);

        // Preload
        frames.forEach((url, i) => {
            const img = new Image();
            img.decoding = 'async';
            img.loading = 'eager';
            img.onload = function () {
                state.images[i] = img;
                if (!state.loaded[i]) {
                    state.loaded[i] = true;
                    state.readyCount += 1;
                }
                if (loadingUI) {
                    loadingUI.setProgress(state.readyCount, frames.length);
                    if (state.readyCount >= frames.length) loadingUI.hide();
                }
                // Draw first frame asap
                if (i === 0) render(true);
            };
            img.onerror = function () {
                if (!state.loaded[i]) {
                    state.loaded[i] = true;
                    state.readyCount += 1;
                }
                if (loadingUI) {
                    loadingUI.setProgress(state.readyCount, frames.length);
                    // If everything failed/loaded, hide overlay to avoid blocking forever
                    if (state.readyCount >= frames.length) loadingUI.hide();
                }
            };
            img.src = url;
        });

        function normalizeIndex(x) {
            const n = frames.length;
            let v = x % n;
            if (v < 0) v += n;
            return v;
        }

        function render(force) {
            const ctx = ctxInfo.ctx;
            const cw = ctxInfo.width;
            const ch = ctxInfo.height;

            ctx.clearRect(0, 0, cw, ch);

            if (state.readyCount === 0) {
                ctx.font = '14px Arial';
                ctx.fillText('Loading...', 10, 20);
                return;
            }

            const n = frames.length;
            const idx0 = Math.floor(normalizeIndex(state.idx));
            const frac = normalizeIndex(state.idx) - idx0;
            const idx1 = (idx0 + 1) % n;

            const img0 = state.images[idx0] || null;
            const img1 = state.images[idx1] || null;

            ctx.save();
            ctx.globalAlpha = 1;
            if (img0) drawContain(ctx, img0, cw, ch);

            if (img1 && frac > 0.001) {
                ctx.globalAlpha = frac;
                drawContain(ctx, img1, cw, ch);
            }
            ctx.restore();

            // Small hint if few frames
            if (state.readyCount < Math.min(3, frames.length)) return;
        }

        function step(ts) {
            const dt = clamp((ts - (state.lastT || ts)) / 1000, 0, 0.05);
            state.lastT = ts;

            if (!state.dragging) {
                // Friction / inertia
                state.vel *= Math.pow(0.92, dt * 60);
                if (Math.abs(state.vel) < 0.0005) state.vel = 0;

                let delta = state.vel * dt;

                // Optional auto-rotate (RPM)
                if (autoRotate) {
                    const fps = frames.length * (autoRotateSpeed / 60); // frames per second
                    delta += (fps * dt) * dir;
                }

                state.idx = normalizeIndex(state.idx + delta);
            }

            render(false);
            requestAnimationFrame(step);
        }

        function onDown(clientX) {
            state.dragging = true;
            state.lastX = clientX;
            state.vel = 0;
        }

        function onMove(clientX) {
            if (!state.dragging) return;
            const dx = clientX - state.lastX;
            state.lastX = clientX;

            // Sensitivity: pixels per revolution step
            const speed = (frames.length / 260) * sensitivity;
            const delta = (-dx * speed) * dir;
            state.idx = normalizeIndex(state.idx + delta);

            // Velocity for inertia
            state.vel = (delta) * 60; // approx per second
        }

        function onUp() {
            state.dragging = false;
        }

        canvas.addEventListener('pointerdown', function (e) {
            canvas.setPointerCapture(e.pointerId);
            onDown(e.clientX);
        });

        canvas.addEventListener('pointermove', function (e) {
            onMove(e.clientX);
        });

        canvas.addEventListener('pointerup', function () { onUp(); });
        canvas.addEventListener('pointercancel', function () { onUp(); });

        // Resize
        const ro = new ResizeObserver(function () {
            ctxInfo = fitCanvas(canvas);
            render(true);
        });
        ro.observe(canvas);

        // Start loop
        requestAnimationFrame(step);
    }

    function initModals() {
        if (window.__RS3D_PNG360_MODAL_BOUND) return;
        window.__RS3D_PNG360_MODAL_BOUND = true;
        // Minimal modal behavior for PNG viewers (works with the inline style modal HTML we output)
        document.addEventListener('click', function (e) {
            const open = e.target.closest('[data-rs3d-png360-open]');
            if (open) {
                const uid = open.getAttribute('data-rs3d-png360-open');
                const modal = document.querySelector('[data-rs3d-png360-modal="' + uid + '"]');
                if (modal) {
                    modal.style.display = 'block';
                    const viewer = modal.querySelector('.rs3d-png360-viewer');
                    if (viewer && !viewer.__rs3d_inited) {
                        viewer.__rs3d_inited = true;
                        initViewer(viewer);
                    }
                }
                return;
            }

            const close = e.target.closest('[data-rs3d-png360-close]');
            if (close) {
                const uid = close.getAttribute('data-rs3d-png360-close');
                const modal = document.querySelector('[data-rs3d-png360-modal="' + uid + '"]');
                if (modal) modal.style.display = 'none';
                return;
            }

            // Click outside content closes modal
            const anyModal = e.target.closest('.rs3d-png360-modal');
            if (anyModal && e.target === anyModal) {
                anyModal.style.display = 'none';
            }
        });
    }

    
    function isLazyEnabled(el) {
        const v = (el && el.getAttribute) ? el.getAttribute('data-rs3d-lazyload') : '';
        return v === '1' || v === 'true' || v === 'yes';
    }

    function initMaybeLazy(viewer) {
        if (!viewer || viewer.__rs3d_inited) return;

        // If lazy load is enabled, defer init until the viewer is close to viewport.
        if (isLazyEnabled(viewer) && typeof IntersectionObserver !== 'undefined') {
            if (viewer.__rs3d_observing) return;
            viewer.__rs3d_observing = true;

            const obs = new IntersectionObserver(function (entries, o) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        o.unobserve(entry.target);
                        if (viewer.__rs3d_inited) return;
                        viewer.__rs3d_inited = true;
                        initViewer(viewer);
                    }
                });
            }, { rootMargin: '200px 0px' });

            obs.observe(viewer);
            return;
        }

        viewer.__rs3d_inited = true;
        initViewer(viewer);
    }

    function initAll(root) {
        const scope = root || document;
        const viewers = scope.querySelectorAll('.rs3d-png360-viewer');
viewers.forEach(function (viewer) {
            // If viewer is inside modal, init only when modal opens (to get correct canvas size)
            if (viewer.closest('.rs3d-png360-modal')) return;
            initMaybeLazy(viewer);
        });

        initModals();
    }

    
    // Expose for dynamic renders (Elementor editor, AJAX, etc.)
    window.RS3DPng360Viewer = window.RS3DPng360Viewer || {};
    window.RS3DPng360Viewer.init = initAll;

    // Custom event re-init (for dynamically injected HTML)
    document.addEventListener('rs3d:init', function (e) {
        var root = (e && e.detail && e.detail.root) ? e.detail.root : document;
        initAll(root);
    });

    // Elementor live preview support
    function bindElementor() {
        if (!window.elementorFrontend || !window.elementorFrontend.hooks) return;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/glb_product_viewer.default', function ($scope) {
            if ($scope && $scope[0]) initAll($scope[0]);
        });
    }
if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initAll(document); bindElementor(); });
} else {
        initAll(document);
        bindElementor();
}
})();
