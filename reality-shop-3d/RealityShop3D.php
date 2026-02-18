<?php
/*
Plugin Name: Reality Shop 3D
Plugin URI: https://realityshop.tech
Description: Reality shop is a free 3D WordPress plugin for Elementor and WooCommerce fully compatible, Lightweight and high-performance settings.
Version: 2.0.4
Author: kouroshweb
Author URI: https://realityshop.tech
License: GPL-3.0+
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: reality-shop-3d
Domain Path: /languages
*/

/*
Copyright (C) 2024 kouroshweb (https://realityshop.tech)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
*/

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// Constants
if (!defined('RS3D_VERSION')) {
    define('RS3D_VERSION', '2.0.4');
}
if (!defined('RS3D_PLUGIN_FILE')) {
    define('RS3D_PLUGIN_FILE', __FILE__);
}
if (!defined('RS3D_PLUGIN_DIR')) {
    define('RS3D_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('RS3D_PLUGIN_URL')) {
    define('RS3D_PLUGIN_URL', plugin_dir_url(__FILE__));
}

// Ensure is_plugin_active is available on non-admin requests when needed.
if (!function_exists('is_plugin_active')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// i18n
add_action('init', function () {
    load_plugin_textdomain('reality-shop-3d', false, dirname(plugin_basename(__FILE__)) . '/languages');
});


// بررسی نصب و فعال بودن ووکامرس و المنتور هنگام فعال‌سازی پلاگین
function rs3d_activate() {
    // Elementor (free) is required for the widget.
    if (!is_plugin_active('elementor/elementor.php')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('Reality Shop 3D requires Elementor to be installed and activated.', 'reality-shop-3d'));
    }

    // WooCommerce is required for product metabox integration.
    if (!is_plugin_active('woocommerce/woocommerce.php')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('Reality Shop 3D requires WooCommerce to be installed and activated.', 'reality-shop-3d'));
    }
}

register_activation_hook(__FILE__, 'rs3d_activate');


// بارگذاری اسکریپت نظرسنجی هنگام غیرفعال‌سازی افزونه
add_action('admin_enqueue_scripts', 'reality_shop_enqueue_survey_script');
function reality_shop_enqueue_survey_script($hook) {
    if ($hook === 'plugins.php') { // فقط در صفحه مدیریت افزونه‌ها
        wp_enqueue_script(
            'reality-shop-survey',
            plugin_dir_url(__FILE__) . 'assets/js/survey.js',
            ['jquery'],
            '1.0',
            true
        );
        
        // ارسال مقدار Ajax به جاوااسکریپت
        wp_localize_script('reality-shop-survey', 'RS3DSurvey', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('rs3d_feedback_nonce'),
        ]);
    }
}

// پردازش و ارسال دلیل نظرسنجی به ایمیل و تلگرام
function reality_shop_save_feedback() {
    check_ajax_referer('rs3d_feedback_nonce', 'nonce');

    if (!current_user_can('activate_plugins')) {
        wp_send_json_error(['message' => 'Forbidden'], 403);
    }

    $reason = isset($_POST['reason']) ? sanitize_text_field(wp_unslash($_POST['reason'])) : '';

    if ($reason !== '') {
        reality_shop_send_uninstall_feedback_email($reason);
        reality_shop_send_uninstall_feedback_telegram($reason);
    }

    wp_send_json_success(['ok' => true]);
}
add_action('wp_ajax_reality_shop_save_feedback', 'reality_shop_save_feedback');

function reality_shop_send_uninstall_feedback_telegram($reason) {
    // Define these in wp-config.php if you want Telegram feedback.
    $bot_token = defined('RS3D_TELEGRAM_BOT_TOKEN') ? RS3D_TELEGRAM_BOT_TOKEN : '';
    $chat_id   = defined('RS3D_TELEGRAM_CHAT_ID') ? RS3D_TELEGRAM_CHAT_ID : '';

    if (empty($bot_token) || empty($chat_id)) {
        return;
    }

    $message = "A user deactivated Reality Shop 3D.

" . "Reason: " . sanitize_text_field($reason);
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";

    wp_remote_post($url, [
        'timeout' => 8,
        'body'    => [
            'chat_id' => $chat_id,
            'text'    => $message,
        ],
    ]);
}

function reality_shop_send_uninstall_feedback_email($reason) {
    $to = apply_filters('rs3d_feedback_email', get_option('admin_email')); // Default: site admin email
    $subject = "Feedback: دلیل غیرفعال کردن افزونه Reality Shop 3D";
    $message = "یک کاربر افزونه را غیرفعال کرد. \n\n دلیل: " . sanitize_text_field($reason);
    $headers = ['Content-Type: text/plain; charset=UTF-8'];

    wp_mail($to, $subject, $message, $headers);
}

add_action('plugins_loaded', function () {
    // Product metaboxes are admin-only.
    if (!is_admin()) {
        return;
    }

    if (!class_exists('WooCommerce')) {
        return;
    }

    // Load try-on product metaboxes only when their plugins are active.
    if (function_exists('is_plugin_active')) {
        if (is_plugin_active('Reality_shop_try_on_lenz/Reality_shop_try_on_lenz.php')) {
        }

        if (is_plugin_active('Reality_shop_try_on_glasses_png/Reality_shop_try_on_glasses_png.php')) {
        }

        if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
        }
    }

    // Main metabox
    require_once RS3D_PLUGIN_DIR . 'assets/php/products/product-metabox.php';
});

// Register Elementor widget
add_action('elementor/widgets/register', 'reality_shop_register_glb_widget');
function reality_shop_register_glb_widget($widgets_manager) {
    if (!did_action('elementor/loaded')) {
        return;
    }

    require_once RS3D_PLUGIN_DIR . 'assets/php/widgets/widget-glb-shortcode.php';

    $widgets_manager->register(new \RS3D_Widget_GLB_Shortcode());
}

// ثبت دسته‌بندی جدید برای ویجت‌های المنتور
add_action('elementor/elements/categories_registered', 'reality_shop_register_widget_category');
function reality_shop_register_widget_category($elements_manager) {
    $elements_manager->add_category(
        'reality_shop_3d',
        [
            'title' => esc_html__('Reality Shop 3D Widgets', 'reality-shop-3d'),
            'icon'  => 'fa fa-cube',
        ]
    );
}

// افزودن نوع MIME برای فایل‌های GLB
add_filter('upload_mimes', function ($mimes) {
    $mimes['glb'] = 'model/gltf-binary';
    $mimes['gltf'] = 'model/gltf+json';
    $mimes['usdz'] = 'model/vnd.usdz+zip';
    return $mimes;
});


// بررسی و رفع خطای فایل‌های GLB
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    if ($ext === 'glb') {
        $data['ext'] = 'glb';
        $data['type'] = 'model/gltf-binary';
    }
    if ($ext === 'gltf') {
        $data['ext'] = 'gltf';
        $data['type'] = 'model/gltf+json';
    }
    if ($ext === 'usdz') {
        $data['ext'] = 'usdz';
        $data['type'] = 'model/vnd.usdz+zip';
    }
    return $data;
}, 10, 4);


// رفع محدودیت‌های فایل‌های ممنوعه
add_filter('file_is_displayable_image', function ($result, $path) {
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    if (in_array($ext, ['glb', 'gltf', 'usdz'], true)) {
        return true;
    }
    return $result;
}, 10, 2);


// ثبت تنظیمات در بخش تنظیمات افزونه
function reality_shop_register_settings() {
    register_setting('reality_shop_options_group', 'reality_shop_delete_data');
    register_setting('reality_shop_options_group', 'reality_shop_open_in_modal');
    register_setting('reality_shop_options_group', 'reality_shop_remove_comments_and_empty_lines');
    register_setting('reality_shop_options_group', 'reality_shop_lazy_load');
}

add_action('admin_init', 'reality_shop_register_settings');

function reality_shop_cleanup_data_on_deactivation() {
    if ((int) get_option('reality_shop_delete_data') !== 1) {
        return;
    }

    // Delete plugin options
    delete_option('reality_shop_files');
    delete_option('reality_shop_open_in_modal');
    delete_option('reality_shop_remove_comments_and_empty_lines');
        delete_option('reality_shop_lazy_load');
delete_option('reality_shop_delete_data');

    // Delete known product meta keys
    if (function_exists('delete_post_meta_by_key')) {
        delete_post_meta_by_key('_reality_shop_shortcode');
        delete_post_meta_by_key('_reality_shop_glasses_png_shortcode');
        delete_post_meta_by_key('_reality_shop_lenz_shortcode');
        delete_post_meta_by_key('_reality_shop_clothes_shortcode');
    }
}

register_deactivation_hook(__FILE__, 'reality_shop_cleanup_data_on_deactivation');


// افزودن منوی مدیریت
add_action('admin_menu', 'reality_shop_3d_add_menu');
function reality_shop_3d_add_menu() {
    add_menu_page(
        'Reality Shop 3D',
        'Reality Shop 3D',
        'manage_options',
        '3D',
        'reality_shop_3d_admin_page',
        RS3D_PLUGIN_URL . 'assets/images/logo-icon.png',
        5
    );

    add_submenu_page(
        '3D',
        'Reality Shop 3D',
        __('Dashboard', 'reality-shop-3d'),             
        'manage_options',
        '3D',
        'reality_shop_3d_admin_page'
    );

    add_submenu_page(
        '3D',
        __('Settings', 'reality-shop-3d'),
        __('Settings', 'reality-shop-3d'),
        'manage_options',
        'reality-shop-settings',
        'reality_shop_settings_page'
    );
    
    add_submenu_page(
        '3D',                                       
        __('Premium', 'reality-shop-3d'),      
        __('Premium', 'reality-shop-3d'),       
        'manage_options',                         
        'reality-shop-premium',                  
        'reality_shop_premium_page'                  
    );
    add_submenu_page(
        '3D',                                       
        __('Documentation', 'reality-shop-3d'),      
        __('Documentation', 'reality-shop-3d'),       
        'manage_options',                         
        'reality-shop-support',                  
        'reality_shop_support_page'                  
    );
}



function reality_shop_support_page() {
    wp_safe_redirect('https://realityshop.tech/wp-content/uploads/2026/02/RealityShop-3D-handbook.pdf'); // لینک سایت افزونه
    exit;
}

function reality_shop_premium_page(){
    ?>
    <div class="d-flex gap-5">
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
            <?php
            echo __('AR', 'reality-shop-3d');
            ?>
            </h5>
            <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?>
                </a>
                <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
                <?php
                echo __('Try on glasses', 'reality-shop-3d');
                ?>
            </h5>
            <p class="card-text">
                Some quick example text to build on the card title and make up the bulk of the card's content.
            </p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?>
                </a>
                <?php
                if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
            <?php
            echo __('Try on Try on clothes', 'reality-shop-3d');
            ?>
            </h5>
            <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?></a>
                <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
    </div>
    <?php
}
function reality_shop_settings_page(){
    ?>
    <ul class="nav nav-tabs" id="myTabs">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></button>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    echo '<button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab2">';
                    echo esc_html__("Reality Shop AR", "reality-shop-3d"); 
                    echo '</button>';
                }
            ?>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                    echo '<button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3">';
                    echo esc_html__("Reality Shop Try on glasses", "reality-shop-3d"); 
                    echo '</button>';
                }
            ?>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                    echo '
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab4">
                    ';
                    echo esc_html__('Reality Shop Try on clothes', 'reality-shop-3d');
                    echo '</button>';
                }
            ?>
        </li>
    </ul>
    
    <div class="tab-content mt-3">
        <div class="tab-pane fade show active" id="tab1">
            <form method="post" action="options.php">
                <?php
                    settings_fields('reality_shop_options_group');
                    do_settings_sections('reality_shop_settings');
                ?>
                <div class="mb-2">
                    <label class="switch">
                        <input type="checkbox" id="removeCommentsSwitch"
                        <?php checked(1, get_option('reality_shop_remove_comments_and_empty_lines'), true); ?>
                        onchange="updateOption('reality_shop_remove_comments_and_empty_lines', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                    <span class="switch-label"><?php echo esc_html__("minify codes", "reality-shop-3d"); ?></span>
                </div>
                
                <div class="mb-2">
                    <label class="switch">
                        <input type="checkbox" id="openModalSwitch"
                        <?php checked(1, get_option('reality_shop_open_in_modal'), true); ?>
                        onchange="updateOption('reality_shop_open_in_modal', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                    <span class="switch-label">
                        <?php echo esc_html__("Open in popup", "reality-shop-3d"); ?>
                    </span>
                </div>

                <div class="mb-2">
                    <label class="switch">
                        <input type="checkbox" id="lazyLoadSwitch"
                        <?php checked(1, (int) get_option('reality_shop_lazy_load', 1), true); ?>
                        onchange="updateOption('reality_shop_lazy_load', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                    <span class="switch-label">
                        <?php echo esc_html__("Lazy load viewers", "reality-shop-3d"); ?>
                    </span>
                </div>

                <p>
                    <input type="checkbox" name="reality_shop_delete_data" id="reality_shop_delete_data" value="1" <?php checked(1, get_option('reality_shop_delete_data'), true); ?> />
                    <label for="reality_shop_delete_data"><?php echo esc_html__("Delete all data when plugin is deactivated", "reality-shop-3d"); ?></label>
                </p>
                <?php submit_button(); ?>
            </form>
        </div>
        <div class="tab-pane fade" id="tab2">
            <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    do_action('reality_shop_settings_page_content');
                }
            ?>
        </div>
        <div class="tab-pane fade" id="tab3">
            <?php
            if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                do_action('reality_shop_settings_page_content_TrGl');
            }
            ?>
        </div>
        <div class="tab-pane fade" id="tab4">
            <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                }
            ?>
        </div>
    </div>
    <?php
}
add_action('wp_ajax_update_reality_shop_option', 'update_reality_shop_option_function');

function update_reality_shop_option_function() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }

    check_ajax_referer('rs3d_settings_nonce', 'nonce');

    $option_name = isset($_POST['option_name']) ? sanitize_text_field(wp_unslash($_POST['option_name'])) : '';
    $option_value = isset($_POST['option_value']) ? sanitize_text_field(wp_unslash($_POST['option_value'])) : '';

    if ($option_name === '') {
        wp_send_json_error(['message' => 'invalid_option'], 400);
    }

    update_option($option_name, $option_value);
    wp_send_json_success(['message' => 'updated']);
}


// محتوای صفحه مدیریت پلاگین
function reality_shop_3d_admin_page() {
    
    // ذخیره فایل، نام، و شورت‌کد
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // بررسی Nonce
        if (!isset($_POST['reality_shop_nonce']) || !wp_verify_nonce(wp_unslash($_POST['reality_shop_nonce']), 'reality_shop_save_nonce')) {
            wp_die(__('Unauthorized request. Please refresh the page and try again.', 'reality-shop-3d'));
        }


        
        // بررسی سطح دسترسی کاربر
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'reality-shop-3d'));
        }
        
        
                if (isset($_POST['reality_shop_name'])) {
            $files = get_option('reality_shop_files', []);

            $upload_type = isset($_POST['reality_shop_upload_type'])
                ? sanitize_text_field(wp_unslash($_POST['reality_shop_upload_type']))
                : '3d';

            $name = sanitize_text_field(wp_unslash($_POST['reality_shop_name']));

            if ($upload_type === 'png360') {
                $frames_raw = isset($_POST['reality_shop_png_frames']) ? wp_unslash($_POST['reality_shop_png_frames']) : '';
                $frames = json_decode($frames_raw, true);
                $frames = is_array($frames) ? $frames : [];
                $frames = array_values(array_filter(array_map('esc_url_raw', $frames)));

                $reverse = isset($_POST['reality_shop_png_reverse']) ? 1 : 0;

                // Sort frames by filename for consistent 360 rotation
                usort($frames, function($a, $b) {
                    $an = wp_basename((string)$a);
                    $bn = wp_basename((string)$b);
                    return strnatcasecmp($an, $bn);
                });


                if (count($frames) < 2) {
                    echo '<div class="notice notice-error"><p>' . esc_html__("Please select at least 2 PNG frames.", "reality-shop-3d") . '</p></div>';
                } else {
                    // Create a unique shortcode ID
                    do {
                        $shortcode = uniqid('rs3d_');
                    } while (array_search($shortcode, array_column($files, 'id')) !== false);

                    $files[] = [
                        'id'     => $shortcode,
                        'name'   => $name,
                        'type'   => 'png360',
                        'frames' => $frames,
                        'reverse'=> $reverse,
                        'glb'    => '',
                        'usdz'   => '',
                    ];

                    update_option('reality_shop_files', $files);

                    echo '<div class="updated"><p>' . esc_html__("Item saved successfully.", "reality-shop-3d") . '</p></div>';
                }
            } else {
                $glb_url  = isset($_POST['reality_shop_url']) ? esc_url_raw(wp_unslash($_POST['reality_shop_url'])) : '';
                $usdz_url = isset($_POST['reality_shop_usdz_url']) ? esc_url_raw(wp_unslash($_POST['reality_shop_usdz_url'])) : '';

                if (empty($glb_url) && empty($usdz_url)) {
                    echo '<div class="notice notice-error"><p>' . esc_html__("Please select a GLB or USDZ file.", "reality-shop-3d") . '</p></div>';
                } else {
                    // Create a unique shortcode ID
                    do {
                        $shortcode = uniqid('rs3d_');
                    } while (array_search($shortcode, array_column($files, 'id')) !== false);

                    $files[] = [
                        'id'   => $shortcode,
                        'name' => $name,
                        'type' => '3d',
                        'glb'  => $glb_url,
                        'usdz' => $usdz_url,
                    ];

                    update_option('reality_shop_files', $files);

                    echo '<div class="updated"><p>' . esc_html__("Item saved successfully.", "reality-shop-3d") . '</p></div>';
                }
            }
        }


        // حذف فایل
        if (isset($_POST['delete_item'])) {
            $item_id_to_delete = sanitize_text_field($_POST['delete_item']);
            $files = get_option('reality_shop_files', []);

            // فیلتر کردن فایل‌ها و حذف فایل موردنظر
            $files = array_filter($files, function ($file) use ($item_id_to_delete) {
                return $file['id'] !== $item_id_to_delete;
            });
            
            update_option('reality_shop_files', $files);
            
            // پاک کردن شورت‌کد از متای محصولات
            reality_shop_clear_product_meta($item_id_to_delete);

            echo '<div class="updated"><p>
            '.esc_html__("File deleted successfully.","reality-shop-3d").'
            </p></div>';
        }
    }

    // نمایش صفحه مدیریت
    ?>
    <div class="wrap reality-shop-3d-container">
        <ul class="nav nav-tabs" id="myTabs">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab2"><?php echo esc_html__("Add Files", "reality-shop-3d"); ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3"><?php echo esc_html__("Premium", "reality-shop-3d"); ?></button>
            </li>
        </ul>

        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="tab1">
                <h2 class="reality-shop-subtitle"><?php echo esc_html__("Saved Files", "reality-shop-3d"); ?></h2>
                <table class="wp-list-table widefat fixed striped reality-shop-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__("Name", "reality-shop-3d"); ?></th>
                            <th><?php echo esc_html__("File URL", "reality-shop-3d"); ?></th>
                            <th><?php echo esc_html__("File Type", "reality-shop-3d"); ?></th>
                            <th><?php echo esc_html__("Action", "reality-shop-3d"); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $files = get_option('reality_shop_files', []);
                        if (!empty($files)) {
                            foreach ($files as $file) {
                                echo '<tr>';
                                echo '<td>' . esc_html($file['name']) . '</td>';

                                $type = isset($file['type']) ? $file['type'] : '3d';
                                $link_url = '#';
                                $link_text = esc_html__("File link", "reality-shop-3d");

                                if ($type === 'png360' && !empty($file['frames']) && is_array($file['frames'])) {
                                    $link_url = $file['frames'][0];
                                    $link_text = esc_html__("PNG frames", "reality-shop-3d");
                                } else {
                                    if (!empty($file['glb'])) {
                                        $link_url = $file['glb'];
                                    } elseif (!empty($file['gltf'])) {
                                        $link_url = $file['gltf'];
                                    } elseif (!empty($file['usdz'])) {
                                        $link_url = $file['usdz'];
                                    }
                                }

                                echo '<td><a class="border-bottom border-primary" href="' . esc_url($link_url) . '" target="_blank">🔗' . $link_text . '</a></td>';
                                
                                // File type label (png / glb / usdz)
                                $file_type_parts = array();
                                if ($type === 'png360') {
                                    $file_type_parts[] = 'png';
                                } else {
                                    if (!empty($file['glb'])) { $file_type_parts[] = 'glb'; }
                                    if (!empty($file['usdz'])) { $file_type_parts[] = 'usdz'; }
                                    // Backward-compat (older entries)
                                    if (empty($file_type_parts) && !empty($file['gltf'])) { $file_type_parts[] = 'gltf'; }
                                }
                                $file_type_label = !empty($file_type_parts) ? implode('/', $file_type_parts) : '-';
                                echo '<td>' . esc_html($file_type_label) . '</td>';
echo '<td>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="delete_item" value="' . esc_attr($file['id']) . '">
                                            <button type="submit" class="button reality-shop-delete-button" onclick="return confirm(\'' . esc_js(__("Are you sure you want to delete this file?", "reality-shop-3d")) . '\')">
                                             🗑' . esc_html__("Delete", "reality-shop-3d") . '
                                            </button>
                                        </form>
                                      </td>';

                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="4">' . esc_html__("No files saved yet.", "reality-shop-3d") . '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="tab-pane fade" id="tab2">
    <!-- Upload type modal -->
    <div class="modal fade" id="rs3dUploadTypeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo esc_html__("Choose upload type", "reality-shop-3d"); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr__("Close", "reality-shop-3d"); ?>"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3"><?php echo esc_html__("What would you like to upload?", "reality-shop-3d"); ?></p>
                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn btn-primary" id="rs3dChoose3d">
                            <?php echo esc_html__("Upload 3D Model (GLB / USDZ)", "reality-shop-3d"); ?>
                        </button>
                        <button type="button" class="btn btn-secondary" id="rs3dChoosePng">
                            <?php echo esc_html__("Upload PNG Frames (360°)", "reality-shop-3d"); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h1 class="mx-2 pb-5 text-primary fw-bold"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></h1>
    <form method="post" action="" class="reality-shop-form">
        <?php wp_nonce_field('reality_shop_save_nonce', 'reality_shop_nonce'); ?>

        <input type="hidden" id="reality-shop-upload-type" name="reality_shop_upload_type" value="">
        <input type="hidden" id="reality-shop-png-frames" name="reality_shop_png_frames" value="">

        <div style="background-color:#eee8e8" class="border rounded px-3 pt-4">

            <!-- 3D upload fields -->
            <div id="rs3d-upload-3d-fields" style="display:none;">
                <div class="d-flex flex-column mb-4 gap-2">
                    <label for="reality-shop-url" class="form-label fw-semibold"><?php echo esc_html__("Select GLB File (Optional):", "reality-shop-3d"); ?></label>
                    <div class="input-group">
                        <button type="button" id="reality-shop-media-button" class="btn btn-primary px-4">
                            📁 <?php echo esc_html__("Select GLB File", "reality-shop-3d"); ?>
                        </button>
                        <input type="text" id="reality-shop-url" name="reality_shop_url" readonly class="form-control border-start-0"
                               placeholder="<?php echo esc_attr__("GLB URL will appear here", "reality-shop-3d"); ?>" />
                    </div>
                    <small class="text-muted"><?php echo esc_html__("You can upload either GLB or USDZ (or both).", "reality-shop-3d"); ?></small>
                </div>

                <div class="mb-4">
                    <label for="reality-shop-usdz-url" class="form-label fw-semibold">
                        <?php echo esc_html__("Select USDZ File (Optional):", "reality-shop-3d"); ?>
                    </label>
                    <div class="input-group">
                        <button type="button" id="reality-shop-usdz-button" class="btn btn-secondary px-4">
                            📁 <?php echo esc_html__("Select USDZ File", "reality-shop-3d"); ?>
                        </button>
                        <input type="text" id="reality-shop-usdz-url" name="reality_shop_usdz_url" readonly class="form-control border-start-0"
                               placeholder="<?php echo esc_attr__("USDZ File URL (Optional)", "reality-shop-3d"); ?>" />
                    </div>
                </div>
            </div>

            <!-- PNG 360 upload fields -->
            <div id="rs3d-upload-png-fields" style="display:none;">
                <div class="d-flex flex-column mb-4 gap-2">
                    <label for="reality-shop-png-preview" class="form-label fw-semibold"><?php echo esc_html__("Select PNG Frames (360°) (Required):", "reality-shop-3d"); ?></label>
                    <div class="input-group">
                        <button type="button" id="reality-shop-png-button" class="btn btn-primary px-4">
                            📁 <?php echo esc_html__("Select PNG Frames", "reality-shop-3d"); ?>
                        </button>
                        <input type="text" id="reality-shop-png-preview" readonly class="form-control border-start-0"
                               placeholder="<?php echo esc_attr__("PNG frames will appear here", "reality-shop-3d"); ?>" />
                        <button type="button" id="reality-shop-png-clear" class="btn btn-outline-danger px-3">
                            ✖ <?php echo esc_html__("Clear", "reality-shop-3d"); ?>
                        </button>
                    </div>
                    <textarea id="reality-shop-png-list" readonly class="form-control mt-2" rows="3" placeholder="<?php echo esc_attr__("Selected frames (ordered by filename)", "reality-shop-3d"); ?>"></textarea>
                    <div id="reality-shop-png-thumbs" class="d-flex flex-wrap gap-2 mt-2"></div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" value="1" id="reality-shop-png-reverse" name="reality_shop_png_reverse">
                        <label class="form-check-label" for="reality-shop-png-reverse">
                            <?php echo esc_html__("Reverse rotation direction", "reality-shop-3d"); ?>
                        </label>
                    </div>
                    <small class="text-muted"><?php echo esc_html__("Tip: Upload 12–36 frames for smoother rotation (5–6 works for testing).", "reality-shop-3d"); ?></small>
                </div>
            </div>

            <!-- Name -->
            <div class="mb-4">
                <label for="reality-shop-name" class="form-label fw-semibold">
                    <?php echo esc_html__("Enter a name for the files:", "reality-shop-3d"); ?>
                </label>
                <input type="text" id="reality-shop-name" name="reality_shop_name" class="form-control"
                       placeholder="<?php echo esc_attr__("Enter name", "reality-shop-3d"); ?>" required />
            </div>

            <div class="text-center px-2">
                <?php submit_button(esc_html__("💾 Save", "reality-shop-3d"), 'btn btn-success px-5 py-2 fw-bold shadow-sm'); ?>
            </div>
        </div>
    </form>
</div>
<div class="tab-pane fade" id="tab3">
                <div class="d-flex gap-5">
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                      <h5 class="card-title">
                        <?php
                        echo __('AR', 'reality-shop-3d');
                        ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                      <h5 class="card-title">
                            <?php
                            echo __('Try on glasses', 'reality-shop-3d');
                            ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                        <h5 class="card-title">
                            <?php
                            echo __('Try on Try on clothes', 'reality-shop-3d');
                            ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// پاک کردن شورت‌کد از متای محصولات
function reality_shop_clear_product_meta($shortcode) {
    // دریافت تمامی محصولات
    $args = [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ];
    $products = get_posts($args);

    // بررسی متای محصولات
    foreach ($products as $product_id) {
        $product_shortcode = get_post_meta($product_id, '_reality_shop_shortcode', true);
        if ($product_shortcode === $shortcode) {
            // پاک کردن متای محصول
            delete_post_meta($product_id, '_reality_shop_shortcode');
        }
    }
}

// بارگذاری اسکریپت‌ها و استایل‌ها
// Admin assets (only plugin pages)
add_action('admin_enqueue_scripts', 'reality_shop_3d_enqueue_scripts');
function reality_shop_3d_enqueue_scripts($hook) {
    $allowed_hooks = [
        'toplevel_page_3D',
        '3D_page_reality-shop-settings',
        '3D_page_reality-shop-premium',
        '3D_page_reality-shop-support',
        '3d_page_reality-shop-settings',
        '3d_page_reality-shop-premium',
        '3d_page_reality-shop-support',
    ];

    if (!in_array($hook, $allowed_hooks, true)) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_style(
        'rs3d-admin-style',
        RS3D_PLUGIN_URL . 'assets/css/reality-shop-3d.css',
        [],
        RS3D_VERSION
    );

    // Bootstrap (scoped to plugin admin pages to avoid conflicts)
    wp_enqueue_style('rs3d-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css', [], '5.3.3');
    wp_enqueue_style('rs3d-bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css', [], '1.11.3');
    wp_enqueue_script('rs3d-bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', ['jquery'], '5.3.3', true);

    wp_enqueue_script(
        'rs3d-admin-upload',
        RS3D_PLUGIN_URL . 'assets/js/reality-shop-3d.js',
        ['jquery'],
        RS3D_VERSION,
        true
    );

    wp_enqueue_script(
        'rs3d-admin-usdz',
        RS3D_PLUGIN_URL . 'assets/js/reality-shop-3d-USDZ.js',
        ['jquery'],
        RS3D_VERSION,
        true
    );

    wp_enqueue_script(
        'rs3d-png360-admin',
        RS3D_PLUGIN_URL . 'assets/js/reality-shop-3d-png360-admin.js',
        ['jquery'],
        RS3D_VERSION,
        true
    );

    // Settings AJAX helper
    wp_enqueue_script(
        'rs3d-settings',
        RS3D_PLUGIN_URL . 'assets/js/reality-shop-settings.js',
        [],
        RS3D_VERSION,
        true
    );

    wp_localize_script('rs3d-settings', 'realityShopSettings', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('rs3d_settings_nonce'),
    ]);
}
/**
 * Elementor Editor helpers: detect selected item type (3D vs PNG360) and hide irrelevant controls.
 */
add_action('elementor/editor/after_enqueue_scripts', function () {
    wp_enqueue_script(
        'rs3d-elementor-editor',
        RS3D_PLUGIN_URL . 'assets/js/rs3d-elementor-editor.js',
        array('jquery'),
        '1.0.0',
        true
    );

    wp_localize_script('rs3d-elementor-editor', 'RS3DEditor', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('rs3d_item_type_nonce'),
    ));
});

add_action('wp_ajax_rs3d_get_item_type', function () {
    check_ajax_referer('rs3d_item_type_nonce', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'Forbidden'), 403);
    }

    $id = isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';
    if ($id === '') {
        wp_send_json_error(array('message' => 'Missing id'), 400);
    }

    $items = get_option('reality_shop_files', array());
    $type = '';

    if (is_array($items)) {
        foreach ($items as $it) {
            if (!is_array($it) || empty($it['id'])) {
                continue;
            }
            if ((string) $it['id'] === (string) $id) {
                $type = isset($it['type']) ? (string) $it['type'] : '3d';
                if ($type !== 'png360') {
                    $type = '3d';
                }
                break;
            }
        }
    }

    wp_send_json_success(array(
        'type' => $type,
    ));
});

/**
 * Admin menu icon tweak: make the bitmap icon match WP menu icon tone.
 */
add_action('admin_head', function () {
    echo '<style>
#adminmenu .toplevel_page_3D .wp-menu-image img{opacity:.55;filter:grayscale(1) brightness(1.6) contrast(.9);}
#adminmenu .toplevel_page_3D.current .wp-menu-image img,
#adminmenu .toplevel_page_3D:hover .wp-menu-image img{opacity:1;filter:none;}
</style>';
}, 20);
