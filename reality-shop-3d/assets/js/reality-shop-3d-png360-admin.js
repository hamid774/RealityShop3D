jQuery(document).ready(function ($) {
    const $tabBtn = $('button[data-bs-target="#tab2"]');
    const $modalEl = $('#rs3dUploadTypeModal');

    const $typeInput = $('#reality-shop-upload-type');
    const $framesInput = $('#reality-shop-png-frames');
    const $pngPreview = $('#reality-shop-png-preview');
    const $pngList = $('#reality-shop-png-list');
    const $pngThumbs = $('#reality-shop-png-thumbs');
    const $pngReverse = $('#reality-shop-png-reverse');

    const $fields3d = $('#rs3d-upload-3d-fields');
    const $fieldsPng = $('#rs3d-upload-png-fields');

    const $glbInput = $('#reality-shop-url');
    const $usdzInput = $('#reality-shop-usdz-url');
    const $form = $('.reality-shop-form');

    let modalInstance = null;

    function extractNumbers(name) {
        const m = String(name || "").match(/\d+/g);
        return m ? m.map(function (x) { return parseInt(x, 10); }) : [];
    }

    function compareFramesByName(a, b) {
        const an = (a && a.name) ? String(a.name) : "";
        const bn = (b && b.name) ? String(b.name) : "";

        const anum = extractNumbers(an);
        const bnum = extractNumbers(bn);
        const L = Math.max(anum.length, bnum.length);
        for (let i = 0; i < L; i++) {
            if (typeof anum[i] === "undefined" && typeof bnum[i] !== "undefined") return -1;
            if (typeof bnum[i] === "undefined" && typeof anum[i] !== "undefined") return 1;
            if (typeof anum[i] !== "undefined" && typeof bnum[i] !== "undefined" && anum[i] !== bnum[i]) return anum[i] - bnum[i];
        }

        return an.localeCompare(bn, undefined, { numeric: true, sensitivity: "base" });
    }


    

    function renderPngThumbs(urls) {
        if (!$pngThumbs || !$pngThumbs.length) return;
        $pngThumbs.empty();

        if (!Array.isArray(urls) || !urls.length) return;

        urls.forEach(function (url, i) {
            const safeUrl = String(url || '').trim();
            if (!safeUrl) return;

            const $img = $('<img/>', {
                src: safeUrl,
                alt: 'Frame ' + (i + 1),
                loading: 'lazy'
            });

            $img.attr('style', 'width:56px;height:56px;object-fit:contain;border:1px solid rgba(0,0,0,0.12);border-radius:8px;background:#fff;padding:2px;');

            const $wrap = $('<div/>');
            $wrap.attr('style', 'position:relative;');

            const $badge = $('<span/>');
            $badge.text(i + 1);
            $badge.attr('style', 'position:absolute;top:-6px;left:-6px;min-width:18px;height:18px;line-height:18px;text-align:center;border-radius:999px;background:rgba(0,0,0,0.65);color:#fff;font-size:11px;padding:0 4px;');

            $wrap.append($img).append($badge);
            $pngThumbs.append($wrap);
        });
    }

function ensureModal() {
        if (!$modalEl.length) return null;
        if (modalInstance) return modalInstance;

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            modalInstance = bootstrap.Modal.getOrCreateInstance($modalEl[0], {
                backdrop: 'static',
                keyboard: false
            });
        }
        return modalInstance;
    }

    function showModalIfNeeded() {
        if ($typeInput.val()) return;
        const m = ensureModal();
        if (m) m.show();
    }

    function setType(type) {
        $typeInput.val(type);

        if (type === 'png360') {
            $fields3d.hide();
            $fieldsPng.show();
        } else {
            $fieldsPng.hide();
            $fields3d.show();
        }


        if (type === 'png360') {
            // clear 3D urls
            $glbInput.val('');
            $usdzInput.val('');
        } else {
            // clear PNG selection
            $framesInput.val('[]');
            $pngPreview.val('');
            if ($pngList && $pngList.length) $pngList.val('');
            if ($pngThumbs && $pngThumbs.length) $pngThumbs.empty();
            if ($pngReverse && $pngReverse.length) $pngReverse.prop('checked', false);
        }

        const m = ensureModal();
        if (m) m.hide();
    }

    $(document).on('click', '#rs3dChoose3d', function (e) {
        e.preventDefault();
        setType('3d');
    });

    $(document).on('click', '#rs3dChoosePng', function (e) {
        e.preventDefault();
        setType('png360');
    });

    // When "Add Files" tab opens, show modal
    $tabBtn.on('shown.bs.tab', function () {
        showModalIfNeeded();
    });

    // If tab2 is already active on load (rare)
    if ($('#tab2').hasClass('show') && $('#tab2').hasClass('active')) {
        showModalIfNeeded();
    }

    // PNG frames selector
    $('#reality-shop-png-button').on('click', function (e) {
        e.preventDefault();

        if (typeof wp === 'undefined' || !wp.media) {
            alert('Media library is not available.');
            return;
        }

        const mediaUploader = wp.media({
            title: 'Select PNG Frames',
            button: { text: 'Use these images' },
            library: { type: 'image' },
            multiple: 'add'
        });

        mediaUploader.on('select', function () {
            const selection = mediaUploader.state().get('selection').toJSON();

            const pngItems = selection.filter(function (item) {
                if (!item || !item.url) return false;
                const mime = (item.mime || '').toLowerCase();
                const subtype = (item.subtype || '').toLowerCase();
                const filename = (item.filename || '').toLowerCase();
                return mime.indexOf('png') !== -1 || subtype === 'png' || filename.endsWith('.png');
            });

            if (pngItems.length < selection.length) {
                alert('Some selected files were not PNG and were ignored.');
            }

            const list = pngItems.map(function (it) {
                return { url: it.url, name: it.filename || it.url.split('/').pop() };
            });

            list.sort(compareFramesByName);

            const urls = list.map(function (x) { return x.url; });

            $framesInput.val(JSON.stringify(urls));
            $pngPreview.val(urls.length ? (urls.length + ' frame(s) selected') : '');
            renderPngThumbs(urls);
            if ($pngList && $pngList.length) {
                const names = list.map(function (x) { return x.name || x.url; });
                $pngList.val(names.join('\n'));
            }
        });

        mediaUploader.open();
    });

    // Validate on submit
    $form.on('submit', function (e) {
        const type = ($typeInput.val() || '').trim();

        if (!type) {
            e.preventDefault();
            showModalIfNeeded();
            return false;
        }

        if (type === 'png360') {
            let frames = [];
            try { frames = JSON.parse($framesInput.val() || '[]'); } catch (err) { frames = []; }

            if (!Array.isArray(frames) || frames.length < 2) {
                e.preventDefault();
                alert('Please select at least 2 PNG frames.');
                return false;
            }
        } else {
            const glb = ($glbInput.val() || '').trim();
            const usdz = ($usdzInput.val() || '').trim();

            if (!glb && !usdz) {
                e.preventDefault();
                alert('Please select a GLB or USDZ file.');
                return false;
            }
        }

        return true;
    });

    // Clear PNG selection
    $('#reality-shop-png-clear').on('click', function (e) {
        e.preventDefault();
        $framesInput.val('[]');
        $pngPreview.val('');
        if ($pngList && $pngList.length) $pngList.val('');
        if ($pngThumbs && $pngThumbs.length) $pngThumbs.empty();
    });

});
