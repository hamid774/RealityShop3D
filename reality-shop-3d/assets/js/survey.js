(function () {
  'use strict';

  function qs(sel, root) { return (root || document).querySelector(sel); }

  document.addEventListener('DOMContentLoaded', function () {
    // Works in wp-admin/plugins.php where ajaxurl exists, but we prefer our localized object.
    var cfg = (typeof RS3DSurvey !== 'undefined') ? RS3DSurvey : { ajax_url: (typeof ajaxurl !== 'undefined' ? ajaxurl : ''), nonce: '' };
    if (!cfg.ajax_url) return;

    var surveyContainer = document.createElement('div');
    surveyContainer.id = 'reality-shop-feedback';
    surveyContainer.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;justify-content:center;align-items:center;z-index:9999;';

    surveyContainer.innerHTML = '' +
      '<div style="background:#fff;padding:20px;border-radius:10px;width:420px;max-width:92vw;text-align:center;">' +
      '  <h2 style="margin-top:0;">چرا افزونه را غیرفعال می‌کنید؟</h2>' +
      '  <form id="reality-shop-feedback-form">' +
      '    <select id="reality-shop-reason" style="width:100%;padding:10px;margin:10px 0;">' +
      '      <option value="مشکل در عملکرد">مشکل در عملکرد</option>' +
      '      <option value="نیاز به قابلیت‌های بیشتر">نیاز به قابلیت‌های بیشتر</option>' +
      '      <option value="مشکل در سازگاری">مشکل در سازگاری</option>' +
      '      <option value="دیگر نیازی ندارم">دیگر نیازی ندارم</option>' +
      '    </select>' +
      '    <div style="display:flex;gap:10px;justify-content:center;">' +
      '      <button type="submit" style="background:#ff5252;color:#fff;padding:10px 20px;border:none;border-radius:6px;cursor:pointer;">ارسال بازخورد</button>' +
      '      <button type="button" id="reality-shop-cancel" style="background:#e6e6e6;color:#111;padding:10px 20px;border:none;border-radius:6px;cursor:pointer;">لغو</button>' +
      '    </div>' +
      '  </form>' +
      '</div>';

    document.body.appendChild(surveyContainer);

    var pendingDeactivateHref = '';

    // Bind once
    var form = qs('#reality-shop-feedback-form', surveyContainer);
    var cancelBtn = qs('#reality-shop-cancel', surveyContainer);

    function hide() {
      surveyContainer.style.display = 'none';
      pendingDeactivateHref = '';
    }

    cancelBtn.addEventListener('click', function () {
      hide();
    });

    // Close overlay when clicking outside the dialog
    surveyContainer.addEventListener('click', function (e) {
      if (e.target === surveyContainer) hide();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var reason = qs('#reality-shop-reason', surveyContainer).value || '';

      var body = new URLSearchParams();
      body.append('action', 'reality_shop_save_feedback');
      body.append('reason', reason);
      body.append('nonce', cfg.nonce || '');

      fetch(cfg.ajax_url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      }).catch(function () {
        // Ignore errors; deactivation should continue.
      }).finally(function () {
        hide();
        if (pendingDeactivateHref) {
          window.location.href = pendingDeactivateHref;
        }
      });
    });

    // Intercept deactivation links for this plugin
    var deactivateLinks = document.querySelectorAll('.deactivate a');
    deactivateLinks.forEach(function (link) {
      try {
        var href = link.getAttribute('href') || '';
        if (!href) return;
        if (href.indexOf('action=deactivate') === -1) return;
        if (href.indexOf('reality-shop-3d') === -1) return;

        link.addEventListener('click', function (event) {
          event.preventDefault();
          pendingDeactivateHref = href;
          surveyContainer.style.display = 'flex';
        });
      } catch (e) {}
    });
  });
})();
