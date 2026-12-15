<?php
defined('ABSPATH') || exit;

/** Fixed, author-agnostic achievement catalogue. Keys must remain stable. */
function ar_achievement_catalogue() {
    return [
        'first_page' => ['title' => __('First Page', 'author-reader'), 'description' => __('Mark your first chapter as read.', 'author-reader'), 'metric' => 'read', 'target' => 1, 'icon' => 'book'],
        'page_turner' => ['title' => __('Page Turner', 'author-reader'), 'description' => __('Mark 5 different chapters as read.', 'author-reader'), 'metric' => 'read', 'target' => 5, 'icon' => 'flame'],
        'chapter_chaser' => ['title' => __('Chapter Chaser', 'author-reader'), 'description' => __('Mark 10 different chapters as read.', 'author-reader'), 'metric' => 'read', 'target' => 10, 'icon' => 'stack'],
        'bookworm' => ['title' => __('Bookworm', 'author-reader'), 'description' => __('Mark 25 different chapters as read.', 'author-reader'), 'metric' => 'read', 'target' => 25, 'icon' => 'star'],
        'keepsake' => ['title' => __('Keepsake', 'author-reader'), 'description' => __('Save your first chapter bookmark.', 'author-reader'), 'metric' => 'bookmark', 'target' => 1, 'icon' => 'bookmark'],
        'collector' => ['title' => __('The Collector', 'author-reader'), 'description' => __('Have 5 different chapter bookmarks saved.', 'author-reader'), 'metric' => 'bookmark', 'target' => 5, 'icon' => 'collection'],
    ];
}

/**
 * Internal only: recompute thresholds from stored, validated account activity.
 * Unique database key makes unlocks idempotent. Unlocks are permanent until erasure.
 * No individual chapter information is exposed through awards.
 */
function ar_evaluate_achievements($user_id) {
    global $wpdb;
    $user_id = (int) $user_id;
    if (!$user_id || get_option('ar_schema_version') !== AR_SCHEMA_VERSION) return null;
    $t = ar_tables();
    $read = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$t['progress']} WHERE user_id=%d AND read_at IS NOT NULL", $user_id
    ));
    if ($wpdb->last_error || $read === null) return null;
    $bookmarks = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$t['bookmarks']} WHERE user_id=%d AND paragraph=0", $user_id
    ));
    if ($wpdb->last_error || $bookmarks === null) return null;
    $counts = ['read' => (int) $read, 'bookmark' => (int) $bookmarks];
    $unlocked = $wpdb->get_results($wpdb->prepare(
        "SELECT achievement_key,unlocked_at FROM {$t['achievements']} WHERE user_id=%d", $user_id
    ), OBJECT_K);
    if ($wpdb->last_error || !is_array($unlocked)) return null;
    $result = [];
    $now = current_time('mysql', true);
    foreach (ar_achievement_catalogue() as $key => $rule) {
        $count = $counts[$rule['metric']];
        if (!isset($unlocked[$key]) && $count >= $rule['target']) {
            $written = $wpdb->query($wpdb->prepare(
                "INSERT INTO {$t['achievements']} (user_id,achievement_key,unlocked_at) VALUES (%d,%s,%s)
                 ON DUPLICATE KEY UPDATE achievement_key=VALUES(achievement_key)", $user_id, $key, $now
            ));
            if ($written === false) return null;
            // Retrieve the canonical time even if a concurrent request unlocked it first.
            $date = $wpdb->get_var($wpdb->prepare(
                "SELECT unlocked_at FROM {$t['achievements']} WHERE user_id=%d AND achievement_key=%s", $user_id, $key
            ));
            if (!$date || $wpdb->last_error) return null;
        } else {
            $date = isset($unlocked[$key]) ? $unlocked[$key]->unlocked_at : null;
        }
        $result[$key] = array_merge($rule, [
            'unlocked_at' => $date,
            'progress' => $date ? $rule['target'] : min($count, $rule['target']),
        ]);
    }
    return $result;
}

/** Private dashboard accessor; existing readers receive earned awards on first visit. */
function ar_library_achievements() {
    if (!ar_permission()) return null;
    return ar_evaluate_achievements(get_current_user_id());
}
