<?php
function author_theme_palette_fields() {
    return [
        'paper' => ['#f7f7f8', '#fbf1e5', __('Page background', 'author-theme')],
        'surface' => ['#ffffff', '#fff6e9', __('Cards and header', 'author-theme')],
        'muted' => ['#eceef1', '#f4e4d2', __('Secondary surfaces', 'author-theme')],
        'ink' => ['#252932', '#182e37', __('Text', 'author-theme')],
        'accent' => ['#394d63', '#245464', __('Links and buttons', 'author-theme')],
        'highlight' => ['#747f90', '#bc806b', __('Decorative accent', 'author-theme')],
        'border' => ['#cbd0d7', '#d3ad94', __('Borders', 'author-theme')],
        'banner' => ['#e4e8ed', '#f1ceb5', __('Banner color', 'author-theme')],
        'banner-end' => ['#f7f7f8', '#a7aabd', __('Gradient end color', 'author-theme')],
        'button-text' => ['#ffffff', '#fff8ed', __('Button text', 'author-theme')],
        'shadow' => ['#20252b', '#654430', __('Shadows', 'author-theme')],
    ];
}
function author_theme_palette_preset($value) {
    return in_array($value, ['neutral', 'warm'], true) ? $value : 'neutral';
}
add_action('customize_register', function ($customizer) {
    $section = 'author_theme_appearance';
    $customizer->add_section($section, ['title' => __('Author Theme Appearance', 'author-theme'), 'priority' => 35]);
    $customizer->add_setting('author_palette_preset', ['default' => 'neutral', 'sanitize_callback' => 'author_theme_palette_preset']);
    $customizer->add_control('author_palette_preset', [
        'section' => $section, 'label' => __('Base palette', 'author-theme'), 'type' => 'select',
        'choices' => ['neutral' => __('Neutral', 'author-theme'), 'warm' => __('Warm', 'author-theme')],
    ]);
    foreach (author_theme_palette_fields() as $key => $field) {
        $setting = 'author_color_' . $key;
        $customizer->add_setting($setting, ['default' => '', 'sanitize_callback' => 'sanitize_hex_color']);
        $customizer->add_control(new WP_Customize_Color_Control($customizer, $setting, [
            'label' => $field[2], 'description' => __('Clear to use the selected palette color.', 'author-theme'), 'section' => $section,
        ]));
    }
    foreach (['gradient' => __('Use a banner gradient', 'author-theme'), 'texture' => __('Use decorative torn-paper panels (fixed warm texture)', 'author-theme')] as $key => $label) {
        $setting = 'author_appearance_' . $key;
        $customizer->add_setting($setting, ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean']);
        $customizer->add_control($setting, ['section' => $section, 'label' => $label, 'type' => 'checkbox']);
    }
});
add_action('wp_enqueue_scripts', function () {
    $warm = 'warm' === get_theme_mod('author_palette_preset', 'neutral');
    $rules = [];
    foreach (author_theme_palette_fields() as $key => $field) {
        $color = sanitize_hex_color(get_theme_mod('author_color_' . $key, '')) ?: $field[$warm ? 1 : 0];
        $hex = ltrim($color, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $rules[] = '--author-' . $key . ':' . $color;
        $rules[] = '--author-' . $key . '-rgb:' . implode(', ', array_map('hexdec', str_split($hex, 2)));
    }
    $rules[] = '--author-banner-fill:' . (get_theme_mod('author_appearance_gradient') ? 'linear-gradient(155deg, var(--author-banner), var(--author-banner-end))' : 'var(--author-banner)');
    if (get_theme_mod('author_appearance_texture')) {
        $rules[] = '--author-panel-texture:url("' . esc_url_raw(get_theme_file_uri('assets/torn-paper-panel.png')) . '")';
    }
    wp_add_inline_style('author-theme', ':root{' . implode(';', $rules) . '}');
}, 20);
