<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    $books_url = get_post_type_archive_link('book');
    ?>
    <main class="reader-library">
        <h1><?php the_title(); ?></h1>
        <?php if (post_password_required()) : ?>
            <?php echo get_the_password_form(); ?>
        <?php elseif (!is_user_logged_in()) : ?>
            <section class="library-panel">
                <h2><?php esc_html_e('Sign in to your library', 'author-theme'); ?></h2>
                <p><?php esc_html_e('Use the same account you use for comments. You can read without signing in.', 'author-theme'); ?></p>
                <div class="library-actions">
                    <a class="library-button" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"><?php esc_html_e('Sign in', 'author-theme'); ?></a>
                    <?php if (get_option('users_can_register')) : ?>
                        <a href="<?php echo esc_url(wp_registration_url()); ?>"><?php esc_html_e('Sign up', 'author-theme'); ?></a>
                    <?php endif; ?>
                </div>
            </section>
        <?php else : ?>
            <?php $reader = wp_get_current_user(); ?>
            <section class="library-panel library-profile">
                <?php echo get_avatar($reader, 80, '', '', ['force_display' => false]); ?>
                <div>
                    <h2><?php echo esc_html($reader->display_name); ?></h2>
                    <p><?php
                        /* translators: %s: month and year the account was created. */
                        printf(esc_html__('Member since %s', 'author-theme'), esc_html(wp_date(_x('F Y', 'membership date', 'author-theme'), strtotime($reader->user_registered . ' UTC'))));
                    ?></p>
                    <p><?php esc_html_e('Your display name and avatar can appear publicly on comments.', 'author-theme'); ?></p>
                    <div class="library-actions">
                        <?php if (current_user_can('edit_user', $reader->ID)) : ?>
                            <a href="<?php echo esc_url(get_edit_profile_url($reader->ID)); ?>"><?php esc_html_e('Edit profile', 'author-theme'); ?></a>
                        <?php endif; ?>
                        <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Sign out', 'author-theme'); ?></a>
                    </div>
                </div>
            </section>
            <div class="library-shelves">
                <section>
                    <h2><?php esc_html_e('Continue reading', 'author-theme'); ?></h2>
                    <?php if (has_action('author_reader_library')) : ?>
                        <?php do_action('author_reader_library'); ?>
                    <?php else : ?>
                        <p><?php esc_html_e('Reading progress isn’t saved yet.', 'author-theme'); ?></p>
                    <?php endif; ?>
                </section>
                <section>
                    <h2><?php esc_html_e('Bookmarks', 'author-theme'); ?></h2>
                    <p><?php esc_html_e('When bookmarking is available, your saved passages will appear here.', 'author-theme'); ?></p>
                </section>
                <section>
                    <h2><?php esc_html_e('Achievements', 'author-theme'); ?></h2>
                    <p><?php esc_html_e('Reading milestones aren’t tracked yet.', 'author-theme'); ?></p>
                </section>
            </div>
        <?php endif; ?>
        <?php if ($books_url) : ?>
            <a href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse books', 'author-theme'); ?></a>
        <?php endif; ?>
    </main>
<?php endwhile; ?>
<?php get_footer(); ?>
