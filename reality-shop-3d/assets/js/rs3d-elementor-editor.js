(function ($) {
  'use strict';

  function getSettingsModel(model) {
    try {
      return model && model.get ? model.get('settings') : null;
    } catch (e) {
      return null;
    }
  }

  function computeEffectiveType(settings) {
    if (!settings) return;

    var mode = settings.get('rs3d_render_mode') || 'auto';
    var detected = settings.get('rs3d_detected_type') || '';

    var effective = '';
    if (mode && mode !== 'auto') {
      effective = mode;
    } else {
      effective = detected;
    }

    // Normalize
    if (effective !== 'png360' && effective !== '3d') {
      effective = '';
    }

    settings.set('rs3d_effective_type', effective);
  }

  function fetchItemType(itemId) {
    return $.ajax({
      url: (window.RS3DEditor && RS3DEditor.ajaxUrl) ? RS3DEditor.ajaxUrl : ajaxurl,
      method: 'POST',
      dataType: 'json',
      data: {
        action: 'rs3d_get_item_type',
        nonce: (window.RS3DEditor && RS3DEditor.nonce) ? RS3DEditor.nonce : '',
        id: itemId
      }
    });
  }

  function bindPanel(panel, model) {
    var settings = getSettingsModel(model);
    if (!settings || !panel || !panel.$el) return;

    var $panel = panel.$el;
    var $item = $panel.find('[data-setting="rs3d_item_id"]');
    var $mode = $panel.find('[data-setting="rs3d_render_mode"]');

    function updateDetectedTypeFromSelection() {
      var id = ($item.val() || '').toString().trim();

      if (!id) {
        settings.set('rs3d_detected_type', '');
        computeEffectiveType(settings);
        return;
      }

      fetchItemType(id)
        .done(function (resp) {
          if (resp && resp.success && resp.data && resp.data.type) {
            settings.set('rs3d_detected_type', resp.data.type);
          } else {
            settings.set('rs3d_detected_type', '');
          }
          computeEffectiveType(settings);
        })
        .fail(function () {
          settings.set('rs3d_detected_type', '');
          computeEffectiveType(settings);
        });
    }

    // Initial compute (use current values)
    computeEffectiveType(settings);
    updateDetectedTypeFromSelection();

    // Bind events
    $item.off('.rs3d').on('change.rs3d', function () {
      updateDetectedTypeFromSelection();
    });

    $mode.off('.rs3d').on('change.rs3d', function () {
      computeEffectiveType(settings);
    });

    // Also react to programmatic changes
    settings.off('change:rs3d_render_mode.rs3d').on('change:rs3d_render_mode.rs3d', function () {
      computeEffectiveType(settings);
    });
  }

  // Elementor editor hook for this widget
  $(window).on('elementor:init', function () {
    if (!window.elementor || !elementor.hooks) return;

    elementor.hooks.addAction('panel/open_editor/widget/glb_product_viewer', function (panel, model) {
      bindPanel(panel, model);
    });
  });
})(jQuery);
