<?php
defined('ABSPATH') || exit;

const AUTHOR_THEME_MAINTENANCE_OPTION = 'author_theme_maintenance';

function author_theme_random_chapter_url() {
    $chapter_ids = get_posts([
        'post_type' => 'chapter',
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
        'has_password' => false,
        'orderby' => 'none',
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ]);
    $available = [];
    foreach ($chapter_ids as $chapter_id) {
        $book = author_theme_chapter_book($chapter_id);
        if (!$book || post_password_required($book)) {
            continue;
        }
        if (author_theme_book_is_external($book->ID) && !author_theme_chapter_is_preview($chapter_id)) {
            continue;
        }
        $available[] = $chapter_id;
    }
    if (!$available) {
        return '';
    }
    $chapter_id = $available[wp_rand(0, count($available) - 1)];
    return get_permalink($chapter_id) ?: '';
}

function author_theme_maintenance_settings() {
    $saved = get_option(AUTHOR_THEME_MAINTENANCE_OPTION, []);
    return wp_parse_args(is_array($saved) ? $saved : [], [
        'enabled' => false,
        'heading' => __('A quick editorial pause.', 'author-theme'),
        'message' => __('The site is getting a little rewrite. While I move things around behind the scenes, find my stories and updates elsewhere.', 'author-theme'),
    ]);
}

function author_theme_maintenance_sanitize($input) {
    if (!is_array($input)) {
        return author_theme_maintenance_settings();
    }
    $heading = isset($input['heading']) && is_string($input['heading'])
        ? sanitize_text_field($input['heading']) : '';
    $message = isset($input['message']) && is_string($input['message'])
        ? sanitize_textarea_field($input['message']) : '';
    return [
        'enabled' => !empty($input['enabled']),
        'heading' => $heading ?: __('A quick editorial pause.', 'author-theme'),
        'message' => $message ?: __('The site is getting a little rewrite. While I move things around behind the scenes, find my stories and updates elsewhere.', 'author-theme'),
    ];
}

add_action('admin_init', function () {
    register_setting('author_theme_maintenance', AUTHOR_THEME_MAINTENANCE_OPTION, [
        'type' => 'array',
        'sanitize_callback' => 'author_theme_maintenance_sanitize',
        'show_in_rest' => false,
    ]);
});

add_action('admin_menu', function () {
    add_theme_page(
        __('Maintenance page', 'author-theme'),
        __('Maintenance', 'author-theme'),
        'manage_options',
        'author-theme-maintenance',
        'author_theme_maintenance_admin_page'
    );
});

function author_theme_maintenance_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = author_theme_maintenance_settings();
    $preview_url = add_query_arg('author_maintenance_preview', '1', home_url('/'));
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Maintenance page', 'author-theme'); ?></h1>
        <p><?php esc_html_e('Visitors see a branded 503 page while administrators can continue using and viewing the website normally.', 'author-theme'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('author_theme_maintenance'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Maintenance mode', 'author-theme'); ?></th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(AUTHOR_THEME_MAINTENANCE_OPTION); ?>[enabled]" value="1" <?php checked($settings['enabled']); ?>> <?php esc_html_e('Show the maintenance page to visitors', 'author-theme'); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><label for="author-maintenance-heading"><?php esc_html_e('Heading', 'author-theme'); ?></label></th>
                    <td><input class="regular-text" type="text" id="author-maintenance-heading" name="<?php echo esc_attr(AUTHOR_THEME_MAINTENANCE_OPTION); ?>[heading]" value="<?php echo esc_attr($settings['heading']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="author-maintenance-message"><?php esc_html_e('Message', 'author-theme'); ?></label></th>
                    <td><textarea class="large-text" rows="4" id="author-maintenance-message" name="<?php echo esc_attr(AUTHOR_THEME_MAINTENANCE_OPTION); ?>[message]"><?php echo esc_textarea($settings['message']); ?></textarea></td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <p><a class="button" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview maintenance page', 'author-theme'); ?></a></p>
        <p class="description"><?php esc_html_e('The page automatically uses the site logo, theme colors, and social profiles configured for the theme. Keep at least Wattpad or another profile filled in so visitors have somewhere useful to go.', 'author-theme'); ?></p>
    </div>
    <?php
}

function author_theme_maintenance_request_is_exempt() {
    if (current_user_can('manage_options') || is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return true;
    }
    foreach (['REST_REQUEST', 'XMLRPC_REQUEST', 'WP_CLI'] as $constant) {
        if (defined($constant) && constant($constant)) {
            return true;
        }
    }
    return false;
}

add_action('template_redirect', function () {
    $settings = author_theme_maintenance_settings();
    $preview = current_user_can('manage_options') && isset($_GET['author_maintenance_preview']) && '1' === $_GET['author_maintenance_preview'];
    if ((!$settings['enabled'] && !$preview) || (!$preview && author_theme_maintenance_request_is_exempt())) {
        return;
    }
    status_header(503);
    nocache_headers();
    header('Retry-After: 3600');
    include get_theme_file_path('maintenance.php');
    exit;
}, -100);

add_action('admin_bar_menu', function ($bar) {
    if (!current_user_can('manage_options') || empty(author_theme_maintenance_settings()['enabled'])) {
        return;
    }
    $bar->add_node([
        'id' => 'author-maintenance-active',
        'title' => __('Maintenance mode is ON', 'author-theme'),
        'href' => admin_url('themes.php?page=author-theme-maintenance'),
        'meta' => ['class' => 'author-maintenance-active'],
    ]);
}, 100);

add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || empty(author_theme_maintenance_settings()['enabled'])) {
        return;
    }
    $url = admin_url('themes.php?page=author-theme-maintenance');
    printf(
        '<div class="notice notice-warning"><p><strong>%s</strong> <a href="%s">%s</a></p></div>',
        esc_html__('Maintenance mode is active for visitors.', 'author-theme'),
        esc_url($url),
        esc_html__('Review or turn it off', 'author-theme')
    );
});
