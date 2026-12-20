<?php
$footer_social_links = author_theme_social_links();
$footer_tip_url = author_theme_tip_url();
$footer_shop = author_theme_home_page('shop');
$footer_tagline = get_bloginfo('description');
$privacy_url = get_privacy_policy_url();
$footer_links = [];
if (!has_nav_menu('primary')) {
    $books_url = get_post_type_archive_link('book');
    if ($books_url) {
        $footer_links[__('Books', 'author-theme')] = $books_url;
    }
    foreach (['about' => __('About', 'author-theme'), 'blog' => __('Blog', 'author-theme'), 'discussion' => __('Discussion', 'author-theme'), 'gallery' => __('Gallery', 'author-theme')] as $slug => $label) {
        $page = author_theme_home_page($slug);
        if ($page) {
            $footer_links[$label] = get_permalink($page);
        }
    }
}
?>
<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-main">
            <div class="site-footer-brand">
                <a class="site-footer-name" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
                <?php if ($footer_tagline && 'Just another WordPress site' !== $footer_tagline) : ?>
                    <p><?php echo esc_html($footer_tagline); ?></p>
                <?php endif; ?>
            </div>
            <nav class="site-footer-explore" aria-labelledby="site-footer-explore-title">
                <h2 id="site-footer-explore-title"><?php esc_html_e('Explore', 'author-theme'); ?></h2>
                <?php if (has_nav_menu('primary')) : ?>
                    <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'site-footer-menu', 'depth' => 1, 'fallback_cb' => false]); ?>
                <?php elseif ($footer_links) : ?>
                    <ul class="site-footer-menu">
                        <?php foreach ($footer_links as $label => $url) : ?><li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </nav>
            <div class="site-footer-connect">
                <h2><?php esc_html_e('Elsewhere', 'author-theme'); ?></h2>
                <?php if ($footer_social_links) : ?>
                    <nav aria-label="<?php esc_attr_e('Social profiles', 'author-theme'); ?>">
                        <?php author_theme_render_social_links($footer_social_links); ?>
                    </nav>
                <?php else : ?>
                    <p><?php esc_html_e('More links coming soon.', 'author-theme'); ?></p>
                <?php endif; ?>
                <?php if ($footer_tip_url || $footer_shop) : ?>
                    <div class="site-footer-actions">
                        <?php if ($footer_shop) : ?><a href="<?php echo esc_url(get_permalink($footer_shop)); ?>"><?php esc_html_e('Visit the shop', 'author-theme'); ?></a><?php endif; ?>
                        <?php if ($footer_tip_url) : ?><a class="is-support" href="<?php echo esc_url($footer_tip_url); ?>"><?php esc_html_e('Support my writing', 'author-theme'); ?></a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="site-footer-bottom">
            <p>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?></p>
            <?php if ($privacy_url) : ?>
                <a href="<?php echo esc_url($privacy_url); ?>"><?php esc_html_e('Privacy Policy', 'author-theme'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>

