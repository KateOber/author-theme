<?php

function author_theme_external_url($value) {
    if (!is_string($value) || !preg_match('~^https?://~i', trim($value))) {
        return '';
    }

    $url = esc_url_raw(trim($value), ['https', 'http']);
    return wp_parse_url($url, PHP_URL_HOST) ? $url : '';
}

function author_theme_tip_url() {
    return author_theme_external_url(get_theme_mod('author_kofi_tip_url'));
}

function author_theme_ebook_url($book_id) {
    return author_theme_external_url(get_post_meta($book_id, '_author_ebook_checkout_url', true));
}

add_action('customize_register', function ($customizer) {
    $customizer->add_section('author_shop_support', ['title' => __('Shop & Support', 'author-theme')]);
    $customizer->add_setting('author_kofi_tip_url', [
        'default' => '',
        'sanitize_callback' => 'author_theme_external_url',
    ]);
    $customizer->add_control('author_kofi_tip_url', [
        'section' => 'author_shop_support',
        'label' => __('Ko-fi tip page URL', 'author-theme'),
        'type' => 'url',
    ]);
});

add_action('add_meta_boxes_book', function () {
    add_meta_box('author-ebook-shop', __('Ebook Shop', 'author-theme'), function ($post) {
        wp_nonce_field('author_save_ebook_shop', 'author_ebook_shop_nonce');
        ?>
        <p>
            <label for="author-ebook-checkout"><?php esc_html_e('Retailer / ebook checkout URL', 'author-theme'); ?></label>
            <input class="widefat" type="url" id="author-ebook-checkout" name="author_ebook_checkout_url"
                value="<?php echo esc_attr(author_theme_ebook_url($post->ID)); ?>">
        </p>
        <p class="description"><?php esc_html_e('Link to a retailer, publisher, or hosted ebook checkout.', 'author-theme'); ?></p>
        <p>
            <label for="author-ebook-price"><?php esc_html_e('Price display (optional)', 'author-theme'); ?></label>
            <input class="widefat" type="text" id="author-ebook-price" name="author_ebook_price"
                value="<?php echo esc_attr(get_post_meta($post->ID, '_author_ebook_price', true)); ?>">
        </p>
        <?php
    }, 'book');
});

add_action('save_post_book', function ($post_id) {
    $nonce = $_POST['author_ebook_shop_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'author_save_ebook_shop')
        || wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)
        || !current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = [
        'author_ebook_checkout_url' => 'author_theme_external_url',
        'author_ebook_price' => 'sanitize_text_field',
    ];
    foreach ($fields as $key => $sanitize) {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            continue;
        }
        $value = $sanitize(wp_unslash($_POST[$key]));
        if ('' === $value) {
            delete_post_meta($post_id, '_' . $key);
        } else {
            update_post_meta($post_id, '_' . $key, wp_slash($value));
        }
    }
});
