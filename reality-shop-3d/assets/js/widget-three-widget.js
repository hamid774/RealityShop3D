(function () {
  'use strict';

  function toBool(v, defVal) {
    if (v === undefined || v === null || v === '') return !!defVal;
    v = String(v).toLowerCase().trim();
    return (v === '1' || v === 'true' || v === 'yes' || v === 'on');
  }

  function toNum(v, defVal) {
    var n = parseFloat(v);
    return isNaN(n) ? defVal : n;
  }

  function safeColor(v) {
    try {
      if (!v || v === 'null') return null;
      return new THREE.Color(v);
    } catch (e) {
      return null;
    }
  }

  function initViewerContext(ctxEl, opts) {
    if (!ctxEl || ctxEl.dataset.rs3dInited === '1') return;
    ctxEl.dataset.rs3dInited = '1';

    var canvas = ctxEl.querySelector('canvas.rs3dThreeCanvas');
    if (!canvas) return;

    var slider = ctxEl.querySelector('input.rs3dSlider');
    var fullScreenButton = ctxEl.querySelector('.rs3dFullScreen');
    var fullScreenIcon = ctxEl.querySelector('.rs3dFullScreenIcon');

    if (fullScreenIcon) {
      fullScreenIcon.style.display = opts.fullScreen ? 'block' : 'none';
    }

    if (slider) {
      if (opts.sliderMax > 0) {
        slider.max = String(opts.sliderMax);
        slider.style.display = 'block';
      } else {
        slider.style.display = 'none';
      }
    }

    var scene = new THREE.Scene();

    var originalBackground = null;
    if (!opts.backgroundNull) {
      originalBackground = safeColor(opts.backgroundColor) || null;
    }
    scene.background = originalBackground;

    var light = new THREE.AmbientLight(0xffffff, 2);
    scene.add(light);

    var light2 = new THREE.DirectionalLight(0xffffff, 2);
    light2.position.set(5, 5, 5);
    scene.add(light2);

    var light3 = new THREE.DirectionalLight(0xffffff, 2);
    scene.add(light3);

    if (slider && opts.sliderMax > 0) {
      slider.addEventListener('input', function () {
        var value = toNum(slider.value, 0);
        var intensity = (value === 0) ? (value + 1) * 2 : value * 2;
        light.intensity = intensity;
        light2.intensity = intensity;
        light3.intensity = intensity;
      });
    }

    var camera = new THREE.PerspectiveCamera(70, 1, 0.1, 2000);
    var initialCameraPosition = { x: -0.958, y: 0.750, z: 1.586 };
    camera.position.set(initialCameraPosition.x, initialCameraPosition.y, initialCameraPosition.z);
    scene.add(camera);

    var renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: true });

    function resizeRendererToCanvas() {
      if (document.fullscreenElement === canvas) return;
      var w = canvas.clientWidth;
      var h = canvas.clientHeight;
      if (!w || !h) return;
      renderer.setSize(w, h, false);
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
    }

    resizeRendererToCanvas();

    if (typeof ResizeObserver !== 'undefined') {
      var ro = new ResizeObserver(function () { resizeRendererToCanvas(); });
      ro.observe(canvas);
    } else {
      window.addEventListener('resize', resizeRendererToCanvas);
    }

    var controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.autoRotate = !!opts.autoRotate;
    controls.enableZoom = !!opts.zoom;

    function loadModel() {
      var gltfLoader = new THREE.GLTFLoader();
      gltfLoader.load(
        opts.fileUrl,
        function (gltf) {
          scene.add(gltf.scene);
        },
        undefined,
        function (error) {
          // eslint-disable-next-line no-console
          console.error('RealityShop3D: خطا در بارگذاری مدل 3D:', error);
        }
      );
    }

    if (opts.lazyLoad && typeof IntersectionObserver !== 'undefined') {
      var observer = new IntersectionObserver(function (entries, obs) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            loadModel();
            obs.disconnect();
          }
        });
      }, { threshold: 0.1 });
      observer.observe(canvas);
    } else {
      loadModel();
    }

    function toggleFullScreen() {
      if (!opts.fullScreen) return;
      if (!document.fullscreenElement) {
        canvas.requestFullscreen().catch(function (err) {
          // eslint-disable-next-line no-console
          console.error('RealityShop3D: خطا در ورود به حالت تمام صفحه:', err);
        });
      } else {
        document.exitFullscreen();
      }
    }

    if (fullScreenButton && opts.fullScreen) {
      fullScreenButton.addEventListener('click', toggleFullScreen);
    }

    document.addEventListener('fullscreenchange', function () {
      if (document.fullscreenElement === canvas) {
        renderer.setSize(window.innerWidth, window.innerHeight);
        camera.aspect = window.innerWidth / window.innerHeight;
        scene.background = new THREE.Color(0xffffff);
      } else {
        resizeRendererToCanvas();
        camera.position.set(initialCameraPosition.x, initialCameraPosition.y, initialCameraPosition.z);
        controls.autoRotate = !!opts.autoRotate;
        controls.enableZoom = !!opts.zoom;
        scene.background = originalBackground;
      }
      camera.updateProjectionMatrix();
    });

    function animate() {
      requestAnimationFrame(animate);
      controls.update();
      renderer.render(scene, camera);
    }

    animate();
  }

  function initBlock(block) {
    if (!block) return;
    if (block.dataset && block.dataset.rs3dBlockInited === '1') return;
    if (block.dataset) block.dataset.rs3dBlockInited = '1';

    var opts = {
      uid: block.dataset.rs3dUid || '',
      fileUrl: block.dataset.rs3dFileUrl || '',
      backgroundColor: block.dataset.rs3dBackgroundColor || '',
      backgroundNull: toBool(block.dataset.rs3dBackgroundNull, false),
      zoom: toBool(block.dataset.rs3dZoom, false),
      autoRotate: toBool(block.dataset.rs3dAutorotate, false),
      fullScreen: toBool(block.dataset.rs3dFullscreen, false),
      lazyLoad: toBool(block.dataset.rs3dLazyload, false),
      sliderMax: Math.max(0, Math.floor(toNum(block.dataset.rs3dSliderMax, 0))),
      openModal: toBool(block.dataset.rs3dOpenModal, false)
    };

    if (!opts.fileUrl) return;

    if (opts.openModal && opts.uid) {
      var openBtn = block.querySelector('[data-rs3d-open="' + opts.uid + '"]');
      var modal = block.querySelector('[data-rs3d-modal="' + opts.uid + '"]');
      var closeBtn = block.querySelector('[data-rs3d-close="' + opts.uid + '"]');

      if (openBtn && modal) {
        openBtn.addEventListener('click', function () {
          modal.style.display = 'block';
          initViewerContext(modal, opts);
        });
      }
      if (closeBtn && modal) {
        closeBtn.addEventListener('click', function () {
          modal.style.display = 'none';
        });
      }
      if (modal) {
        modal.addEventListener('click', function (e) {
          if (e.target === modal) {
            modal.style.display = 'none';
          }
        });
      }
    } else {
      initViewerContext(block, opts);
    }
  }

  function initAll(root) {
    var scope = root || document;
    var blocks = scope.querySelectorAll('.rs3d-3d-block');
    blocks.forEach(function (b) { initBlock(b); });
  }

  // Expose for dynamic renders (Elementor editor, AJAX, etc.)
  window.RS3DThreeViewer = window.RS3DThreeViewer || {};
  window.RS3DThreeViewer.init = initAll;

  // Custom event re-init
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
    document.addEventListener('DOMContentLoaded', function () {
      initAll(document);
      bindElementor();
    });
  } else {
    initAll(document);
    bindElementor();
  }
})();
