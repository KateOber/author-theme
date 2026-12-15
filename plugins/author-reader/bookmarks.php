<?php
defined('ABSPATH') || exit;

add_action('rest_api_init', function () {
    register_rest_route('author-reader/v1', '/bookmarks/(?P<chapter_id>[1-9][0-9]*)', [
        'methods' => WP_REST_Server::CREATABLE,
        'permission_callback' => 'ar_permission',
        'callback' => 'ar_set_bookmark',
        'args' => ['saved' => ['type' => 'boolean', 'required' => true]],
    ]);
});

function ar_set_bookmark($request) {
    global $wpdb;
    $chapter = (int) $request->get_url_params()['chapter_id'];
    if (!ar_available_book($chapter)) {
        return new WP_Error('ar_unavailable', __('Chapter unavailable.', 'author-reader'), ['status' => 404]);
    }
    $table = ar_tables()['bookmarks'];
    $user = get_current_user_id();
    $saved = $request['saved'];
    if ($saved) {
        // Repeated saves keep the original timestamp and ordering.
        $result = $wpdb->query($wpdb->prepare(
            "INSERT INTO $table (user_id,chapter_id,paragraph,created_at) VALUES (%d,%d,0,%s)
             ON DUPLICATE KEY UPDATE id=id", $user, $chapter, current_time('mysql', true)
        ));
    } else {
        $result = $wpdb->delete($table, ['user_id' => $user, 'chapter_id' => $chapter, 'paragraph' => 0], ['%d','%d','%d']);
    }
    if (false === $result) {
        return new WP_Error('ar_bookmark_failed', __('Bookmark could not be updated.', 'author-reader'), ['status' => 503]);
    }
    if ($saved) ar_evaluate_achievements($user);
    return rest_ensure_response(['saved' => $saved]);
}

function ar_library_bookmarks() {
    if (!ar_permission()) return null;
    global $wpdb;
    $table = ar_tables()['bookmarks'];
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT chapter_id FROM $table WHERE user_id=%d AND paragraph=0 ORDER BY created_at DESC, id DESC",
        get_current_user_id()
    ));
    if ($wpdb->last_error) return null;
    $visible = [];
    foreach ($ids as $id) {
        $book = ar_available_book((int) $id);
        if ($book) $visible[(int) $id] = $book;
    }
    return $visible;
}

function ar_bookmark_button($chapter, $library = false) {
    if (!is_user_logged_in()) {
        printf('<a class="ar-sign-in" href="%s">%s</a>', esc_url(wp_login_url(get_permalink($chapter))),
            esc_html__('Sign in to bookmark', 'author-reader'));
        return;
    }
    if (!ar_permission()) return;
    if (!$library) {
        global $wpdb;
        $table = ar_tables()['bookmarks'];
        $saved = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE user_id=%d AND chapter_id=%d AND paragraph=0", get_current_user_id(), $chapter
        ));
        if ($wpdb->last_error) {
            echo esc_html__('Bookmarks are temporarily unavailable.', 'author-reader');
            return;
        }
    }
    ?>
    <button type="button" hidden data-ar-bookmark="<?php echo esc_url(rest_url('author-reader/v1/bookmarks/' . $chapter)); ?>"
        <?php if ($library) : ?>
            class="library-button is-outline" aria-label="<?php echo esc_attr(sprintf(__('Remove bookmark for %s', 'author-reader'), get_the_title($chapter))); ?>">
            <?php esc_html_e('Remove', 'author-reader'); ?>
        <?php else : ?>
            aria-pressed="<?php echo $saved ? 'true' : 'false'; ?>">
            <svg width="16" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true"><path d="M6 4h12v17l-6-4-6 4z"/></svg>
            <?php esc_html_e('Bookmark chapter', 'author-reader'); ?>
        <?php endif; ?>
    </button>
    <?php
}

add_action('wp_enqueue_scripts', function () {
    if (!ar_permission() || !(is_singular('chapter') || is_page('my-library'))) return;
    wp_enqueue_script('author-reader-bookmarks', plugins_url('assets/bookmarks.js', __FILE__), [], AR_VERSION, true);
    wp_localize_script('author-reader-bookmarks', 'arBookmarks', [
        'nonce' => wp_create_nonce('wp_rest'),
        'saved' => __('Chapter saved to My Library.', 'author-reader'),
        'removed' => __('Bookmark removed.', 'author-reader'),
        'failed' => __('Could not update this bookmark. Reload and try again.', 'author-reader'),
    ]);
});
