<?php
defined('ABSPATH') || exit;
$recent = $args['chapters'] ?? [];
if (!$recent) {
    return;
}
$books_url = get_post_type_archive_link('book');
?>
<section class="author-home-recent" aria-labelledby="author-home-recent-title">
    <h3 id="author-home-recent-title"><?php esc_html_e('Recent Chapters', 'author-theme'); ?></h3>
    <ul>
        <?php foreach ($recent as $chapter) : ?>
            <?php
            $parent = author_theme_chapter_book($chapter->ID);
            if (!$parent || $parent->post_password) {
                continue;
            }
            ?>
            <li>
                <span class="author-home-recent-book"><?php echo esc_html(get_the_title($parent)); ?></span>
                <a href="<?php echo esc_url(get_permalink($chapter)); ?>"><?php echo esc_html(get_the_title($chapter)); ?></a>
                <time datetime="<?php echo esc_attr(get_the_date('c', $chapter)); ?>"><?php echo esc_html(get_the_date('', $chapter)); ?></time>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($books_url) : ?>
        <a href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse All Books', 'author-theme'); ?> →</a>
    <?php endif; ?>
</section>
