<?php
defined('ABSPATH') || exit;

function author_theme_home_font_choices() {
    return [
        'allura' => [__('Allura (handwritten)', 'author-theme'), 'Allura, Georgia, serif'],
        'cormorant' => [__('Cormorant Garamond (serif)', 'author-theme'), 'Cormorant, Georgia, serif'],
        'georgia' => [__('Georgia (serif)', 'author-theme'), 'Georgia, serif'],
        'inter' => [__('Inter (sans serif)', 'author-theme'), 'Inter, system-ui, sans-serif'],
    ];
}

function author_theme_add_description_control($customizer, $section, $id, $label, $description) {
    $customizer->add_setting($id, ['default' => '', 'sanitize_callback' => 'wp_kses_post']);
    $customizer->add_control($id, [
        'section' => $section, 'label' => $label, 'description' => $description, 'type' => 'textarea',
    ]);
}

add_action('customize_register', function ($customizer) {
    $section = 'author_theme_typography';
    $customizer->add_section($section, [
        'title' => __('Typography', 'author-theme'), 'priority' => 36,
        'description' => __('These controls change homepage headings only. They do not change paragraph text or chapter typography.', 'author-theme'),
    ]);
    $choices = array_map(static function ($font) { return $font[0]; }, author_theme_home_font_choices());
    foreach ([
        'h1' => [__('Homepage title (H1)', 'author-theme'), 'allura'],
        'headings' => [__('Homepage section and card headings (H2–H3)', 'author-theme'), 'cormorant'],
    ] as $key => [$label, $default]) {
        $id = 'author_home_font_' . $key;
        $customizer->add_setting($id, [
            'default' => $default,
            'sanitize_callback' => static function ($value) use ($choices, $default) {
                return is_string($value) && isset($choices[$value]) ? $value : $default;
            },
        ]);
        $customizer->add_control($id, ['section' => $section, 'label' => $label, 'type' => 'select', 'choices' => $choices]);
    }

    author_theme_add_description_control(
        $customizer, 'author_theme_about', 'author_about_short_bio',
        __('Short bio (homepage)', 'author-theme'),
        __('Shown in full. If blank, the homepage only uses an existing manually written excerpt, never an automatic one.', 'author-theme')
    );
    author_theme_add_description_control(
        $customizer, 'author_theme_about', 'author_about_long_bio',
        __('Long bio (About page)', 'author-theme'),
        __('Leave blank to show the About page content from the page editor.', 'author-theme')
    );

    $books = get_posts([
        'post_type' => 'book', 'post_status' => 'publish', 'has_password' => false,
        'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC',
    ]);
    if (!$books) {
        return;
    }
    $section = 'author_theme_book_descriptions';
    $customizer->add_section($section, ['title' => __('Book Descriptions', 'author-theme')]);
    foreach ($books as $book) {
        $label = wp_strip_all_tags(get_the_title($book));
        author_theme_add_description_control(
            $customizer, $section, 'author_book_short_' . $book->ID,
            sprintf(__('%s: Short description (homepage)', 'author-theme'), $label),
            __('Shown in full when this book is featured. Leave blank to use the book’s manually written excerpt.', 'author-theme')
        );
        author_theme_add_description_control(
            $customizer, $section, 'author_book_long_' . $book->ID,
            sprintf(__('%s: Long synopsis (book page)', 'author-theme'), $label),
            __('Leave blank to use the full text from the book editor.', 'author-theme')
        );
    }
});

function author_theme_home_short_description($post, $kind) {
    if (!$post || !empty($post->post_password)) {
        return '';
    }
    $id = 'book' === $kind ? 'author_book_short_' . $post->ID : 'author_about_short_bio';
    $description = trim(get_theme_mod($id, ''));
    if ($description === '') {
        $description = strip_shortcodes($post->post_excerpt);
    }
    return $description;
}

function author_theme_description_html($description) {
    return wp_kses_post(wpautop($description));
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }
    $fonts = author_theme_home_font_choices();
    $h1 = get_theme_mod('author_home_font_h1', 'allura');
    $headings = get_theme_mod('author_home_font_headings', 'cormorant');
    $h1_family = ($fonts[$h1] ?? $fonts['allura'])[1];
    $heading_family = ($fonts[$headings] ?? $fonts['cormorant'])[1];
    $h1_size = 'allura' === $h1 ? 'clamp(3.75rem, 19vw, 8rem)' : 'clamp(2.8rem, 9vw, 6rem)';
    wp_add_inline_style('author-theme-homepage', '.author-home{--home-h1-font:' . $h1_family .
        ';--home-heading-font:' . $heading_family . ';--home-h1-size:' . $h1_size . '}');
}, 20);
