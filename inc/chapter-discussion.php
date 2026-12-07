<?php

function author_theme_chapter_paragraphs($content) {
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $content;
    }

    $comments = get_comments([
        'post_id' => get_the_ID(),
        'status' => 'approve',
        'type' => 'comment',
        'meta_key' => 'author_chapter_paragraph',
    ]);
    $counts = [];
    foreach ($comments as $comment) {
        $paragraph = (int) get_comment_meta($comment->comment_ID, 'author_chapter_paragraph', true);
        $counts[$paragraph] = ($counts[$paragraph] ?? 0) + 1;
    }

    $html = new WP_HTML_Tag_Processor($content);
    $index = 0;
    while ($html->next_tag('P')) {
        $html->set_attribute('data-chapter-paragraph', (string) ++$index);
        if (isset($counts[$index])) {
            $html->set_attribute('data-chapter-comment-count', (string) $counts[$index]);
        }
    }
    return $html->get_updated_html();
}

function author_theme_chapter_thread($source) {
    return is_string($source) && preg_match('/^[1-9][0-9]{0,6}$/D', $source) ? (int) $source : 0;
}

add_filter('preprocess_comment', function ($comment) {
    $post_id = (int) $comment['comment_post_ID'];
    if (get_post_type($post_id) !== 'chapter') {
        return $comment;
    }

    $parent_id = (int) ($comment['comment_parent'] ?? 0);
    $parent = $parent_id ? get_comment($parent_id) : null;
    $paragraph = $parent_id
        ? ($parent && (int) $parent->comment_post_ID === $post_id ? (int) get_comment_meta($parent->comment_ID, 'author_chapter_paragraph', true) : 0)
        : author_theme_chapter_thread($_POST['author_chapter_paragraph'] ?? '');

    if ($paragraph && !post_password_required($post_id) && in_array($comment['comment_type'] ?? '', ['', 'comment'], true)) {
        $comment['comment_meta']['author_chapter_paragraph'] = $paragraph;
    }
    return $comment;
});

add_filter('comment_post_redirect', function ($location, $comment) {
    $paragraph = (int) get_comment_meta($comment->comment_ID, 'author_chapter_paragraph', true);
    if (!$paragraph || get_post_type($comment->comment_post_ID) !== 'chapter') {
        return $location;
    }

    parse_str((string) wp_parse_url($location, PHP_URL_QUERY), $query);
    $query = array_intersect_key($query, array_flip(['unapproved', 'moderation-hash']));
    $query['paragraph'] = $paragraph;
    return add_query_arg($query, get_permalink($comment->comment_post_ID)) . '#comment-' . $comment->comment_ID;
}, 10, 2);

    
// Chapters normally invite discussion. An explicitly closed chapter stays closed.
add_filter('get_default_comment_status', function ($status, $post_type, $comment_type) {
    return 'chapter' === $post_type && 'comment' === $comment_type ? 'open' : $status;
}, 10, 3);

// A paragraph-specific response must not be cached as a whole-chapter response.
add_action('template_redirect', function () {
    if (is_singular('chapter') && author_theme_chapter_thread($_GET['paragraph'] ?? '')) {
        nocache_headers();
    }
});
