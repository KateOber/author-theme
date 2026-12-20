<?php
defined('ABSPATH') || exit;
$maintenance = author_theme_maintenance_settings();
$socials = author_theme_social_links();
$site_name = get_bloginfo('name');
$logo_id = absint(get_theme_mod('custom_logo'));
wp_enqueue_style('author-theme', get_stylesheet_uri(), [], (string) filemtime(get_stylesheet_directory() . '/style.css'));
$error_css = 'assets/error-pages.css';
wp_enqueue_style('author-theme-error-pages', get_theme_file_uri($error_css), ['author-theme'], (string) filemtime(get_theme_file_path($error_css)));
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html($maintenance['heading'] . ' — ' . $site_name); ?></title>
<?php wp_head(); ?>
</head>
<body <?php body_class('author-maintenance-page'); ?>>
<?php wp_body_open(); ?>
<main class="author-maintenance">
    <section class="author-maintenance-card" aria-labelledby="author-maintenance-title">
        <div class="author-maintenance-brand">
            <?php if ($logo_id) : ?>
                <?php echo wp_get_attachment_image($logo_id, 'medium', false, ['class' => 'custom-logo', 'alt' => $site_name]); ?>
            <?php else : ?>
                <p class="author-maintenance-name"><?php echo esc_html($site_name); ?></p>
            <?php endif; ?>
        </div>
        <p class="author-error-code"><?php esc_html_e('Editing in progress', 'author-theme'); ?></p>
        <h1 id="author-maintenance-title"><?php echo esc_html($maintenance['heading']); ?></h1>
        <p class="author-error-intro"><?php echo nl2br(esc_html($maintenance['message'])); ?></p>
        <?php if ($socials) : ?>
            <nav class="author-maintenance-socials" aria-labelledby="author-maintenance-social-title">
                <h2 id="author-maintenance-social-title"><?php esc_html_e('In the meantime…', 'author-theme'); ?></h2>
                <p><?php esc_html_e('Read, follow along, or see what I’m working on elsewhere.', 'author-theme'); ?></p>
                <?php author_theme_render_social_links($socials); ?>
            </nav>
        <?php else : ?>
            <p class="author-maintenance-soon"><?php esc_html_e('Please check back soon.', 'author-theme'); ?></p>
        <?php endif; ?>
    </section>
</main>
<?php wp_footer(); ?>
</body>
</html>
