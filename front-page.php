<?php
if (is_paged()) {
    require get_theme_file_path('index.php');
    return;
}

get_header();
$featured = author_theme_home_featured_book();
$recent_chapters = author_theme_home_recent_chapters(3);
$about = author_theme_home_page('about');
$hero_image = absint(get_theme_mod('author_home_hero_image', 0));
$about_image = absint(get_theme_mod('author_home_about_image', 0));
$site_name = get_bloginfo('name');
$tagline = get_bloginfo('description');
$links = [];
foreach ([
    'gallery' => __('Gallery', 'author-theme'),
    'discussion' => __('Discussion Board', 'author-theme'),
    'playlists' => __('Playlists', 'author-theme'),
] as $key => $label) {
    $page = author_theme_home_page($key);
    if ($page) {
        $links[$label] = get_permalink($page);
    }
}
$updates = get_posts(['posts_per_page' => 3, 'has_password' => false]);
$blog_page = (int) get_option('page_for_posts');
?>
<main class="author-home">
    <section class="author-home-hero<?php echo $hero_image ? ' has-artwork' : ''; ?>" aria-labelledby="author-home-title">
        <?php if ($hero_image) : ?>
            <?php echo wp_get_attachment_image($hero_image, 'full', false, ['class' => 'author-home-hero-art', 'alt' => '', 'fetchpriority' => 'high']); ?>
        <?php endif; ?>
        <div class="author-home-inner author-home-intro">
            <h1 id="author-home-title"><?php echo esc_html($site_name); ?></h1>
            <?php if ($tagline && 'Just another WordPress site' !== $tagline) : ?>
                <p><?php echo esc_html($tagline); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <div class="author-home-inner author-home-sections">
        <?php if ($featured) : ?>
            <?php
            $book_url = get_permalink($featured);
            $external = author_theme_book_is_external($featured->ID);
            $purchase_url = author_theme_ebook_url($featured->ID);
            $chapters = array_values(array_filter(author_theme_book_chapters($featured->ID), static function ($chapter) { return !$chapter->post_password; }));
            $primary_url = !$external && $chapters ? get_permalink($chapters[0]) : $book_url;
            ?>
            <section class="author-home-feature<?php echo has_post_thumbnail($featured) ? ' has-cover' : ''; ?><?php echo $recent_chapters ? ' has-chapters' : ''; ?>" aria-labelledby="author-home-book">
                <?php if (has_post_thumbnail($featured)) : ?>
                    <a class="author-home-cover" href="<?php echo esc_url($book_url); ?>" aria-label="<?php echo esc_attr(get_the_title($featured)); ?>">
                        <?php echo get_the_post_thumbnail($featured, 'medium_large', ['alt' => '']); ?>
                    </a>
                <?php endif; ?>
                <div class="author-home-book-copy">
                    <p class="author-home-kicker"><?php esc_html_e('Featured Novel', 'author-theme'); ?></p>
                    <h2 id="author-home-book"><?php echo esc_html(get_the_title($featured)); ?></h2>
                    <?php $summary = author_theme_home_summary($featured, 55); ?>
                    <?php if ($summary) : ?><p><?php echo esc_html($summary); ?></p><?php endif; ?>
                    <div class="author-home-actions">
                        <a class="author-home-button" href="<?php echo esc_url($primary_url); ?>"><?php echo esc_html($external ? __('View Book / Preview', 'author-theme') : ($chapters ? __('Read the Novel', 'author-theme') : __('View Book', 'author-theme'))); ?> →</a>
                        <?php if ($external && $purchase_url) : ?><a class="author-home-text-link" href="<?php echo esc_url($purchase_url); ?>"><?php esc_html_e('Buy the Book', 'author-theme'); ?></a><?php endif; ?>
                        <?php if ($chapters) : ?><a class="author-home-text-link" href="<?php echo esc_url($book_url . '#chapters'); ?>"><?php echo esc_html($external ? __('Preview Chapters', 'author-theme') : __('Chapter List', 'author-theme')); ?></a><?php endif; ?>
                    </div>
                </div>
                <?php get_template_part('template-parts/home-recent-chapters', null, ['chapters' => $recent_chapters]); ?>
            </section>
        <?php elseif ($recent_chapters) : ?>
            <?php get_template_part('template-parts/home-recent-chapters', null, ['chapters' => $recent_chapters]); ?>
        <?php endif; ?>

        <?php if ($links) : ?>
            <nav class="author-home-discover" aria-label="<?php esc_attr_e('Explore the site', 'author-theme'); ?>">
                <?php foreach ($links as $label => $url) : ?>
                    <a class="author-home-discover-card" href="<?php echo esc_url($url); ?>">
                        <span><?php echo esc_html($label); ?></span>
                        <span class="author-home-arrow" aria-hidden="true">→</span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ($about) : ?>
            <section class="author-home-about<?php echo $about_image || has_post_thumbnail($about) ? ' has-artwork' : ''; ?>" aria-labelledby="author-home-about-title">
                <?php if ($about_image) : ?>
                    <?php echo wp_get_attachment_image($about_image, 'large', false, ['class' => 'author-home-about-art']); ?>
                <?php elseif (has_post_thumbnail($about)) : ?>
                    <?php echo get_the_post_thumbnail($about, 'large', ['class' => 'author-home-about-art']); ?>
                <?php endif; ?>
                <div>
                    <p class="author-home-kicker"><?php esc_html_e('About the Author', 'author-theme'); ?></p>
                    <h2 id="author-home-about-title"><?php echo esc_html(get_the_title($about)); ?></h2>
                    <p><?php echo esc_html(author_theme_home_summary($about, 65)); ?></p>
                    <a class="author-home-text-link" href="<?php echo esc_url(get_permalink($about)); ?>"><?php esc_html_e('More About Me', 'author-theme'); ?> →</a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($updates) : ?>
            <section class="author-home-updates" aria-labelledby="author-home-updates-title">
                <div class="author-home-section-heading">
                    <h2 id="author-home-updates-title"><?php esc_html_e('Blog / Updates', 'author-theme'); ?></h2>
                    <?php if ($blog_page && get_post_status($blog_page) === 'publish') : ?>
                        <a class="author-home-text-link" href="<?php echo esc_url(get_permalink($blog_page)); ?>"><?php esc_html_e('All Posts', 'author-theme'); ?> →</a>
                    <?php endif; ?>
                </div>
                <div class="author-home-posts">
                    <?php foreach ($updates as $update) : ?>
                        <article>
                            <a class="author-home-post-card" href="<?php echo esc_url(get_permalink($update)); ?>" aria-labelledby="author-home-post-<?php echo esc_attr($update->ID); ?>">
                                <?php echo get_the_post_thumbnail($update, 'large', ['class' => 'author-home-post-image']); ?>
                                <div class="author-home-post-copy">
                                    <time datetime="<?php echo esc_attr(get_the_date('c', $update)); ?>"><?php echo esc_html(get_the_date('', $update)); ?></time>
                                    <h3 id="author-home-post-<?php echo esc_attr($update->ID); ?>"><?php echo esc_html(get_the_title($update)); ?></h3>
                                    <p><?php echo esc_html(author_theme_home_summary($update, 24)); ?></p>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (is_page()) : ?>
            <?php while (have_posts()) : the_post(); ?>
                <?php if (post_password_required() || trim(get_the_content())) : ?>
                    <div class="author-home-page-content"><?php the_content(); ?></div>
                <?php endif; ?>
            <?php endwhile; ?>
        <?php endif; ?>

    </div>
</main>
<?php get_footer(); ?>
