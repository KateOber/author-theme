<?php
/**
 * Plugin Name: Author Reader
 * Description: Private reading progress, chapter bookmarks and achievements for the Author Theme.
 * Version: 0.4.2
 * Requires PHP: 7.4
 * Text Domain: author-reader
 */
defined('ABSPATH') || exit;
define('AR_VERSION', '0.4.2');
require_once __DIR__ . '/bookmarks.php';
require_once __DIR__ . '/achievements.php';
if (!is_multisite()) {
    require_once __DIR__ . '/registration.php';
    require_once __DIR__ . '/emails.php';
    register_deactivation_hook(__FILE__, function () {
        wp_clear_scheduled_hook(AR_REG_CLEANUP);
    });
}
define('AR_SCHEMA_VERSION', '1');

function ar_tables() {
    global $wpdb;
    return [
        'progress' => $wpdb->prefix . 'author_reading_progress',
        'bookmarks' => $wpdb->prefix . 'author_bookmarks',
        'achievements' => $wpdb->prefix . 'author_achievements',
        'events' => $wpdb->prefix . 'author_reading_events',
    ];
}
function ar_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = ar_tables();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$t['progress']} (
        user_id bigint(20) unsigned NOT NULL,
        chapter_id bigint(20) unsigned NOT NULL,
        book_id bigint(20) unsigned NOT NULL,
        position int unsigned NOT NULL DEFAULT 0,
        paragraph int unsigned NOT NULL DEFAULT 0,
        furthest int unsigned NOT NULL DEFAULT 0,
        active_seconds bigint(20) unsigned NOT NULL DEFAULT 0,
        read_at datetime DEFAULT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (user_id,chapter_id),
        KEY user_updated (user_id,updated_at),
        KEY book_chapter (book_id,chapter_id)
    ) $charset;");
    dbDelta("CREATE TABLE {$t['bookmarks']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        chapter_id bigint(20) unsigned NOT NULL,
        paragraph int unsigned NOT NULL DEFAULT 0,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY user_chapter_paragraph (user_id,chapter_id,paragraph)
    ) $charset;");
    dbDelta("CREATE TABLE {$t['achievements']} (
        user_id bigint(20) unsigned NOT NULL,
        achievement_key varchar(100) NOT NULL,
        unlocked_at datetime NOT NULL,
        PRIMARY KEY  (user_id,achievement_key)
    ) $charset;");
    dbDelta("CREATE TABLE {$t['events']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        chapter_id bigint(20) unsigned NOT NULL,
        book_id bigint(20) unsigned NOT NULL,
        event_type varchar(50) NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY event_date (event_type,created_at),
        KEY chapter_date (chapter_id,created_at)
    ) $charset;");
    foreach ($t as $table) {
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
            return false;
        }
    }
    update_option('ar_schema_version', AR_SCHEMA_VERSION);
    return true;
}
register_activation_hook(__FILE__, function ($network_wide) {
    if (is_multisite() && $network_wide) {
        wp_die(esc_html__('Activate Author Reader on each site individually.', 'author-reader'));
    }
    if (!ar_install()) {
        wp_die(esc_html__('Author Reader could not create its database tables.', 'author-reader'));
    }
});
add_action('admin_init', function () {
    if (current_user_can('manage_options') && get_option('ar_schema_version') !== AR_SCHEMA_VERSION) {
        ar_install();
    }
});
function ar_available_book($chapter_id) {
    $chapter = get_post($chapter_id);
    if (!$chapter || 'chapter' !== $chapter->post_type || 'publish' !== $chapter->post_status || '' !== $chapter->post_password) {
        return 0;
    }
    $book_id = (int) get_post_meta($chapter_id, 'book_id', true);
    $book = get_post($book_id);
    if (!$book_id || !$book || 'book' !== $book->post_type || 'publish' !== $book->post_status || '' !== $book->post_password) {
        return 0;
    }
    if ('external' === get_post_meta($book_id, '_author_reading_mode', true) &&
        '1' !== get_post_meta($chapter_id, '_author_preview_chapter', true)) {
        return 0;
    }
    return $book_id;
}
function ar_progress_row($user_id, $chapter_id) {
    global $wpdb;
    $t = ar_tables();
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT position, paragraph, furthest, active_seconds, read_at, updated_at FROM {$t['progress']} WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ), ARRAY_A);
    if ($wpdb->last_error) {
        return new WP_Error('ar_storage_error', __('Reading progress could not be loaded.', 'author-reader'), ['status' => 503]);
    }
    if (!$row) return null;
    foreach (['position', 'paragraph', 'furthest', 'active_seconds'] as $field) {
        $row[$field] = (int) $row[$field];
    }
    return $row;
}
function ar_permission() {
    return is_user_logged_in() && current_user_can('read');
}
function ar_progress_get($request) {
    $chapter_id = (int) $request['chapter_id'];
    if (!ar_available_book($chapter_id)) {
        return new WP_Error('ar_unavailable', __('Chapter unavailable.', 'author-reader'), ['status' => 404]);
    }
    $row = ar_progress_row(get_current_user_id(), $chapter_id);
    return is_wp_error($row) ? $row : rest_ensure_response(['progress' => $row]);
}
function ar_progress_save($request) {
    global $wpdb;
    $chapter_id = (int) $request['chapter_id'];
    $book_id = ar_available_book($chapter_id);
    if (!$book_id) {
        return new WP_Error('ar_unavailable', __('Chapter unavailable.', 'author-reader'), ['status' => 404]);
    }
    $t = ar_tables();
    $now = current_time('mysql', true);
    $position = (int) $request['position'];
    $paragraph = (int) $request['paragraph'];
    $seconds = (int) $request['active_seconds'];
    $mark_read = (bool) $request['mark_read'];
    $result = $wpdb->query($wpdb->prepare(
        "INSERT INTO {$t['progress']} (user_id,chapter_id,book_id,position,paragraph,furthest,active_seconds,read_at,updated_at)
         VALUES (%d,%d,%d,%d,%d,%d,%d,NULLIF(%s,''),%s)
         ON DUPLICATE KEY UPDATE book_id=VALUES(book_id),position=VALUES(position),paragraph=VALUES(paragraph),
         furthest=GREATEST(furthest,VALUES(furthest)),active_seconds=active_seconds+VALUES(active_seconds),
         read_at=COALESCE(read_at,VALUES(read_at)),updated_at=VALUES(updated_at)",
        get_current_user_id(), $chapter_id, $book_id, $position, $paragraph, $position, $seconds, $mark_read ? $now : '', $now
    ));
    if (false === $result) {
        return new WP_Error('ar_save_failed', __('Reading progress could not be saved.', 'author-reader'), ['status' => 503]);
    }
    if ($mark_read) ar_evaluate_achievements(get_current_user_id());
    return ar_progress_get($request);
}
add_action('rest_api_init', function () {
    $int = static function ($max, $required = true) {
        return ['type' => 'integer', 'minimum' => 0, 'maximum' => $max, 'required' => $required];
    };
    register_rest_route('author-reader/v1', '/progress/(?P<chapter_id>[1-9][0-9]*)', [
        [
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => 'ar_permission',
            'callback' => 'ar_progress_get',
        ],
        [
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => 'ar_permission',
            'callback' => 'ar_progress_save',
            'args' => [
                'position' => $int(10000),
                'paragraph' => $int(100000),
                'active_seconds' => $int(30),
                'mark_read' => ['type' => 'boolean', 'required' => true],
            ],
        ],
    ]);
});
add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (strpos($request->get_route(), '/author-reader/v1/') === 0) {
        $response->header('Cache-Control', 'private, no-store, max-age=0');
    }
    return $response;
}, 10, 3);
add_action('template_redirect', function () {
    if (is_user_logged_in() && is_singular('chapter')) {
        nocache_headers();
        header('Cache-Control: private, no-store, max-age=0');
    }
});
add_action('wp_enqueue_scripts', function () {
    if (!is_singular('chapter') || !ar_available_book(get_queried_object_id())) return;
    $id = get_queried_object_id();
    wp_enqueue_style('author-reader-progress', plugins_url('assets/progress.css', __FILE__), [], AR_VERSION);
    wp_enqueue_script('author-reader-progress', plugins_url('assets/progress.js', __FILE__), [], AR_VERSION, true);
    wp_add_inline_script('author-reader-progress', 'window.authorReader = ' . wp_json_encode([
        'chapter' => $id,
        'account' => get_current_user_id(),
        'endpoint' => rest_url('author-reader/v1/progress/' . $id),
        'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '',
        'labels' => [
            'saved' => __('Progress saved', 'author-reader'),
            'failed' => __('Progress could not be saved. Reload or sign in again.', 'author-reader'),
            'local' => __('Progress saved on this browser', 'author-reader'),
            'disabled' => __('Automatic saving is off.', 'author-reader'),
            'read' => __('Marked as read', 'author-reader'),
            'saving' => __('Saving…', 'author-reader'),
            'enabled' => __('Your place will be saved as you read.', 'author-reader'),
            'loading' => __('Loading saved progress…', 'author-reader'),
            'storage' => __('Browser storage is unavailable. Guest progress cannot be saved.', 'author-reader'),
            'session' => __('Your session expired. Reload the chapter and sign in if needed.', 'author-reader'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
});
add_action('author_reader_controls', function ($chapter_id) {
    if (!ar_available_book($chapter_id)) return;
    ?>
    <div class="author-reader-controls" data-reader-controls hidden>
        <div class="author-reader-meter">
            <label for="author-reader-depth"><?php esc_html_e('Chapter progress', 'author-reader'); ?></label>
            <output data-reader-percent for="author-reader-depth">0%</output>
            <progress id="author-reader-depth" data-reader-depth max="100" value="0"></progress>
        </div>
        <div class="author-reader-actions">
            <label class="author-reader-preference"><input type="checkbox" data-reader-enabled> <?php esc_html_e('Remember my place', 'author-reader'); ?></label>
            <button type="button" data-reader-resume hidden><?php esc_html_e('Resume reading', 'author-reader'); ?></button>
            <button type="button" data-reader-mark disabled><?php esc_html_e('Mark as read', 'author-reader'); ?></button>
            <?php ar_bookmark_button($chapter_id); ?>
        </div>
        <span data-bookmark-status role="status"></span>
        <span data-reader-status role="status" aria-live="polite"><?php esc_html_e('Automatic saving is off.', 'author-reader'); ?></span>
        <div class="author-reader-floating" data-reader-floating aria-hidden="true" hidden>
            <span data-reader-floating-percent>0%</span><span class="author-reader-floating-track"><span data-reader-floating-fill></span></span>
        </div>
    </div>
    <?php
});
function ar_delete_user_data($user_id) {
    global $wpdb;
    $t = ar_tables();
    foreach (['progress','bookmarks','achievements'] as $key) {
        $wpdb->delete($t[$key], ['user_id' => (int) $user_id], ['%d']);
    }
}
add_action('delete_user', 'ar_delete_user_data');
add_action('admin_post_ar_clear_progress', function () {
    if (!ar_permission()) wp_die(esc_html__('Sign in first.', 'author-reader'), '', ['response' => 403]);
    check_admin_referer('ar_clear_progress');
    global $wpdb;
    $t = ar_tables();
    if (false === $wpdb->delete($t['progress'], ['user_id' => get_current_user_id()], ['%d'])) {
        wp_die(esc_html__('Reading progress could not be cleared.', 'author-reader'), '', ['response' => 503]);
    }
    wp_safe_redirect(home_url('/my-library/'));
    exit;
});
add_action('author_reader_library', function () {
    if (!ar_permission()) return;
    global $wpdb;
    $t = ar_tables();
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT chapter_id,book_id,position,read_at FROM {$t['progress']} WHERE user_id=%d ORDER BY updated_at DESC LIMIT 100",
        get_current_user_id()
    ), ARRAY_A);
    if ($wpdb->last_error) {
        echo '<p>' . esc_html__('Your reading progress is temporarily unavailable.', 'author-reader') . '</p>';
        return;
    }
    $seen = [];
    foreach ($rows as $row) {
        $chapter_id = (int) $row['chapter_id'];
        $book_id = ar_available_book($chapter_id);
        if (!$book_id || isset($seen[$book_id])) continue;
        $seen[$book_id] = true;
        ?>
        <p><strong><?php echo esc_html(get_the_title($book_id)); ?></strong><br>
        <a href="<?php echo esc_url(add_query_arg('resume', '1', get_permalink($chapter_id))); ?>"><?php echo esc_html(get_the_title($chapter_id)); ?></a>
        — <?php echo $row['read_at'] ? esc_html__('Marked as read', 'author-reader') : esc_html(sprintf(__('Position: %s%%', 'author-reader'), number_format_i18n($row['position'] / 100, 0))); ?></p>
        <?php
        if (count($seen) >= 10) break;
    }
    if (!$seen) echo '<p>' . esc_html__('No saved reading progress yet. Enable Remember my place in a chapter to start.', 'author-reader') . '</p>';
    if ($rows) : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ar_clear_progress">
            <?php wp_nonce_field('ar_clear_progress'); ?>
            <button type="submit"><?php esc_html_e('Clear all saved reading progress', 'author-reader'); ?></button>
        </form>
    <?php endif;
});
add_filter('wp_privacy_personal_data_exporters', function ($exporters) {
    $exporters['author-reader'] = [
        'exporter_friendly_name' => __('Author Reader', 'author-reader'),
        'callback' => function ($email, $page = 1) {
            $user = get_user_by('email', $email);
            if (!$user) return ['data' => [], 'done' => true];
            global $wpdb;
            $t = ar_tables();
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT chapter_id,book_id,position,paragraph,furthest,active_seconds,read_at,updated_at FROM {$t['progress']} WHERE user_id=%d ORDER BY chapter_id LIMIT 100 OFFSET %d",
                $user->ID, max(0, ((int) $page - 1) * 100)
            ), ARRAY_A);
            $items = [];
            foreach ($rows as $row) {
                $data = [];
                foreach ($row as $key => $value) $data[] = ['name' => $key, 'value' => (string) $value];
                $items[] = ['group_id' => 'author-reader', 'group_label' => __('Reading progress', 'author-reader'),
                    'item_id' => 'chapter-' . $row['chapter_id'], 'data' => $data];
            }
            $marks = $wpdb->get_results($wpdb->prepare(
                "SELECT chapter_id,created_at FROM {$t['bookmarks']} WHERE user_id=%d AND paragraph=0 ORDER BY id LIMIT 100 OFFSET %d",
                $user->ID, max(0, ((int) $page - 1) * 100)
            ), ARRAY_A);
            foreach ($marks as $mark) {
                $items[] = [
                    'group_id' => 'author-reader-bookmarks', 'group_label' => __('Chapter bookmarks', 'author-reader'),
                    'item_id' => 'bookmark-' . $mark['chapter_id'],
                    'data' => [
                        ['name' => __('Chapter ID', 'author-reader'), 'value' => (string) $mark['chapter_id']],
                        ['name' => __('Saved (UTC)', 'author-reader'), 'value' => $mark['created_at']],
                    ],
                ];
            }
            $awards = $wpdb->get_results($wpdb->prepare(
                "SELECT achievement_key,unlocked_at FROM {$t['achievements']} WHERE user_id=%d ORDER BY achievement_key LIMIT 100 OFFSET %d",
                $user->ID, max(0, ((int) $page - 1) * 100)
            ), ARRAY_A);
            foreach ($awards as $award) {
                $items[] = [
                    'group_id' => 'author-reader-achievements', 'group_label' => __('Reading achievements', 'author-reader'),
                    'item_id' => 'achievement-' . $award['achievement_key'],
                    'data' => [
                        ['name' => __('Achievement', 'author-reader'), 'value' => $award['achievement_key']],
                        ['name' => __('Unlocked (UTC)', 'author-reader'), 'value' => $award['unlocked_at']],
                    ],
                ];
            }
            return ['data' => $items, 'done' => count($rows) < 100 && count($marks) < 100 && count($awards) < 100];
        },
    ];
    return $exporters;
});
add_filter('wp_privacy_personal_data_erasers', function ($erasers) {
    $erasers['author-reader'] = [
        'eraser_friendly_name' => __('Author Reader', 'author-reader'),
        'callback' => function ($email) {
            $user = get_user_by('email', $email);
            $removed = false;
            $retained = false;
            if ($user) {
                global $wpdb;
                $t = ar_tables();
                foreach (['progress','bookmarks','achievements'] as $key) {
                    $result = $wpdb->delete($t[$key], ['user_id' => $user->ID], ['%d']);
                    if ($result === false) $retained = true;
                    if ($result > 0) $removed = true;
                }
            }
            return ['items_removed' => $removed, 'items_retained' => $retained,
                'messages' => $retained ? [__('Some reading data could not be erased.', 'author-reader')] : [], 'done' => true];
        },
    ];
    return $erasers;
});
add_action('admin_init', function () {
    if (function_exists('wp_add_privacy_policy_content')) {
        wp_add_privacy_policy_content(__('Author Reader', 'author-reader'), esc_html__(
            'Readers can opt in to remembering their reading position. Guest progress is stored in their browser. Signed-in progress, approximate active reading time and manual completion are stored with their account until cleared. Signed-in readers can independently save chapter bookmarks until removed in My Library or erased. Achievements are unlocked from saved reading and bookmark milestones and retained until personal data is erased or the account is deleted. These records are not sent to Google Analytics. Readers can clear saved progress from My Library or request a WordPress personal data export or erasure.', 'author-reader'
        ));
    }
});
