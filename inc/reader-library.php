<?php
defined('ABSPATH') || exit;

/**
 * Read-only presentation adapter for the installed Author Reader 0.1.x plugin.
 * Only the current user's publicly accessible chapter records are returned.
 */
function author_theme_library_data() {
    if (!is_user_logged_in() || !current_user_can('read') || !function_exists('ar_tables') || !function_exists('ar_available_book')) {
        return null;
    }
    global $wpdb;
    $tables = ar_tables();
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT chapter_id, position, read_at, updated_at FROM {$tables['progress']} WHERE user_id = %d ORDER BY updated_at DESC, chapter_id DESC",
        get_current_user_id()
    ), ARRAY_A);
    if ($wpdb->last_error || !is_array($rows)) {
        return new WP_Error('author_library_unavailable');
    }
    $data = ['chapters_read' => 0, 'books' => [], 'has_progress' => !empty($rows)];
    foreach ($rows as $row) {
        $chapter_id = (int) $row['chapter_id'];
        $book_id = ar_available_book($chapter_id);
        if (!$book_id) {
            continue;
        }
        if (!empty($row['read_at'])) {
            ++$data['chapters_read'];
        }
        if (!isset($data['books'][$book_id])) {
            $data['books'][$book_id] = [
                'book_id' => $book_id,
                'chapter_id' => $chapter_id,
                'position' => max(0, min(100, (int) round($row['position'] / 100))),
                'marked_read' => !empty($row['read_at']),
                'chapters_read' => 0,
            ];
        }
        if (!empty($row['read_at'])) {
            ++$data['books'][$book_id]['chapters_read'];
        }
    }
    return $data;
}

function author_theme_library_icon($name) {
    $paths = [
        'book' => '<path d="M12 7c-3-3-7-3-10-2v14c3-1 7-1 10 2 3-3 7-3 10-2V5c-3-1-7-1-10 2Zm0 0v14"/>',
        'bookmark' => '<path d="M6 4h12v17l-6-4-6 4z"/>',
        'award' => '<circle cx="12" cy="9" r="6"/><path d="m8 14-2 7 6-3 6 3-2-7"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>',
    ];
    if (!isset($paths[$name])) return;
    // All SVG fragments are fixed, trusted literals above.
    echo '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}
