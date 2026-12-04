<?php
if (!defined('ABSPATH')) { exit; }
/**
 * HJ Painting SEO extras: Australian English, a tidy sitemap, and local and service markup
 * on pages that use the HJ Design template.
 */

add_filter('language_attributes', function ($out) {
    return is_admin() ? $out : preg_replace('/lang="[^"]*"/', 'lang="en-AU"', (string) $out);
});

// Author archives are not real content on this site, so keep them out of the sitemap.
add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
    return $name === 'users' ? false : $provider;
}, 10, 2);

add_action('wp_head', function () {
    if (!is_page()) {
        return;
    }
    $id = (int) get_queried_object_id();
    if (!$id || get_post_meta($id, '_wp_page_template', true) !== 'hj-design') {
        return;
    }
    echo '<meta name="geo.region" content="AU-SA">' . "\n";
    echo '<meta name="geo.placename" content="Adelaide">' . "\n";

    $names = array(
        'residential' => 'Residential painting',
        'commercial' => 'Commercial painting',
        'interior' => 'Interior painting',
        'exterior' => 'Exterior painting',
    );
    $pages = get_option('hjp_pages');
    $key = is_array($pages) ? array_search($id, array_map('intval', $pages), true) : false;
    if ($key === false || !isset($names[$key])) {
        return;
    }
    $service = array(
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $names[$key] . ' in Adelaide',
        'serviceType' => $names[$key],
        'url' => get_permalink($id),
        'description' => (string) get_post_meta($id, '_hjp_seo_desc', true),
        'provider' => array('@id' => home_url('/#business')),
        'areaServed' => array('@type' => 'City', 'name' => 'Adelaide'),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($service, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 5);
