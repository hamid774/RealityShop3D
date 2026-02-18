<?php
if (!defined('ABSPATH')) {
    exit;
}

class RS3D_Widget_GLB_Shortcode extends \Elementor\Widget_Base {

    public function get_name() {
        return 'glb_product_viewer';
    }

    public function get_title() {
        return esc_html__('Reality Shop 3D', 'reality-shop-3d');
    }

    public function get_icon() {
        return 'eicon-slider-full-screen';
    }

    public function get_categories() {
        return ['reality_shop_3d'];
    }

    protected function _register_controls() {
    /**
     * CONTENT TAB
     * Only "Choose Item" and "Content Type" are visible here.
     */
    $this->start_controls_section(
        'content_section',
        [
            'label' => esc_html__('Settings', 'reality-shop-3d'),
            'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
        ]
    );

    // Build items list from plugin dashboard (Saved Files)
    $items = get_option('reality_shop_files', []);
    $item_options = ['' => esc_html__('— Select an item —', 'reality-shop-3d')];
    if (is_array($items)) {
        foreach ($items as $it) {
            if (empty($it['id'])) {
                continue;
            }

            $id = (string) $it['id'];
            $name = !empty($it['name']) ? (string) $it['name'] : $id;
            $type = isset($it['type']) ? (string) $it['type'] : '3d';

            $type_label = ($type === 'png360') ? 'PNG 360' : '3D Model';
            $label = sprintf('%s — %s', $name, $type_label);

            // Ensure unique keys
            $item_options[$id] = $label;
        }
    }

    $this->add_control('rs3d_item_id', [
        'label' => esc_html__('Choose Item', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SELECT2,
        'render_type' => 'template',
        'options' => $item_options,
        'multiple' => false,
        'label_block' => true,
        'default' => '',
        'description' => esc_html__('Select an item added in Reality Shop 3D dashboard (Saved Files).', 'reality-shop-3d'),
    ]);

    $this->add_control('rs3d_render_mode', [
        'label' => esc_html__('Content Type', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SELECT,
        'render_type' => 'template',
        'default' => 'auto',
        'options' => [
            'auto'   => esc_html__('Auto (detect from selected item)', 'reality-shop-3d'),
            '3d'     => esc_html__('3D Model (GLB / USDZ)', 'reality-shop-3d'),
            'png360' => esc_html__('PNG 360 Frames', 'reality-shop-3d'),
        ],
        'description' => esc_html__('Choose Auto to detect based on the selected item type. Use Force modes only if needed.', 'reality-shop-3d'),
    ]);

    // Hidden fields for backwards-compatibility & editor-only detection (used to hide irrelevant controls).
    $this->add_control('custom_shortcode', [
        'label' => esc_html__('Legacy Item ID', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::HIDDEN,
        'default' => '',
    ]);

    // Filled in Elementor editor via AJAX (based on selected item id)
    $this->add_control('rs3d_detected_type', [
        'type' => \Elementor\Controls_Manager::HIDDEN,
        'default' => '',
    ]);

    // Derived in editor (render_mode vs detected_type). Used for UI conditions only.
    $this->add_control('rs3d_effective_type', [
        'type' => \Elementor\Controls_Manager::HIDDEN,
        'default' => '',
    ]);

    $this->end_controls_section();

    /**
     * STYLE TAB
     */

    // Common viewer layout (applies to both 3D and PNG 360)
    $this->start_controls_section(
        'rs3d_style_viewer_layout',
        [
            'label' => esc_html__('Viewer Layout', 'reality-shop-3d'),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ]
    );

    $this->add_responsive_control('viewer_width', [
        'label' => esc_html__('Viewer Width', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', '%', 'vw'],
        'range' => [
            'px' => ['min' => 50, 'max' => 2000],
            '%'  => ['min' => 10, 'max' => 100],
            'vw' => ['min' => 10, 'max' => 100],
        ],
        'default' => [
            'unit' => 'px',
            'size' => 500,
        ],
        'selectors' => [
            '{{WRAPPER}} .rs3d-viewer-wrap' => '--rs3d-w: {{SIZE}}{{UNIT}};',
        ],
    ]);

    $this->add_responsive_control('viewer_height', [
        'label' => esc_html__('Viewer Height', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'size_units' => ['px', 'vh'],
        'range' => [
            'px' => ['min' => 50, 'max' => 2000],
            'vh' => ['min' => 10, 'max' => 100],
        ],
        'default' => [
            'unit' => 'px',
            'size' => 500,
        ],
        'selectors' => [
            '{{WRAPPER}} .rs3d-viewer-wrap' => '--rs3d-h: {{SIZE}}{{UNIT}};',
        ],
    ]);

    // Numeric fallbacks for modal sizing and legacy pages (still useful for both renderers)
    $this->add_control('canvas_width', [
        'label' => esc_html__('Canvas Width (px) - fallback', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 500,
    ]);

    $this->add_control('canvas_height', [
        'label' => esc_html__('Canvas Height (px) - fallback', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'default' => 500,
    ]);

    $open_modal = get_option('reality_shop_open_in_modal');
    if (!empty($open_modal)) {
        $this->add_control('open_in_modal_content', [
            'label' => esc_html__('Modal Content Message', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'default' => 'Your 3D model will open in a modal.',
        ]);
    }

    $this->end_controls_section();

    // 3D-only settings
    $this->start_controls_section(
        'rs3d_style_3d_settings',
        [
            'label' => esc_html__('3D Settings', 'reality-shop-3d'),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ]
    );

    $this->add_control('slider_max', [
        'label' => esc_html__('Slider Max', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'render_type' => 'template',
        'default' => 5,
    ]);

    $this->add_control('background_color', [
        'label' => esc_html__('Background Color', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::COLOR,
        'render_type' => 'template',
        'default' => 'null',
    ]);

    $this->add_control('background_null', [
        'label' => esc_html__('Remove Background', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
    ]);

    $this->add_control('zoom', [
        'label' => esc_html__('Enable zoom', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
    ]);

    $this->add_control('autoRotate', [
        'label' => esc_html__('Enable auto rotate', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
    ]);

    $this->add_control('fullScreen', [
        'label' => esc_html__('Enable full screen', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
    ]);

    $global_lazy = (int) get_option('reality_shop_lazy_load', 1);

    $this->add_control('lazyLoad', [
        'label' => esc_html__('Enable lazy load', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
        'default' => ($global_lazy === 1) ? 'yes' : '',
    ]);

    $this->end_controls_section();

    // PNG 360-only settings (Sensitivity + Auto-rotate)
    $this->start_controls_section(
        'rs3d_style_png360_settings',
        [
            'label' => esc_html__('PNG 360 Settings', 'reality-shop-3d'),
            'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
        ]
    );

    $this->add_control('png360_drag_sensitivity', [
        'label' => esc_html__('Drag sensitivity', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'render_type' => 'template',
        'size_units' => ['x'],
        'range' => [
            'x' => ['min' => 0.2, 'max' => 3.0, 'step' => 0.05],
        ],
        'default' => [
            'unit' => 'x',
            'size' => 1.2,
        ],
    ]);

    $this->add_control('png360_auto_rotate', [
        'label' => esc_html__('Auto-rotate', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::SWITCHER,
        'render_type' => 'template',
        'return_value' => 'yes',
    ]);

    $this->add_control('png360_auto_rotate_speed', [
        'label' => esc_html__('Auto-rotate speed (RPM)', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::NUMBER,
        'render_type' => 'template',
        'default' => 6,
        'min' => 1,
        'max' => 60,
        'condition' => [
            'png360_auto_rotate' => 'yes',
        ],
    ]);

    $this->end_controls_section();

    // Text style (applies to modal/label text used by both renderers)
    $this->start_controls_section(
        'style_section',
        [
            'label' => esc_html__('Text Style', 'reality-shop-3d'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]
    );

    $this->add_control('text_color', [
        'label' => esc_html__('Text Color', 'reality-shop-3d'),
        'type' => \Elementor\Controls_Manager::COLOR,
        'selectors' => [
            '{{WRAPPER}} .rs3d-widget-text' => 'color: {{VALUE}};',
        ],
    ]);

    $this->add_group_control(
        \Elementor\Group_Control_Typography::get_type(),
        [
            'name' => 'typography',
            'label' => esc_html__('Typography', 'reality-shop-3d'),
            'selector' => '{{WRAPPER}} .rs3d-widget-text',
        ]
    );

    $this->end_controls_section();
}

protected function render() {
        global $post;

        $settings = $this->get_settings_for_display();

        $background_null = !empty($settings['background_null']) && $settings['background_null'] === 'yes';
        $background_color = isset($settings['background_color']) ? $settings['background_color'] : 'null';
        $zoom = !empty($settings['zoom']) && $settings['zoom'] === 'yes';
        $autoRotate = !empty($settings['autoRotate']) && $settings['autoRotate'] === 'yes';
        $fullScreen = !empty($settings['fullScreen']) && $settings['fullScreen'] === 'yes';
        $lazyLoad = !empty($settings['lazyLoad']) && $settings['lazyLoad'] === 'yes';

        $render_mode = !empty($settings['rs3d_render_mode']) ? (string) $settings['rs3d_render_mode'] : 'auto';

        $png_auto_rotate = !empty($settings['png360_auto_rotate']) && $settings['png360_auto_rotate'] === 'yes';
        $png_auto_rotate_speed = 6.0;
        if (!empty($settings['png360_auto_rotate_speed']['size'])) {
            $png_auto_rotate_speed = (float) $settings['png360_auto_rotate_speed']['size'];
        }
        $png_drag_sensitivity = 1.2;
        if (!empty($settings['png360_drag_sensitivity']['size'])) {
            $png_drag_sensitivity = (float) $settings['png360_drag_sensitivity']['size'];
        }



        $fallback_w = isset($settings['canvas_width']) ? absint($settings['canvas_width']) : 500;
        $fallback_h = isset($settings['canvas_height']) ? absint($settings['canvas_height']) : 500;
        $slider_max = isset($settings['slider_max']) ? absint($settings['slider_max']) : 5;

        $open_modal = get_option('reality_shop_open_in_modal');

        // Get selected item id from widget select
        $selected_id = isset($settings['rs3d_item_id']) ? trim((string)$settings['rs3d_item_id']) : '';

        // Backward compatibility: old custom shortcode text field
        $legacy_shortcode = isset($settings['custom_shortcode']) ? trim((string)$settings['custom_shortcode']) : '';

        // If none selected, try post meta
        if ($selected_id === '' && $legacy_shortcode === '') {
            $meta_shortcode = get_post_meta($post->ID, '_reality_shop_shortcode', true);
            if (!empty($meta_shortcode)) {
                $legacy_shortcode = (string)$meta_shortcode;
            }
        }

        $codes = [];
        if ($selected_id !== '') {
            $codes = [$selected_id];
        } elseif ($legacy_shortcode !== '') {
            $codes = array_map('trim', explode(',', $legacy_shortcode));
            $codes = array_values(array_filter($codes));
        }

        if (empty($codes)) {
            return;
        }

        $files = get_option('reality_shop_files', []);
        $allowed_extensions = ['glb', 'gltf', 'usdz'];
        $enqueued_3d = false;
        $enqueued_png = false;

        foreach ($codes as $code) {
            $matched_file = null;
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (!empty($file['id']) && $file['id'] === $code) {
                        $matched_file = $file;
                        break;
                    }
                }
            }

            if (empty($matched_file)) {
                continue;
            }

            $type = isset($matched_file['type']) ? $matched_file['type'] : '3d';

            // Allow forcing content type from widget settings (without breaking existing behavior)
            if ($render_mode === '3d') {
                if (!empty($matched_file['glb']) || !empty($matched_file['gltf']) || !empty($matched_file['usdz'])) {
                    $type = '3d';
                }
            } elseif ($render_mode === 'png360') {
                if (!empty($matched_file['frames']) && is_array($matched_file['frames']) && count($matched_file['frames']) >= 2) {
                    $type = 'png360';
                }
            }



            // PNG 360 viewer
            if ($type === 'png360') {
                $frames = (isset($matched_file['frames']) && is_array($matched_file['frames'])) ? $matched_file['frames'] : [];
                $frames = array_values(array_filter(array_map('esc_url', $frames)));
                if (count($frames) < 2) {
                    continue;
                }

                if (!$enqueued_png) {
                    wp_enqueue_script(
                        'rs3d-png360-frontend',
                        plugin_dir_url(__FILE__) . '../../js/rs3d-png360-frontend.js',
                        [],
                        '1.1',
                        true
                    );
                    $enqueued_png = true;
                }

                $frames_json = esc_attr(wp_json_encode($frames));
                $reverse = !empty($matched_file['reverse']) ? 1 : 0;

                $png_auto = $png_auto_rotate ? 1 : 0;
                $png_speed = esc_attr($png_auto_rotate_speed);
                $png_sens  = esc_attr($png_drag_sensitivity);



                if ($open_modal) {
                    $modal_message = !empty($settings['open_in_modal_content']) ? $settings['open_in_modal_content'] : 'Your content will open in a modal.';
                    $uid = 'rs3d_png360_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $code);

                    echo '<p class="rs3d-widget-text rs3d-png360-open" style="cursor:pointer;" data-rs3d-png360-open="' . esc_attr($uid) . '">' . esc_html($modal_message) . '</p>';

                    echo '<div class="rs3d-png360-modal" data-rs3d-png360-modal="' . esc_attr($uid) . '" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6);">
                            <div style="background-color: #ffffff; margin: 3% auto; padding: 20px; border: 2px solid #ffffff; width: calc(var(--rs3d-w, ' . esc_attr($fallback_w) . 'px) + 70px); height: calc(var(--rs3d-h, ' . esc_attr($fallback_h) . 'px) + 70px); border-radius: 20px; text-align: center;">
                                <span class="rs3d-widget-text rs3d-png360-close" style="color: #353535; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer;" data-rs3d-png360-close="' . esc_attr($uid) . '">&times;</span>
                                <div class="d-flex flex-column mt-4 ms-3 rs3d-viewer-wrap rs3d-png360-viewer" data-rs3d-lazyload="' . (int) $lazyLoad . '" " data-rs3d-frames="' . $frames_json . '" data-rs3d-reverse="' . esc_attr($reverse) . '" data-rs3d-autorotate="' . $png_auto . '" data-rs3d-autorotate-speed="' . $png_speed . '" data-rs3d-sensitivity="' . $png_sens . '" style="width: var(--rs3d-w, ' . esc_attr($fallback_w) . 'px); height: var(--rs3d-h, ' . esc_attr($fallback_h) . 'px);">
                                    <canvas class="rs3dPng360Canvas" style="width:100%;height:100%;"></canvas>
                                </div>
                            </div>
                        </div>';
                } else {
                    echo '<div class="d-flex flex-column mb-4 rs3d-viewer-wrap rs3d-png360-viewer" data-rs3d-lazyload="' . (int) $lazyLoad . '" " data-rs3d-frames="' . $frames_json . '" data-rs3d-reverse="' . esc_attr($reverse) . '" data-rs3d-autorotate="' . $png_auto . '" data-rs3d-autorotate-speed="' . $png_speed . '" data-rs3d-sensitivity="' . $png_sens . '" style="width: var(--rs3d-w, ' . esc_attr($fallback_w) . 'px); height: var(--rs3d-h, ' . esc_attr($fallback_h) . 'px);">
                            <canvas class="rs3dPng360Canvas" style="width:100%;height:100%;"></canvas>
                          </div>';
                }

                continue;
            }

            // 3D model viewer
            $file_url = '';
            if (!empty($matched_file['glb'])) {
                $file_url = esc_url($matched_file['glb']);
            } elseif (!empty($matched_file['gltf'])) {
                $file_url = esc_url($matched_file['gltf']);
            } elseif (!empty($matched_file['usdz'])) {
                $file_url = esc_url($matched_file['usdz']);
            }

            if (empty($file_url)) {
                continue;
            }

            $file_extension = strtolower(pathinfo($file_url, PATHINFO_EXTENSION));
            if (!in_array($file_extension, $allowed_extensions, true)) {
                continue;
            }

            if (!$enqueued_3d) {
                // Load dependencies only when the widget is actually rendered.
                wp_enqueue_style('rs3d-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css', [], '5.3.0');
                wp_enqueue_style('rs3d-bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css', [], '1.11.3');

                wp_enqueue_script('rs3d-three-js', plugin_dir_url(__FILE__) . '../../js/three.min.js', [], null, true);
                wp_enqueue_script('rs3d-three-gltfloader', plugin_dir_url(__FILE__) . '../../js/GLTFLoader.js', ['rs3d-three-js'], null, true);
                wp_enqueue_script('rs3d-three-orbitcontrols', plugin_dir_url(__FILE__) . '../../js/OrbitControls.js', ['rs3d-three-js'], null, true);
                wp_enqueue_script('rs3d-three-viewer', plugin_dir_url(__FILE__) . '../../js/widget-three-widget.js', ['rs3d-three-js', 'rs3d-three-gltfloader', 'rs3d-three-orbitcontrols'], '1.2.0', true);

                $enqueued_3d = true;
            }

            // Unique per instance to support multiple widgets per page
            $uid = 'rs3d3d_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $code) . '_' . wp_rand(1000, 9999);

            $data_attr = sprintf(
                'data-rs3d-file-url="%s" data-rs3d-background-color="%s" data-rs3d-background-null="%d" data-rs3d-zoom="%d" data-rs3d-autorotate="%d" data-rs3d-fullscreen="%d" data-rs3d-lazyload="%d" data-rs3d-slider-max="%d" data-rs3d-open-modal="%d"',
                esc_attr($file_url),
                esc_attr((string) $background_color),
                (int) $background_null,
                (int) $zoom,
                (int) $autoRotate,
                (int) $fullScreen,
                (int) $lazyLoad,
                (int) $slider_max,
                (int) $open_modal
            );

            if ($open_modal) {
                $modal_message = !empty($settings['open_in_modal_content']) ? $settings['open_in_modal_content'] : 'Your 3D model will open in a modal.';

                echo '<div class="rs3d-3d-block" ' . $data_attr . ' data-rs3d-uid="' . esc_attr($uid) . '">';
                echo '<p class="rs3d-widget-text rs3d-3d-open" style="cursor:pointer;" data-rs3d-open="' . esc_attr($uid) . '">' . esc_html($modal_message) . '</p>';

                echo '<div class="rs3d-3d-modal" data-rs3d-modal="' . esc_attr($uid) . '" style="display:none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6);">'
                    . '<div style="background-color: #ffffff; margin: 3% auto; padding: 20px; border: 2px solid #ffffff; width: calc(var(--rs3d-w, ' . esc_attr($fallback_w) . 'px) + 70px); height: calc(var(--rs3d-h, ' . esc_attr($fallback_h) . 'px) + 70px); border-radius: 20px; text-align: center; position:relative;">'
                    . '<span class="rs3d-widget-text rs3d-3d-close" style="color: #353535; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer;" data-rs3d-close="' . esc_attr($uid) . '">&times;</span>'
                    . '<div class="rs3d-viewer-wrap d-flex flex-column mt-4 ms-3" style="width: var(--rs3d-w, ' . esc_attr($fallback_w) . 'px); height: var(--rs3d-h, ' . esc_attr($fallback_h) . 'px);">'
                    . '  <canvas class="rs3dThreeCanvas" style="width:100%;height:100%;"></canvas>'
                    . '  <div class="rs3dFullScreen d-flex justify-content-end" style="cursor: pointer;">'
                    . '    <i class="bi bi-fullscreen text-secondary rs3dFullScreenIcon" style="display:none;font-size:25px;"></i>'
                    . '  </div>'
                    . '  <input class="rs3dSlider" type="range" min="0" max="' . esc_attr($slider_max) . '" value="0" style="display:none;">'
                    . '</div>'
                    . '</div>'
                    . '</div>';

                echo '</div>';
            } else {
                echo '<div class="rs3d-3d-block" ' . $data_attr . ' data-rs3d-uid="' . esc_attr($uid) . '">'
                    . '<div class="rs3d-viewer-wrap d-flex flex-column mb-4" style="width: var(--rs3d-w, ' . esc_attr($fallback_w) . 'px); height: var(--rs3d-h, ' . esc_attr($fallback_h) . 'px);">'
                    . '  <canvas class="rs3dThreeCanvas" style="width:100%;height:100%;"></canvas>'
                    . '  <div class="rs3dFullScreen d-flex justify-content-end" style="cursor: pointer;">'
                    . '    <i class="bi bi-fullscreen text-secondary rs3dFullScreenIcon" style="display:none;font-size:25px;"></i>'
                    . '  </div>'
                    . '  <input class="rs3dSlider" type="range" min="0" max="' . esc_attr($slider_max) . '" value="0" style="display:none;">'
                    . '</div>'
                    . '</div>';
            }
        }
    }
}
