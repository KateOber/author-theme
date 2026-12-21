<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
    <?php
    $book_id = get_the_ID();
    $locked = post_password_required();
    $meta = [];
    if (!$locked) {
        foreach ([
            'series', 'book_number', 'setting', 'genre', 'themes', 'status', 'what_to_expect',
            'featured_quote', 'pov', 'content_notes', 'update_schedule', 'banner_image_id',
            'expect_image_id', 'quote_image_id',
        ] as $key) {
            $value = get_post_meta($book_id, $key, true);
            $meta[$key] = is_scalar($value) ? trim((string) $value) : '';
        }
    }
    $banner = $locked ? 0 : (absint($meta['banner_image_id'] ?? 0) ?: absint(get_theme_mod('author_books_banner')) ?: absint(get_theme_mod('author_home_hero_image')));
    $checkout_url = $locked ? '' : author_theme_ebook_url($book_id);
    $external = !$locked && author_theme_book_is_external($book_id);
    $chapters = $locked ? [] : author_theme_book_chapters($book_id);
    $world = $locked ? [] : author_theme_book_world($book_id, $chapters);
    $wattpad = $locked ? '' : esc_url(get_post_meta($book_id, '_author_wattpad_url', true));
    $discussion = $locked ? '' : esc_url(get_post_meta($book_id, '_author_discussion_url', true));
    $has_extras = !empty($world['artwork']) || !empty($world['playlists']) || $discussion;
    $section_links = array_filter([
        'chapters' => $chapters ? ($external ? __('Preview Chapters', 'author-theme') : __('Chapters', 'author-theme')) : '',
        'characters' => !empty($world['characters']) ? __('Characters', 'author-theme') : '',
        'world' => !empty($world['world']) ? __('World', 'author-theme') : '',
        'extras' => $has_extras ? __('Extras', 'author-theme') : '',
    ]);
    $facts = ['setting' => __('Setting', 'author-theme'), 'genre' => __('Genre', 'author-theme'), 'themes' => __('Themes', 'author-theme'), 'status' => __('Status', 'author-theme')];
    $details = ['pov' => __('POV', 'author-theme'), 'content_notes' => __('Content Notes', 'author-theme'), 'update_schedule' => __('Update Schedule', 'author-theme')];
    $facts = array_intersect_key($facts, array_filter($meta));
    $details = array_intersect_key($details, array_filter($meta));
    ?>
    <main class="books-archive book-detail">
        <header class="books-hero book-detail-hero">
            <?php if ($banner) : ?>
                <?php echo wp_get_attachment_image($banner, 'full', false, ['alt' => '', 'fetchpriority' => 'high']); ?>
            <?php endif; ?>
            <div>
                <?php if (!empty($meta['series'])) : ?><p class="books-kicker"><?php echo esc_html($meta['series']); ?></p><?php endif; ?>
                <h1><?php the_title(); ?></h1>
                <?php if (!empty($meta['book_number'])) : ?><p class="books-kicker"><?php echo esc_html($meta['book_number']); ?></p><?php endif; ?>
            </div>
        </header>
        <div class="books-inner book-detail-inner">
            <article class="books-feature<?php echo !$locked && has_post_thumbnail() ? ' has-cover' : ''; ?>">
                <?php if (!$locked && has_post_thumbnail()) : ?>
                    <div class="books-cover">
                        <?php echo wp_get_attachment_image(absint(get_theme_mod('author_books_postcard')), 'medium', false, ['class' => 'books-postcard', 'alt' => '']); ?>
                        <?php the_post_thumbnail('large', ['class' => 'books-cover-image']); ?>
                    </div>
                <?php endif; ?>
                <div class="books-feature-copy" id="synopsis">
                    <?php if (!$locked) : ?>
                        <h2><?php the_title(); ?></h2>
                    <?php endif; ?>
                    <?php $long_description = $locked ? '' : get_theme_mod('author_book_long_' . $book_id, ''); ?>
                    <?php if (trim($long_description)) : ?>
                        <?php echo author_theme_description_html($long_description); ?>
                    <?php else : ?>
                        <?php the_content(); ?>
                    <?php endif; ?>
                    <?php if (!$locked && author_theme_book_availability_label($book_id)) : ?><p class="author-book-availability"><?php echo esc_html(author_theme_book_availability_label($book_id)); ?></p><?php endif; ?>
                    <?php if ($chapters || $checkout_url) : ?>
                        <div class="books-actions">
                            <?php if ($chapters) : ?>
                                <a class="books-button books-button-primary" href="<?php echo esc_url(get_permalink($chapters[0])); ?>"><?php echo esc_html($external ? __('Read a Preview', 'author-theme') : __('Start Reading', 'author-theme')); ?> →</a>
                                <a class="books-button" href="#chapters"><?php echo esc_html($external ? __('Preview Chapters', 'author-theme') : __('Chapter List', 'author-theme')); ?></a>
                            <?php endif; ?>
                            <?php if ($checkout_url) : ?>
                                <a class="books-button<?php echo $external ? ' books-button-primary' : ''; ?>" href="<?php echo esc_url($checkout_url); ?>"><?php echo esc_html($external ? __('Buy the Book', 'author-theme') : __('Buy the ebook', 'author-theme')); ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!$locked && ($details || $wattpad)) : ?>
                        <nav class="book-world-quick-links" aria-label="<?php esc_attr_e('Book information', 'author-theme'); ?>">
                            <a href="#synopsis"><?php esc_html_e('Synopsis', 'author-theme'); ?></a>
                            <?php if ($details) : ?><a href="#story-details"><?php esc_html_e('Story Details', 'author-theme'); ?></a><?php endif; ?>
                            <?php if ($wattpad) : ?><a href="<?php echo esc_url($wattpad); ?>">Wattpad</a><?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>
                <?php if ($facts) : ?>
                    <dl class="books-meta">
                        <?php foreach ($facts as $key => $label) : ?>
                            <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($meta[$key]); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </article>

            <?php if ($section_links) : ?>
                <nav class="book-world-section-links" aria-label="<?php esc_attr_e('On this book page', 'author-theme'); ?>">
                    <?php foreach ($section_links as $anchor => $label) : ?>
                        <a href="#<?php echo esc_attr($anchor); ?>"><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if (!empty($meta['what_to_expect']) || $chapters) : ?>
                <div class="book-detail-panels">
                    <?php if (!empty($meta['what_to_expect'])) : ?>
                        <section class="book-detail-panel">
                            <h2 class="books-rule"><?php esc_html_e('What to Expect', 'author-theme'); ?></h2>
                            <?php echo wp_get_attachment_image(absint($meta['expect_image_id'] ?? 0), 'medium_large', false, ['class' => 'book-detail-expect-art', 'alt' => '']); ?>
                            <?php echo wpautop(esc_html($meta['what_to_expect'])); ?>
                        </section>
                    <?php endif; ?>
                    <?php if ($chapters) : ?>
                        <section class="book-detail-panel">
                            <h2 class="books-rule"><?php esc_html_e('Chapter Preview', 'author-theme'); ?></h2>
                            <ol class="book-detail-chapters">
                                <?php foreach (array_slice($chapters, 0, 5) as $chapter) : ?>
                                    <li><a href="<?php echo esc_url(get_permalink($chapter)); ?>"><?php echo esc_html(get_the_title($chapter)); ?> <span aria-hidden="true">›</span></a></li>
                                <?php endforeach; ?>
                            </ol>
                                <a href="#chapters"><?php echo esc_html($external ? __('View All Preview Chapters', 'author-theme') : __('View Full Chapter List', 'author-theme')); ?> →</a>
                        </section>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($meta['featured_quote'])) : ?>
                <figure class="book-detail-quote">
                    <?php echo wp_get_attachment_image(absint($meta['quote_image_id'] ?? 0), 'large', false, ['class' => 'book-detail-quote-art', 'alt' => '']); ?>
                    <blockquote><p><?php echo esc_html($meta['featured_quote']); ?></p></blockquote>
                    <figcaption><?php the_title(); ?></figcaption>
                </figure>
            <?php endif; ?>

            <?php if ($details) : ?>
                <section>
                    <h2 id="story-details" class="books-rule"><?php esc_html_e('Story Details', 'author-theme'); ?></h2>
                    <dl class="book-detail-facts">
                        <?php foreach ($details as $key => $label) : ?>
                            <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($meta[$key]); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            <?php endif; ?>

            <?php if ($chapters) : ?>
                <section class="book-detail-panel book-detail-full-list" aria-labelledby="chapters">
                    <h2 id="chapters" class="books-rule"><?php echo esc_html($external ? __('Preview Chapters', 'author-theme') : __('Chapters', 'author-theme')); ?></h2>
                    <ol class="book-detail-chapters">
                        <?php foreach ($chapters as $chapter) : ?>
                            <li><a href="<?php echo esc_url(get_permalink($chapter)); ?>"><?php echo esc_html(get_the_title($chapter)); ?> <span aria-hidden="true">›</span></a></li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>
            <?php foreach (['characters' => __('Meet the Characters', 'author-theme'), 'world' => __('Explore the World', 'author-theme')] as $key => $heading) : ?>
                <?php if (!empty($world[$key])) : ?>
                    <section aria-labelledby="<?php echo esc_attr($key); ?>">
                        <h2 id="<?php echo esc_attr($key); ?>" class="books-rule"><?php echo esc_html($heading); ?></h2>
                        <?php get_template_part('template-parts/world-cards', null, ['entries' => $world[$key]]); ?>
                    </section>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($has_extras) : ?>
                <section class="book-world-extras" aria-labelledby="extras">
                    <h2 id="extras" class="books-rule"><?php esc_html_e('Beyond the Chapters', 'author-theme'); ?></h2>
                    <?php foreach (['playlists' => __('Soundtrack', 'author-theme'), 'artwork' => __('Book Gallery', 'author-theme')] as $key => $heading) : ?>
                        <?php if (!empty($world[$key])) : ?>
                            <section>
                                <h3><?php echo esc_html($heading); ?></h3>
                                <?php get_template_part('template-parts/world-cards', null, ['entries' => $world[$key]]); ?>
                            </section>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($discussion) : ?>
                        <a class="books-button" href="<?php echo esc_url($discussion); ?>"><?php esc_html_e('Reader Discussions', 'author-theme'); ?> →</a>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </main>
<?php endwhile; ?>
<?php get_footer(); ?>
