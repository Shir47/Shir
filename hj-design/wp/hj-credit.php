<?php
if (!defined('ABSPATH')) { exit; }
/**
 * HJ Painting footer credit: adds "Design by AFG WEB" under the legal line
 * on pages that use the HJ Design template.
 */

add_action('template_redirect', function () {
    if (!is_page()) {
        return;
    }
    $id = (int) get_queried_object_id();
    if (!$id || get_post_meta($id, '_wp_page_template', true) !== 'hj-design') {
        return;
    }
    $credit = '<p class="credit" style="margin:14px 0 0;text-align:center;font-size:13.5px;color:#8A94AD">'
        . 'Design by <a href="https://afgweb.com.au/" target="_blank" rel="noopener" style="color:#fff;font-weight:600">AFG WEB</a></p>';

    ob_start(function ($html) use ($credit) {
        $pos = strrpos($html, '</div></footer>');
        if ($pos === false) {
            return $html;
        }
        return substr($html, 0, $pos) . $credit . "\n" . substr($html, $pos);
    });
}, 2);
