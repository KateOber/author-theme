<?php
require_once get_theme_file_path('inc/publications.php');
require_once get_theme_file_path('inc/appearance.php');
require_once get_theme_file_path('inc/book-availability.php');
require_once get_theme_file_path('inc/homepage.php');
require_once get_theme_file_path('inc/about.php');
require_once get_theme_file_path('inc/home-editorial.php');
require_once get_theme_file_path('inc/books-archive.php');
require_once get_theme_file_path('inc/blog.php');
require_once get_theme_file_path('inc/social-links.php');
require_once get_theme_file_path('inc/book-world.php');
require_once get_theme_file_path('inc/gallery.php');
require_once get_theme_file_path('inc/shop.php');
require_once get_theme_file_path('inc/chapter-discussion.php');
require_once get_theme_file_path('inc/error-pages.php');
require_once get_theme_file_path('inc/seo.php');

add_action('after_setup_theme', function () {
    load_theme_textdomain('author-theme', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['unlink-homepage-logo' => true]);
    register_nav_menu('primary', __('Primary navigation', 'author-theme'));
    add_theme_support('automatic-feed-links');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('author-theme', get_stylesheet_uri(), [], (string) filemtime(get_stylesheet_directory() . '/style.css'));
    $navigation_script = 'assets/navigation.js';
    wp_enqueue_script('author-theme-navigation', get_theme_file_uri($navigation_script), [], (string) filemtime(get_theme_file_path($navigation_script)), true);
    if (is_front_page()) {
        $home_css = 'assets/homepage.css';
        wp_enqueue_style('author-theme-homepage', get_theme_file_uri($home_css), ['author-theme'], (string) filemtime(get_theme_file_path($home_css)));
    }
    if (is_page('about') || is_page_template('page-about.php')) {
        $about_css = 'assets/about.css';
        wp_enqueue_style('author-theme-about', get_theme_file_uri($about_css), ['author-theme'], (string) filemtime(get_theme_file_path($about_css)));
    }
    $discussion_page = is_page('discussion') || is_page_template('page-discussion.php');
    $blog_page = (is_home() && !is_front_page()) || is_category();
    $gallery_page = is_page() && !is_front_page() && (is_page('gallery') || 'artwork' === author_theme_world_collection_type());
    if (is_post_type_archive(['book', 'short_story']) || is_singular('book') || $discussion_page || $blog_page || $gallery_page || is_page('shop') || is_singular('chapter')) {
        $books_css = 'assets/books.css';
        wp_enqueue_style('author-theme-books', get_theme_file_uri($books_css), ['author-theme'], (string) filemtime(get_theme_file_path($books_css)));
    }
    if ($gallery_page || is_singular('artwork')) {
        $gallery_css = 'assets/gallery.css';
        wp_enqueue_style('author-theme-gallery', get_theme_file_uri($gallery_css), ['author-theme'], (string) filemtime(get_theme_file_path($gallery_css)));
    }
    if (is_singular('book') || (is_page() && author_theme_world_collection_type())) {
        $world_css = 'assets/book-world.css';
        wp_enqueue_style('author-theme-book-world', get_theme_file_uri($world_css), ['author-theme'], (string) filemtime(get_theme_file_path($world_css)));
    }
    if ($blog_page) {
        $blog_css = 'assets/blog.css';
        wp_enqueue_style('author-theme-blog', get_theme_file_uri($blog_css), ['author-theme-books'], (string) filemtime(get_theme_file_path($blog_css)));
    }
    if (function_exists('bbp_is_single_user') && bbp_is_single_user()) {
        $profile_css = 'assets/discussion-profile.css';
        wp_enqueue_style('author-theme-discussion-profile', get_theme_file_uri($profile_css), wp_style_is('bbp-default', 'registered') ? ['author-theme', 'bbp-default'] : ['author-theme'], (string) filemtime(get_theme_file_path($profile_css)));
    }
    if ($discussion_page) {
        $discussion_css = 'assets/discussion.css';
        wp_enqueue_style('author-theme-discussion', get_theme_file_uri($discussion_css), ['author-theme-books'], (string) filemtime(get_theme_file_path($discussion_css)));
    }
    if (is_singular('chapter') || is_singular('post')) {
        $reader_css = 'assets/chapter-reader.css';
        wp_enqueue_style('author-theme-chapter-reader', get_theme_file_uri($reader_css), ['author-theme'], (string) filemtime(get_theme_file_path($reader_css)));
    }
    if (is_404()) {
        $error_css = 'assets/error-pages.css';
        $error_script = 'assets/error-pages.js';
        wp_enqueue_style('author-theme-error-pages', get_theme_file_uri($error_css), ['author-theme'], (string) filemtime(get_theme_file_path($error_css)));
        wp_enqueue_script('author-theme-error-pages', get_theme_file_uri($error_script), [], (string) filemtime(get_theme_file_path($error_script)), true);
    }
    if (is_singular('chapter')) {
        $discussion_script = 'assets/chapter-discussion.js';
        wp_enqueue_script('author-theme-chapter-discussion', get_theme_file_uri($discussion_script), [], (string) filemtime(get_theme_file_path($discussion_script)), true);
    }
    if (is_singular(['chapter', 'post']) && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
});

add_action('template_redirect', function () {
    if (is_page('my-library')) {
        nocache_headers();
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    }
});

add_action('wp_enqueue_scripts', function () {
    if (is_page('my-library')) {
        $css = 'assets/library.css';
        wp_enqueue_style('author-theme-library', get_theme_file_uri($css), ['author-theme'], (string) filemtime(get_theme_file_path($css)));
    }
});

