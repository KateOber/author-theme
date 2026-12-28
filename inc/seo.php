<?php
/** Search metadata for the author theme. WordPress retains canonical and robots control. */
defined('ABSPATH') || exit;

function author_theme_seo_enabled() {
    // Defer to a dedicated SEO plugin, if the site adds one later.
    $plugin = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || defined('SLIM_SEO_VER');
    return (bool) apply_filters('author_theme_seo_enabled', !$plugin);
}

function author_theme_seo_post_types() {
    return ['post', 'page', 'book', 'chapter', 'short_story', 'character', 'location', 'artwork', 'playlist'];
}

function author_theme_seo_plain($value) {
    if (!is_string($value)) {
        return '';
    }
    $text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($value), true), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
}

/** Shorten generated metadata, not the visible page copy or manual SEO text. */
function author_theme_seo_summary($value, $limit = 160) {
    $text = author_theme_seo_plain($value);
    $clip = wp_html_excerpt($text, $limit, '');
    if ($clip === $text) {
        return $text;
    }
    $sentences = preg_split('/(?<=[.!?])\s+/u', $text) ?: [];
    $whole = '';
    foreach ($sentences as $sentence) {
        $candidate = trim($whole . ' ' . $sentence);
        if (wp_html_excerpt($candidate, $limit, '') !== $candidate) {
            break;
        }
        $whole = $candidate;
    }
    if (strlen($whole) >= 90) {
        return $whole;
    }
    $clip = wp_html_excerpt($text, $limit - 1, '');
    $words = preg_replace('/\s+\S*$/u', '', $clip);
    return rtrim($words ?: $clip, " \t\n\r\0\x0B,;:-") . '…';
}

function author_theme_seo_first_text($values) {
    foreach ($values as $value) {
        if ('' !== author_theme_seo_plain($value)) {
            return $value;
        }
    }
    return '';
}

function author_theme_seo_public_post($post) {
    if (!($post instanceof WP_Post) || 'publish' !== $post->post_status || !empty($post->post_password)
        || !in_array($post->post_type, author_theme_seo_post_types(), true)) {
        return false;
    }
    if ('chapter' === $post->post_type) {
        $book = author_theme_chapter_book($post->ID);
        return $book && 'book' === $book->post_type && author_theme_seo_public_post($book)
            && (!author_theme_book_is_external($book->ID) || author_theme_chapter_is_preview($post->ID));
    }
    return true;
}

function author_theme_seo_is_about($post) {
    return 'page' === $post->post_type && ('about' === $post->post_name || 'page-about.php' === get_page_template_slug($post));
}

function author_theme_seo_post_defaults($post) {
    $name = author_theme_seo_plain(get_bloginfo('name'));
    $title = author_theme_seo_plain(get_the_title($post));
    $image = (int) get_post_thumbnail_id($post);
    $description = author_theme_seo_first_text([$post->post_excerpt, $post->post_content]);
    $type = 'website';

    if ('book' === $post->post_type) {
        $description = author_theme_seo_first_text([
            get_theme_mod('author_book_short_' . $post->ID, ''), $post->post_excerpt,
            get_theme_mod('author_book_long_' . $post->ID, ''), $post->post_content,
        ]);
        $title = sprintf(__('%1$s by %2$s', 'author-theme'), $title, $name);
        $type = 'book';
    } elseif ('chapter' === $post->post_type) {
        // Never use chapter prose as a generated search snippet, even for public samples.
        $book = author_theme_chapter_book($post->ID);
        if ($book && author_theme_seo_public_post($book)) {
            $book_title = author_theme_seo_plain(get_the_title($book));
            $description = sprintf(__('Read %1$s of %2$s by %3$s. Continue the story and explore the other chapters.', 'author-theme'), $title, $book_title, $name);
            $title = sprintf(__('%1$s – %2$s | %3$s', 'author-theme'), $book_title, $title, $name);
            $image = $image ?: (int) get_post_thumbnail_id($book);
        } else {
            $description = sprintf(__('Read %1$s by %2$s.', 'author-theme'), $title, $name);
            $title .= ' | ' . $name;
        }
        $type = 'article';
    } elseif (author_theme_seo_is_about($post)) {
        $description = author_theme_seo_first_text([
            get_theme_mod('author_about_short_bio', ''), $post->post_excerpt,
            get_theme_mod('author_about_long_bio', ''), $post->post_content,
        ]);
        $title = sprintf(__('About %s', 'author-theme'), $name);
    } else {
        $title .= ' | ' . $name;
        if (in_array($post->post_type, ['post', 'short_story'], true)) {
            $type = 'article';
        }
    }

    return [
        'title' => $title,
        'description' => author_theme_seo_summary($description),
        'image_id' => $image,
        'type' => $type,
    ];
}

function author_theme_seo_post_data($post) {
    $data = author_theme_seo_post_defaults($post);
    foreach (['title', 'description'] as $field) {
        $override = author_theme_seo_plain(get_post_meta($post->ID, '_author_seo_' . $field, true));
        if ('' !== $override) {
            $data[$field] = $override;
        }
    }
    $data['url'] = wp_get_canonical_url($post) ?: get_permalink($post);
    return $data;
}

function author_theme_seo_home_data() {
    $name = author_theme_seo_plain(get_bloginfo('name'));
    $tagline = author_theme_seo_plain(get_bloginfo('description'));
    if ('Just another WordPress site' === $tagline) {
        $tagline = '';
    }
    $featured = author_theme_home_featured_book();
    $about = author_theme_home_page('about');
    $bio = $about && author_theme_seo_public_post($about) ? author_theme_home_short_description($about, 'author') : '';
    $book = $featured && author_theme_seo_public_post($featured) ? author_theme_home_short_description($featured, 'book') : '';
    $description = author_theme_seo_plain(get_theme_mod('author_seo_home_description', ''));
    if ('' === $description) {
        $description = author_theme_seo_summary(author_theme_seo_first_text([$bio, $book, $tagline]));
    }
    $title = author_theme_seo_plain(get_theme_mod('author_seo_home_title', ''));
    return [
        'title' => $title ?: ($tagline ? $name . ' | ' . $tagline : $name),
        'description' => $description,
        'image_id' => (int) get_theme_mod('author_seo_default_image', 0) ?: (int) get_theme_mod('author_home_hero_image', 0),
        'url' => home_url('/'),
        'type' => 'website',
    ];
}

function author_theme_seo_context() {
    if (!author_theme_seo_enabled() || is_admin() || is_feed() || is_preview() || is_404() || is_search()
        || is_embed() || is_paged() || is_page('my-library')
        || (function_exists('bbp_is_single_user') && bbp_is_single_user())) {
        return [];
    }
    if (is_front_page()) {
        return author_theme_seo_home_data();
    }
    if (is_singular()) {
        $post = get_queried_object();
        return author_theme_seo_public_post($post) ? author_theme_seo_post_data($post) : [];
    }
    $name = author_theme_seo_plain(get_bloginfo('name'));
    if (is_home()) {
        $blog = get_post((int) get_option('page_for_posts'));
        if ($blog && author_theme_seo_public_post($blog)) {
            $data = author_theme_seo_post_data($blog);
            if ('' === $data['description']) {
                $data['description'] = sprintf(__('Read writing updates, book news and articles by %s.', 'author-theme'), $name);
            }
            return $data;
        }
        return [];
    }
    if (is_post_type_archive(['book', 'short_story']) && !author_theme_book_filter()) {
        $short = is_post_type_archive('short_story');
        $label = $short ? __('Short Stories', 'author-theme') : __('Books', 'author-theme');
        return [
            'title' => $label . ' | ' . $name,
            'description' => $short ? sprintf(__('Explore short fiction by %s.', 'author-theme'), $name)
                : sprintf(__('Discover novels by %s, explore the characters and worlds, and start reading.', 'author-theme'), $name),
            'image_id' => 0,
            'url' => get_post_type_archive_link($short ? 'short_story' : 'book'),
            'type' => 'website',
        ];
    }
    return [];
}

add_filter('pre_get_document_title', function ($title) {
    if ('' !== $title) {
        return $title;
    }
    $data = author_theme_seo_context();
    // Core returns pre_get_document_title verbatim, so escape this replacement.
    return !empty($data['title']) ? esc_html($data['title']) : $title;
}, 20);

function author_theme_seo_image($id, $title) {
    $ids = array_unique(array_filter([(int) $id, (int) get_theme_mod('author_seo_default_image', 0), (int) get_theme_mod('author_home_hero_image', 0)]));
    foreach ($ids as $attachment_id) {
        $image = wp_get_attachment_image_src($attachment_id, 'large');
        if ($image) {
            return ['url' => $image[0], 'width' => (int) $image[1], 'height' => (int) $image[2],
                'alt' => author_theme_seo_plain(get_post_meta($attachment_id, '_wp_attachment_image_alt', true)) ?: $title];
        }
    }
    $icon = get_site_icon_url(512);
    return $icon ? ['url' => $icon, 'width' => 0, 'height' => 0, 'alt' => author_theme_seo_plain(get_bloginfo('name'))] : [];
}

function author_theme_seo_meta($attribute, $key, $value) {
    if ('' === (string) $value) {
        return;
    }
    printf("<meta %s=\"%s\" content=\"%s\">\n", esc_attr($attribute), esc_attr($key), esc_attr($value));
}

add_action('wp_head', function () {
    $data = author_theme_seo_context();
    if (!$data || empty($data['title'])) {
        return;
    }
    author_theme_seo_meta('name', 'description', $data['description']);
    foreach (['title' => $data['title'], 'description' => $data['description'], 'type' => $data['type'], 'url' => esc_url_raw($data['url']), 'site_name' => get_bloginfo('name')] as $key => $value) {
        author_theme_seo_meta('property', 'og:' . $key, $value);
    }
    $image = author_theme_seo_image($data['image_id'], $data['title']);
    $card = !empty($image['height']) && $image['width'] / $image['height'] >= 1.2 ? 'summary_large_image' : 'summary';
    author_theme_seo_meta('name', 'twitter:card', $card);
    author_theme_seo_meta('name', 'twitter:title', $data['title']);
    author_theme_seo_meta('name', 'twitter:description', $data['description']);
    if ($image) {
        author_theme_seo_meta('property', 'og:image', esc_url_raw($image['url']));
        if ($image['width'] && $image['height']) {
            author_theme_seo_meta('property', 'og:image:width', $image['width']);
            author_theme_seo_meta('property', 'og:image:height', $image['height']);
        }
        author_theme_seo_meta('property', 'og:image:alt', $image['alt']);
        author_theme_seo_meta('name', 'twitter:image', esc_url_raw($image['url']));
        author_theme_seo_meta('name', 'twitter:image:alt', $image['alt']);
    }
}, 6);

add_action('customize_register', function ($customizer) {
    if (!author_theme_seo_enabled()) {
        return;
    }
    $section = 'author_theme_seo';
    $customizer->add_section($section, ['title' => __('Search & Social (SEO)', 'author-theme')]);
    $customizer->add_setting('author_seo_home_title', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
    $customizer->add_control('author_seo_home_title', [
        'section' => $section, 'label' => __('Homepage search title', 'author-theme'), 'type' => 'text',
        'description' => __('Optional. Leave blank to use the site title and tagline. This does not change the homepage heading.', 'author-theme'),
    ]);
    $customizer->add_setting('author_seo_home_description', ['default' => '', 'sanitize_callback' => 'sanitize_textarea_field']);
    $customizer->add_control('author_seo_home_description', [
        'section' => $section, 'label' => __('Homepage search description', 'author-theme'), 'type' => 'textarea',
        'description' => __('Optional. Aim for a concise one- or two-sentence summary. Leave blank to generate from your author bio or featured book.', 'author-theme'),
    ]);
    $customizer->add_setting('author_seo_default_image', ['default' => 0, 'sanitize_callback' => 'absint']);
    $customizer->add_control(new WP_Customize_Media_Control($customizer, 'author_seo_default_image', [
        'section' => $section, 'label' => __('Default social sharing image', 'author-theme'), 'mime_type' => 'image',
        'description' => __('Used on the homepage and when a post or book has no featured image. Leave empty to use the homepage artwork.', 'author-theme'),
    ]));
});

add_action('add_meta_boxes', function ($type) {
    if (!author_theme_seo_enabled() || !in_array($type, author_theme_seo_post_types(), true)) {
        return;
    }
    add_meta_box('author-seo', __('Search & Social (SEO)', 'author-theme'), function ($post) {
        wp_nonce_field('author_theme_save_seo', 'author_theme_seo_nonce');
        $defaults = author_theme_seo_post_defaults($post);
        $title = get_post_meta($post->ID, '_author_seo_title', true);
        $description = get_post_meta($post->ID, '_author_seo_description', true);
        ?>
        <p class="description"><?php esc_html_e('Optional overrides. These affect search and sharing previews, not the visible title or text. Search engines may choose a different snippet.', 'author-theme'); ?></p>
        <p><label for="author-seo-title-input"><strong><?php esc_html_e('Search title', 'author-theme'); ?></strong></label><br>
            <input type="text" class="widefat" id="author-seo-title-input" name="author_seo_title" placeholder="<?php echo esc_attr($defaults['title']); ?>" value="<?php echo esc_attr($title); ?>"></p>
        <p><label for="author-seo-description"><strong><?php esc_html_e('Meta description', 'author-theme'); ?></strong></label><br>
            <textarea class="widefat" rows="3" id="author-seo-description" name="author_seo_description" placeholder="<?php echo esc_attr($defaults['description']); ?>"><?php echo esc_textarea($description); ?></textarea></p>
        <p class="description"><?php esc_html_e('Social cards use the featured image (a chapter falls back to its book cover) or the default social image in the Customizer.', 'author-theme'); ?></p>
        <?php
    }, $type, 'normal', 'default');
});

add_action('save_post', function ($post_id, $post) {
    if (!in_array($post->post_type, author_theme_seo_post_types(), true) || wp_is_post_autosave($post_id)
        || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
        return;
    }
    $nonce = $_POST['author_theme_seo_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'author_theme_save_seo')) {
        return;
    }
    foreach (['title' => 'sanitize_text_field', 'description' => 'sanitize_textarea_field'] as $field => $sanitize) {
        $raw = $_POST['author_seo_' . $field] ?? null;
        if (!is_string($raw)) {
            continue;
        }
        $value = $sanitize(wp_unslash($raw));
        if ('' === trim($value)) {
            delete_post_meta($post_id, '_author_seo_' . $field);
        } else {
            update_post_meta($post_id, '_author_seo_' . $field, $value);
        }
    }
}, 10, 2);
