<?php
// افزودن متاباکس سفارشی به صفحه ویرایش محصولات
add_action('add_meta_boxes', 'reality_shop_add_shortcode_metabox');
function reality_shop_add_shortcode_metabox() {
    add_meta_box(
        'reality_shop_shortcode_metabox',
        esc_html__('Reality Shop 3D Item', 'reality-shop-3d'),
        'reality_shop_shortcode_metabox_callback',
        'product',
        'side',
        'default'
    );
}

// تابع نمایش محتوای متاباکس
function reality_shop_shortcode_metabox_callback($post) {
    // تولید nonce برای امنیت
    wp_nonce_field('reality_shop_save_shortcode_nonce', 'reality_shop_nonce');

    // دریافت مقدار ذخیره‌شده (اگر وجود دارد)
    $shortcode = get_post_meta($post->ID, '_reality_shop_shortcode', true);

    // Display select field
    $files = get_option('reality_shop_files', []);
    $selected = is_string($shortcode) ? trim($shortcode) : '';
    // If a legacy comma-separated list was saved, take the first item
    if ($selected !== '' && strpos($selected, ',') !== false) {
        $parts = array_map('trim', explode(',', $selected));
        $selected = !empty($parts) ? (string)$parts[0] : '';
    }

    echo '<label for="reality_shop_shortcode">' . esc_html__('Choose Item:', 'reality-shop-3d') . '</label>';
    echo '<select id="reality_shop_shortcode" name="reality_shop_shortcode" style="width:100%; margin-top:5px;">';
    echo '<option value="">' . esc_html__('-- None --', 'reality-shop-3d') . '</option>';
    if (is_array($files)) {
        foreach ($files as $file) {
            if (!is_array($file) || empty($file['id'])) { continue; }
            $id = (string) $file['id'];
            $name = !empty($file['name']) ? (string) $file['name'] : $id;
            $type = !empty($file['type']) ? (string) $file['type'] : '3d';
            $type_label = ($type === 'png360') ? 'PNG 360' : '3D';
            $label = $name . ' — ' . $type_label;
            echo '<option value="' . esc_attr($id) . '" ' . selected($selected, $id, false) . '>' . esc_html($label) . '</option>';
        }
    }
    echo '</select>';
    echo '<p class="description">' . esc_html__('Select the saved item you want to associate with this product.', 'reality-shop-3d') . '</p>';
}

// ذخیره مقدار واردشده در متاباکس
add_action('save_post', 'reality_shop_save_shortcode_metabox');
function reality_shop_save_shortcode_metabox($post_id) {
    // بررسی نوع پست و قابلیت ذخیره
    if (get_post_type($post_id) !== 'product') {
        return;
    }

    // بررسی nonce برای امنیت
    if (!isset($_POST['reality_shop_nonce']) || !wp_verify_nonce($_POST['reality_shop_nonce'], 'reality_shop_save_shortcode_nonce')) {
        return;
    }

    // جلوگیری از ذخیره‌سازی خودکار
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // بررسی دسترسی کاربر برای ویرایش پست
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // ذخیره مقدار واردشده در متای محصول
    if (isset($_POST['reality_shop_shortcode'])) {
        update_post_meta($post_id, '_reality_shop_shortcode', sanitize_text_field($_POST['reality_shop_shortcode']));
    }
}
