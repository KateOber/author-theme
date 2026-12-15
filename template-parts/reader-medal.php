<?php
defined('ABSPATH') || exit;
$paths = [
    'book' => '<path d="M12 7c-3-3-7-3-10-2v14c3-1 7-1 10 2 3-3 7-3 10-2V5c-3-1-7-1-10 2Zm0 0v14"/>',
    'flame' => '<path d="M12 2c2 5 5 6 6 9 3 7-5 13-10 9-4-3-3-8 0-11 0 3 2 4 3 3 2-2 2-5 1-10Z"/>',
    'stack' => '<path d="M4 5h15v4H4zM6 10h15v4H6zM3 15h16v4H3z"/>',
    'star' => '<path d="m12 2 3.2 6.6 7.3 1-5.3 5.2 1.3 7.2-6.5-3.4L5.5 22l1.3-7.2-5.3-5.2 7.3-1z"/>',
    'bookmark' => '<path d="M6 4h12v17l-6-4-6 4z"/>',
    'collection' => '<path d="M4 3h12v15l-6-4-6 4zM19 7v14l-4-3"/>',
];
$icon = $paths[$args['icon'] ?? 'book'] ?? $paths['book'];
?>
<svg viewBox="0 0 72 80" focusable="false" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <path class="medal-ribbon" d="M21 45 15 77 29 70 36 76 43 70 57 77 51 45Z"/>
    <circle class="medal-disc" cx="36" cy="32" r="29"/>
    <circle class="medal-ring" cx="36" cy="32" r="24" fill="none" stroke="currentColor" opacity=".65"/>
    <g transform="translate(24 20)" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?php echo $icon; // fixed trusted SVG fragments ?></g>
</svg>
