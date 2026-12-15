<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php $library_page = author_theme_home_page('my-library'); ?>
<header class="site-header">
    <div class="site-header-inner">
        <div class="site-brand">
            <?php if (has_custom_logo()) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <a class="site-name" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
            <?php endif; ?>
        </div>
        <nav class="site-navigation" id="primary-navigation" aria-label="<?php esc_attr_e('Primary navigation', 'author-theme'); ?>">
            <?php if (has_nav_menu('primary')) : ?>
                <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'site-menu']); ?>
            <?php else : ?>
                <ul class="site-menu">
                    <li><a href="<?php echo esc_url(home_url('/')); ?>"<?php if (is_front_page()) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e('Home', 'author-theme'); ?></a></li>
                    <li><a href="<?php echo esc_url(get_post_type_archive_link('book')); ?>"<?php if (is_post_type_archive('book')) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e('Books', 'author-theme'); ?></a></li>
                    <?php
                    $shop_page = get_page_by_path('shop');
                    $excluded_pages = [$library_page ? $library_page->ID : 0, (int) get_option('page_on_front'), $shop_page ? $shop_page->ID : 0];
                    wp_list_pages(['title_li' => '', 'depth' => 1, 'exclude' => implode(',', array_filter($excluded_pages))]);
                    ?>
                </ul>
            <?php endif; ?>
        </nav>
        <div class="site-header-tools">
            <?php if ($library_page) : ?>
                <a class="site-library" href="<?php echo esc_url(get_permalink($library_page)); ?>"
                    title="<?php esc_attr_e('My Library', 'author-theme'); ?>"<?php if (is_page($library_page->ID)) : ?> aria-current="page"<?php endif; ?>>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M4 21v-1a8 6 0 0 1 16 0v1"/>
                    </svg>
                    <span class="site-visually-hidden"><?php esc_html_e('My Library', 'author-theme'); ?></span>
                </a>
            <?php endif; ?>
            <details class="site-search">
                <summary aria-label="<?php esc_attr_e('Search', 'author-theme'); ?>"><span class="site-search-icon" aria-hidden="true"></span></summary>
                <div class="site-search-panel"><?php get_search_form(); ?></div>
            </details>
            <button class="site-menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" hidden>
                <span class="site-menu-icon" aria-hidden="true"></span>
                <span class="site-visually-hidden"><?php esc_html_e('Menu', 'author-theme'); ?></span>
            </button>
        </div>
    </div>
</header>
