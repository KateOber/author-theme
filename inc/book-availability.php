<?php
// Independent of editorial status and the optional ebook shop.
function author_theme_book_is_external($book_id) {
    return 'external' === get_post_meta($book_id, '_author_reading_mode', true);
}

function author_theme_chapter_is_preview($chapter_id) {
    return '1' === get_post_meta($chapter_id, '_author_preview_chapter', true);
}

function author_theme_book_availability_label($book_id) {
    if (author_theme_book_is_external($book_id)) {
        return __('Preview / Buy the book', 'author-theme');
    }
    return author_theme_book_chapters($book_id) ? __('Read online', 'author-theme') : '';
}

add_action('add_meta_boxes_book', function () {
    add_meta_box('author-reading-availability', __('Reading Availability', 'author-theme'), function ($post) {
        wp_nonce_field('author_save_reading_availability', 'author_reading_nonce');
        $external = author_theme_book_is_external($post->ID);
        ?>
        <p><label for="author-reading-mode"><?php esc_html_e('Reading mode', 'author-theme'); ?></label>
        <select id="author-reading-mode" name="author_reading_mode" class="widefat">
            <option value="full" <?php selected(!$external); ?>><?php esc_html_e('Read online — all published chapters', 'author-theme'); ?></option>
            <option value="external" <?php selected($external); ?>><?php esc_html_e('Preview only — buy elsewhere', 'author-theme'); ?></option>
        </select></p>
        <p class="description"><?php esc_html_e('Mark sample chapters as Public Preview. Switching to preview-only makes other published chapters private (not deleted). Switching back restores chapters automatically made private by this setting. Drafts and previously private chapters are left alone.', 'author-theme'); ?></p>
        <p class="description"><?php esc_html_e('Enter the retailer or checkout URL in the Ebook Shop box. Keep the book description as a synopsis, not the full manuscript.', 'author-theme'); ?></p>
        <?php if ($external && !author_theme_ebook_url($post->ID)) : ?>
            <p><strong><?php esc_html_e('Add a purchase URL to show a Buy the Book button.', 'author-theme'); ?></strong></p>
        <?php endif; ?>
        <?php
    }, 'book', 'side');
});

add_action('add_meta_boxes_chapter', function () {
    add_meta_box('author-preview-chapter', __('Public Preview', 'author-theme'), function ($post) {
        wp_nonce_field('author_save_preview_chapter', 'author_preview_nonce');
        ?>
        <label><input type="checkbox" name="author_preview_chapter" value="1" <?php checked(author_theme_chapter_is_preview($post->ID)); ?>>
        <?php esc_html_e('Keep this chapter publicly readable in preview-only mode', 'author-theme'); ?></label>
        <p class="description"><?php esc_html_e('Publish only the sample text you intend to share. If this chapter was automatically made private, marking it as a preview restores its published status.', 'author-theme'); ?></p>
        <?php
    }, 'chapter', 'side');
});

function author_theme_sync_chapter_availability($chapter_id) {
    static $running = [];
    if (isset($running[$chapter_id]) || wp_is_post_revision($chapter_id) || wp_is_post_autosave($chapter_id)
        || 'chapter' !== get_post_type($chapter_id)) {
        return;
    }
    $book_id = absint(get_post_meta($chapter_id, 'book_id', true));
    if ('book' !== get_post_type($book_id)) {
        return;
    }
    $status = get_post_status($chapter_id);
    $hidden = author_theme_book_is_external($book_id) && !author_theme_chapter_is_preview($chapter_id);
    $managed = '1' === get_post_meta($chapter_id, '_author_availability_private', true);
    $running[$chapter_id] = true;
    try {
        if ($hidden && 'publish' === $status) {
            update_post_meta($chapter_id, '_author_availability_private', '1');
            $result = wp_update_post(['ID' => $chapter_id, 'post_status' => 'private'], true);
            if (is_wp_error($result) || !$result) {
                delete_post_meta($chapter_id, '_author_availability_private');
            }
        } elseif (!$hidden && $managed && 'private' === $status) {
            $result = wp_update_post(['ID' => $chapter_id, 'post_status' => 'publish'], true);
            if (!is_wp_error($result) && $result) {
                delete_post_meta($chapter_id, '_author_availability_private');
            }
        } elseif ($managed && 'private' !== $status) {
            delete_post_meta($chapter_id, '_author_availability_private');
        }
    } finally {
        unset($running[$chapter_id]);
    }
}

add_action('save_post_book', function ($post_id) {
    $nonce = $_POST['author_reading_nonce'] ?? '';
    $mode = $_POST['author_reading_mode'] ?? '';
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || !current_user_can('edit_post', $post_id)
        || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'author_save_reading_availability')
        || !in_array($mode, ['full', 'external'], true)) {
        return;
    }
    update_post_meta($post_id, '_author_reading_mode', $mode);
    $chapter_ids = get_posts([
        'post_type' => 'chapter', 'post_status' => ['publish', 'private'], 'numberposts' => -1,
        'fields' => 'ids', 'meta_query' => [['key' => 'book_id', 'value' => $post_id]],
    ]);
    foreach ($chapter_ids as $chapter_id) {
        author_theme_sync_chapter_availability($chapter_id);
    }
}, 30);

add_action('save_post_chapter', function ($post_id) {
    $nonce = $_POST['author_preview_nonce'] ?? '';
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if (is_string($nonce) && wp_verify_nonce(wp_unslash($nonce), 'author_save_preview_chapter') && current_user_can('edit_post', $post_id)) {
        if (isset($_POST['author_preview_chapter']) && '1' === $_POST['author_preview_chapter']) {
            update_post_meta($post_id, '_author_preview_chapter', '1');
        } else {
            delete_post_meta($post_id, '_author_preview_chapter');
        }
    }
    author_theme_sync_chapter_availability($post_id);
}, 40);
add_action('rest_after_insert_chapter', function ($post) {
    author_theme_sync_chapter_availability($post->ID);
});
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    // Scheduled publication may not fire the normal save_post hook.
    if ('chapter' === $post->post_type && 'publish' === $new_status && 'future' === $old_status) {
        author_theme_sync_chapter_availability($post->ID);
    }
}, 20, 3);

// Defense in depth for a chapter accidentally left public by a failed status update.
add_action('template_redirect', function () {
    if (!is_singular('chapter')) {
        return;
    }
    $chapter_id = get_queried_object_id();
    $book_id = absint(get_post_meta($chapter_id, 'book_id', true));
    if (author_theme_book_is_external($book_id) && !author_theme_chapter_is_preview($chapter_id) && !current_user_can('edit_post', $chapter_id)) {
        nocache_headers();
        wp_safe_redirect(get_permalink($book_id));
        exit;
    }
}, 2);
