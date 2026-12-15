<?php
defined('ABSPATH') || exit;
require_once get_theme_file_path('inc/reader-library.php');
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
            <section class="library-panel library-guest">
                <span class="library-icon"><?php author_theme_library_icon('user'); ?></span>
                <h2><?php esc_html_e('Your next chapter awaits', 'author-theme'); ?></h2>
                <p><?php esc_html_e('Sign in to save chapter bookmarks, track your progress, and continue your stories on any device. Reading is always available without an account.', 'author-theme'); ?></p>
                <div class="library-actions">
                    <a class="library-button" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"><?php esc_html_e('Sign in', 'author-theme'); ?></a>
                    <?php if (get_option('users_can_register')) : ?>
                        <a class="library-button is-outline" href="<?php echo esc_url(wp_registration_url()); ?>"><?php esc_html_e('Create an account', 'author-theme'); ?></a>
                    <?php endif; ?>
                </div>
            </section>
        <?php else : ?>
            <?php
            $reader = wp_get_current_user();
            $library = author_theme_library_data();
            $has_data = is_array($library);
            $achievements = function_exists('ar_library_achievements') ? ar_library_achievements() : null;
            $earned = is_array($achievements) ? count(array_filter($achievements, static function ($badge) { return !empty($badge['unlocked_at']); })) : null;
            $avatar = get_avatar($reader, 96, '', '', ['force_display' => false]);
            ?>
            <section class="library-panel library-profile" aria-label="<?php esc_attr_e('Your profile', 'author-theme'); ?>">
                <div class="library-avatar">
                    <?php if ($avatar) : ?>
                        <?php echo $avatar; ?>
                    <?php else : ?>
                        <?php author_theme_library_icon('user'); ?>
                    <?php endif; ?>
                </div>
                <div class="library-profile-copy">
                    <p class="library-kicker"><?php esc_html_e('Your reading space', 'author-theme'); ?></p>
                    <h2><?php echo esc_html(sprintf(__('Welcome back, %s', 'author-theme'), $reader->display_name)); ?></h2>
                    <p class="library-meta"><?php
                        printf(esc_html__('Member since %s', 'author-theme'), esc_html(wp_date(_x('F Y', 'membership date', 'author-theme'), strtotime($reader->user_registered . ' UTC'))));
                    ?></p>
                </div>
                <div class="library-actions library-profile-actions">
                    <?php if (current_user_can('edit_user', $reader->ID)) : ?>
                        <a class="library-button is-outline" href="<?php echo esc_url(get_edit_profile_url($reader->ID)); ?>"><?php author_theme_library_icon('settings'); ?><?php esc_html_e('Edit profile', 'author-theme'); ?></a>
                    <?php endif; ?>
                    <a class="library-text-link" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Sign out', 'author-theme'); ?></a>
                </div>
            </section>

            <div class="library-stats" aria-label="<?php esc_attr_e('Reading statistics', 'author-theme'); ?>">
                <div class="library-stat">
                    <span class="library-stat-value"><?php echo $has_data ? esc_html(number_format_i18n($library['chapters_read'])) : '—'; ?></span>
                    <span class="library-stat-label"><?php esc_html_e('Chapters read', 'author-theme'); ?></span>
                </div>
                <div class="library-stat">
                    <span class="library-stat-value"><?php echo $has_data ? esc_html(number_format_i18n(count($library['books']))) : '—'; ?></span>
                    <span class="library-stat-label"><?php esc_html_e('Books started', 'author-theme'); ?></span>
                </div>
                <div class="library-stat">
                    <span class="library-stat-value"><?php echo $earned !== null ? esc_html(number_format_i18n($earned)) : '—'; ?></span>
                    <span class="library-stat-label"><?php esc_html_e('Achievements', 'author-theme'); ?></span>
                </div>
            </div>

            <div class="library-shelves">
                <section class="library-panel library-continue" aria-labelledby="library-continue-title">
                    <div class="library-section-heading">
                        <h2 id="library-continue-title"><?php esc_html_e('Continue reading', 'author-theme'); ?></h2>
                        <?php if ($books_url) : ?>
                            <a href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse books', 'author-theme'); ?> →</a>
                        <?php endif; ?>
                    </div>
                    <?php if ($has_data && $library['books']) : ?>
                        <div class="library-book-list">
                            <?php foreach ($library['books'] as $entry) :
                                $book_id = $entry['book_id'];
                                $chapter_id = $entry['chapter_id'];
                                $chapter_url = add_query_arg('resume', '1', get_permalink($chapter_id));
                                ?>
                                <article class="library-book">
                                    <a class="library-cover" href="<?php echo esc_url(get_permalink($book_id)); ?>" aria-label="<?php echo esc_attr(get_the_title($book_id)); ?>">
                                        <?php if (has_post_thumbnail($book_id)) : ?>
                                            <?php echo get_the_post_thumbnail($book_id, 'medium', ['alt' => '', 'loading' => 'lazy']); ?>
                                        <?php else : ?>
                                            <?php author_theme_library_icon('book'); ?>
                                        <?php endif; ?>
                                    </a>
                                    <div class="library-book-copy">
                                        <h3><a href="<?php echo esc_url(get_permalink($book_id)); ?>"><?php echo esc_html(get_the_title($book_id)); ?></a></h3>
                                        <p class="library-meta"><?php echo esc_html(get_the_title($chapter_id)); ?></p>
                                        <div class="library-book-progress">
                                            <div><span><?php esc_html_e('Chapter position', 'author-theme'); ?></span><strong><?php echo esc_html($entry['position']); ?>%</strong></div>
                                            <progress max="100" value="<?php echo esc_attr($entry['position']); ?>" aria-label="<?php echo esc_attr(sprintf(__('Saved position in %s', 'author-theme'), get_the_title($chapter_id))); ?>"></progress>
                                        </div>
                                        <?php if ($entry['marked_read']) : ?><p class="library-meta"><?php esc_html_e('Marked as read', 'author-theme'); ?></p><?php endif; ?>
                                        <a class="library-button" href="<?php echo esc_url($chapter_url); ?>"><?php esc_html_e('Continue reading', 'author-theme'); ?> <span aria-hidden="true">→</span></a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif (is_wp_error($library)) : ?>
                        <p><?php esc_html_e('Your reading progress is temporarily unavailable.', 'author-theme'); ?></p>
                    <?php else : ?>
                        <div class="library-empty">
                            <span class="library-icon"><?php author_theme_library_icon('book'); ?></span>
                            <div><h3><?php esc_html_e('Make yourself at home', 'author-theme'); ?></h3>
                            <p><?php echo esc_html($has_data ? __('Enable Remember my place in a chapter and your story will be waiting here.', 'author-theme') : __('Reading progress is not available yet.', 'author-theme')); ?></p></div>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="library-panel library-bookmarks" data-bookmark-panel aria-labelledby="library-bookmarks-title">
                    <div class="library-section-heading"><h2 id="library-bookmarks-title" tabindex="-1"><?php esc_html_e('Saved bookmarks', 'author-theme'); ?></h2></div>
                    <?php $bookmarks = function_exists('ar_library_bookmarks') ? ar_library_bookmarks() : null; ?>
                    <?php if (is_array($bookmarks)) : ?>
                        <div role="status" data-bookmark-status></div>
                        <ul class="library-bookmark-list">
                            <?php foreach ($bookmarks as $chapter_id => $book_id) : ?>
                                <li data-bookmark-row>
                                    <p class="library-kicker"><?php echo esc_html(get_the_title($book_id)); ?></p>
                                    <h3><a href="<?php echo esc_url(get_permalink($chapter_id)); ?>"><?php echo esc_html(get_the_title($chapter_id)); ?></a></h3>
                                    <div class="library-actions">
                                        <a class="library-button" href="<?php echo esc_url(get_permalink($chapter_id)); ?>"><?php esc_html_e('Open chapter', 'author-theme'); ?></a>
                                        <?php ar_bookmark_button($chapter_id, true); ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="library-empty" data-bookmark-empty <?php if ($bookmarks) echo 'hidden'; ?>>
                            <span class="library-icon"><?php author_theme_library_icon('bookmark'); ?></span>
                            <div><h3><?php esc_html_e('No saved chapters yet', 'author-theme'); ?></h3>
                            <p><?php esc_html_e('Select “Bookmark chapter” while reading to find that chapter here.', 'author-theme'); ?></p></div>
                        </div>
                    <?php else : ?>
                        <p><?php esc_html_e('Bookmarks are currently unavailable. You can still read and browse books.', 'author-theme'); ?></p>
                    <?php endif; ?>
                </section>

                <section class="library-panel library-achievements" aria-labelledby="library-achievements-title">
                    <div class="library-section-heading"><h2 id="library-achievements-title"><?php esc_html_e('Achievements', 'author-theme'); ?></h2></div>
                    <?php if (is_array($achievements)) : ?>
                        <p class="library-achievement-summary"><?php echo esc_html(sprintf(__('%1$s of %2$s unlocked', 'author-theme'), number_format_i18n($earned), number_format_i18n(count($achievements)))); ?></p>
                        <ul class="library-achievement-grid">
                            <?php foreach ($achievements as $badge) :
                                $unlocked = !empty($badge['unlocked_at']);
                                ?>
                                <li class="library-achievement<?php echo $unlocked ? ' is-unlocked' : ' is-locked'; ?>">
                                    <div class="library-medal" aria-hidden="true">
                                        <?php get_template_part('template-parts/reader-medal', null, ['icon' => $badge['icon']]); ?>
                                    </div>
                                    <h3><?php echo esc_html($badge['title']); ?></h3>
                                    <p><?php echo esc_html($badge['description']); ?></p>
                                    <?php if ($unlocked) : ?>
                                        <span class="library-achievement-state"><?php echo esc_html(sprintf(__('Unlocked %s', 'author-theme'), wp_date(get_option('date_format'), strtotime($badge['unlocked_at'] . ' UTC')))); ?></span>
                                    <?php else : ?>
                                        <progress max="<?php echo esc_attr($badge['target']); ?>" value="<?php echo esc_attr($badge['progress']); ?>" aria-label="<?php echo esc_attr(sprintf(__('Progress toward %s', 'author-theme'), $badge['title'])); ?>"></progress>
                                        <span class="library-achievement-state"><?php echo esc_html(sprintf(__('%1$s / %2$s · Locked', 'author-theme'), $badge['progress'], $badge['target'])); ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <div class="library-empty">
                            <span class="library-icon"><?php author_theme_library_icon('award'); ?></span>
                            <div><h3><?php esc_html_e('Every story is a journey', 'author-theme'); ?></h3><p><?php esc_html_e('Reading achievements are not available right now.', 'author-theme'); ?></p></div>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
            <div class="library-privacy">
                <p><?php esc_html_e('Your reading history is private. Your display name and avatar can appear publicly on comments.', 'author-theme'); ?></p>
                <?php if ($has_data && $library['has_progress'] && has_action('admin_post_ar_clear_progress')) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="ar_clear_progress">
                        <?php wp_nonce_field('ar_clear_progress'); ?>
                        <button type="submit" class="library-clear"><?php esc_html_e('Clear all saved reading progress', 'author-theme'); ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($books_url && !is_user_logged_in() && !post_password_required()) : ?>
            <a class="library-text-link" href="<?php echo esc_url($books_url); ?>"><?php esc_html_e('Browse books', 'author-theme'); ?> →</a>
        <?php endif; ?>
    </main>
<?php endwhile; ?>
<?php get_footer(); ?>
