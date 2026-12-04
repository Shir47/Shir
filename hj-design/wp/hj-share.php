<?php
if (!defined('ABSPATH')) { exit; }
/**
 * HJ Painting link previews: when a page is shared (WhatsApp, Messenger, SMS, Facebook),
 * show its own designed 1200x630 card instead of a plain photo.
 * Cards live in wp-content/uploads/hj-design/share/<page key>.jpg.
 */

add_action('template_redirect', function () {
    if (!is_page()) {
        return;
    }
    $id = (int) get_queried_object_id();
    if (!$id || get_post_meta($id, '_wp_page_template', true) !== 'hj-design') {
        return;
    }
    $pages = get_option('hjp_pages');
    $key = is_array($pages) ? array_search($id, array_map('intval', $pages), true) : false;
    if ($key === false || !preg_match('/^[a-z0-9-]+$/', (string) $key)) {
        return;
    }
    $file = WP_CONTENT_DIR . '/uploads/hj-design/share/' . $key . '.jpg';
    if (!is_readable($file)) {
        return;
    }
    $url = content_url('uploads/hj-design/share/' . $key . '.jpg') . '?v=' . (int) filemtime($file);
    $alt = get_the_title($id) . ' | HJ Painting, licensed painters in Adelaide';
    $tags = '<meta property="og:image" content="' . esc_url($url) . '">' . "\n"
        . '<meta property="og:image:secure_url" content="' . esc_url($url) . '">' . "\n"
        . '<meta property="og:image:type" content="image/jpeg">' . "\n"
        . '<meta property="og:image:width" content="1200">' . "\n"
        . '<meta property="og:image:height" content="630">' . "\n"
        . '<meta property="og:image:alt" content="' . esc_attr($alt) . '">' . "\n"
        . '<meta name="twitter:image" content="' . esc_url($url) . '">' . "\n"
        . '<meta name="theme-color" content="#2F5BEA">';

    ob_start(function ($html) use ($tags) {
        $count = 0;
        $out = preg_replace_callback('/<meta property="og:image" content="[^"]*">/', function () use ($tags) {
            return $tags;
        }, $html, 1, $count);
        if ($out === null) {
            return $html;
        }
        if (!$count) {
            $out = preg_replace_callback('/<\/head>/i', function () use ($tags) {
                return $tags . "\n</head>";
            }, $html, 1);
            return $out === null ? $html : $out;
        }
        return $out;
    });
}, 1);
