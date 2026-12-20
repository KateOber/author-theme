<?php
get_header();
$random_chapter = author_theme_random_chapter_url();
$books_url = get_post_type_archive_link('book');
?>
<main class="author-error-page">
    <section class="author-error-card" aria-labelledby="author-error-title">
        <p class="author-error-code"><?php esc_html_e('Error 404', 'author-theme'); ?></p>
        <h1 id="author-error-title"><?php esc_html_e('This chapter wandered out of the manuscript.', 'author-theme'); ?></h1>
        <p class="author-error-intro"><?php esc_html_e('Maybe it was cut in edits. Maybe a character ran away with it. Either way, there is nothing on this page—but there are much better places to go.', 'author-theme'); ?></p>
        <div class="author-error-actions">
            <?php if ($random_chapter) : ?>
                <a class="author-error-button is-primary" href="<?php echo esc_url($random_chapter); ?>"><?php esc_html_e('Take me to a random chapter', 'author-theme'); ?> <span aria-hidden="true">→</span></a>
            <?php endif; ?>
            <button class="author-error-button author-error-back" type="button" hidden><?php esc_html_e('Go back', 'author-theme'); ?></button>
            <a class="author-error-button" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Return home', 'author-theme'); ?></a>
            <?php if ($books_url) : ?><a class="author-error-button" href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse the books', 'author-theme'); ?></a><?php endif; ?>
        </div>
        <div class="author-error-search">
            <h2><?php esc_html_e('Looking for something specific?', 'author-theme'); ?></h2>
            <?php get_search_form(); ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
