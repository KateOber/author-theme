<?php
get_header();
$random_chapter = author_theme_random_chapter_url();
$books_url = get_post_type_archive_link('book');
?>
<main class="author-error-page">
    <section class="author-error-layout" aria-labelledby="author-error-title">
        <div class="author-error-number" aria-hidden="true">404</div>
        <div class="author-error-copy">
            <p class="author-error-code"><?php esc_html_e('Page not found', 'author-theme'); ?></p>
            <h1 id="author-error-title"><?php esc_html_e('Well, this page isn’t here.', 'author-theme'); ?></h1>
            <p class="author-error-intro"><?php esc_html_e('It may have moved, changed its name, or disappeared in an edit. Let’s get you somewhere more interesting.', 'author-theme'); ?></p>
            <div class="author-error-actions">
                <?php if ($random_chapter) : ?>
                    <a class="author-error-button is-primary" href="<?php echo esc_url($random_chapter); ?>"><?php esc_html_e('Surprise me with a chapter', 'author-theme'); ?> <span aria-hidden="true">→</span></a>
                <?php endif; ?>
                <button class="author-error-button author-error-back" type="button" hidden>← <?php esc_html_e('Go back', 'author-theme'); ?></button>
                <a class="author-error-text-link" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'author-theme'); ?></a>
                <?php if ($books_url) : ?><a class="author-error-text-link" href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse books', 'author-theme'); ?></a><?php endif; ?>
            </div>
            <div class="author-error-search">
                <h2><?php esc_html_e('Or search the site', 'author-theme'); ?></h2>
                <?php get_search_form(); ?>
            </div>
        </div>
    </section>
</main>
<?php get_footer(); ?>
