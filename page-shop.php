<?php get_header(); ?>
<main class="books-archive author-shop">
    <?php while (have_posts()) : the_post(); ?>
        <header class="books-hero"><h1><?php the_title(); ?></h1></header>
        <div class="books-inner author-shop-inner">
            <?php the_content(); ?>
            <?php if (post_password_required()) { continue; } ?>
            <?php
            $books = get_posts([
                'post_type' => 'book',
                'post_status' => 'publish',
                'has_password' => false,
                'posts_per_page' => -1,
                'meta_query' => [['key' => '_author_ebook_checkout_url', 'value' => '', 'compare' => '!=']],
                'orderby' => 'title',
                'order' => 'ASC',
            ]);
            $listings = [];
            foreach ($books as $book) {
                $checkout_url = author_theme_ebook_url($book->ID);
                if ($checkout_url) {
                    $listings[] = [$book, $checkout_url];
                }
            }
            $tip_url = author_theme_tip_url();
            ?>
            <?php if ($listings) : ?>
                <section aria-labelledby="shop-ebooks">
                    <h2 class="books-rule" id="shop-ebooks"><?php esc_html_e('Ebooks', 'author-theme'); ?></h2>
                    <div class="author-shop-grid">
                        <?php foreach ($listings as [$book, $checkout_url]) : ?>
                            <?php $price = get_post_meta($book->ID, '_author_ebook_price', true); ?>
                            <article class="author-shop-item books-project">
                                <?php echo get_the_post_thumbnail($book, 'medium_large', ['class' => 'author-shop-cover', 'alt' => '']); ?>
                                <h3><a href="<?php echo esc_url(get_permalink($book)); ?>"><?php echo esc_html(get_the_title($book)); ?></a></h3>
                                <?php if ('' !== $price) : ?><p><?php echo esc_html($price); ?></p><?php endif; ?>
                                <a class="books-button books-button-primary" href="<?php echo esc_url($checkout_url); ?>"><?php esc_html_e('Buy the ebook', 'author-theme'); ?></a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif (!$tip_url) : ?>
                <p class="books-empty"><?php esc_html_e('Ebooks are not available here yet.', 'author-theme'); ?></p>
            <?php endif; ?>
            <?php if ($tip_url) : ?>
                <section class="author-shop-support" aria-labelledby="shop-support">
                    <h2 id="shop-support"><?php esc_html_e('Support the author', 'author-theme'); ?></h2>
                    <p><?php esc_html_e('You can leave a one-time tip to support my writing.', 'author-theme'); ?></p>
                    <a class="books-button" href="<?php echo esc_url($tip_url); ?>"><?php esc_html_e('Support the author', 'author-theme'); ?></a>
                </section>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
