<?php $footer_social_links = empty($args['social_links_shown']) ? author_theme_social_links() : []; ?>
<?php $footer_tip_url = author_theme_tip_url(); ?>
<?php $footer_shop = author_theme_home_page('shop'); ?>
<footer class="site-footer">
    <?php if ($footer_social_links) : ?>
        <nav aria-label="<?php esc_attr_e('Social profiles', 'author-theme'); ?>">
            <?php author_theme_render_social_links($footer_social_links); ?>
        </nav>
    <?php endif; ?>
    <?php if ($footer_tip_url || $footer_shop) : ?>
        <nav class="site-footer-shop" aria-label="<?php esc_attr_e('Shop and support', 'author-theme'); ?>">
            <?php if ($footer_shop) : ?><a href="<?php echo esc_url(get_permalink($footer_shop)); ?>"><?php esc_html_e('Shop', 'author-theme'); ?></a><?php endif; ?>
            <?php if ($footer_tip_url) : ?><a href="<?php echo esc_url($footer_tip_url); ?>"><?php esc_html_e('Support the author', 'author-theme'); ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <a href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
</footer>
<?php wp_footer(); ?>
</body>
</html>
