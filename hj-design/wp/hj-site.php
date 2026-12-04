<?php
if (!defined('ABSPATH')) { exit; }
/**
 * HJ Painting coded pages.
 * Pages using the "HJ Design" template are rendered as a clean, fast, self-owned document
 * with their own header, footer, SEO tags and business schema. Page text lives in the
 * normal WordPress page content.
 */

if (!function_exists('hjp_pages')) {

    function hjp_pages() {
        $p = get_option('hjp_pages');
        return is_array($p) ? $p : array();
    }

    function hjp_is_preview() {
        $t = get_option('hjp_preview_token');
        return $t && isset($_GET['hj_preview']) && is_string($_GET['hj_preview'])
            && hash_equals((string) $t, $_GET['hj_preview']);
    }

    function hjp_url($key) {
        $pages = hjp_pages();
        if (empty($pages[$key])) {
            return home_url('/');
        }
        if (hjp_is_preview()) {
            return add_query_arg(array('hj_preview' => rawurlencode($_GET['hj_preview']), 'hj_page' => $key), home_url('/'));
        }
        if ((int) get_option('page_on_front') === (int) $pages[$key]) {
            return home_url('/');
        }
        $u = get_permalink($pages[$key]);
        return $u ? $u : home_url('/');
    }

    function hjp_asset($file) {
        $up = wp_get_upload_dir();
        return $up['baseurl'] . '/hj-design/' . $file;
    }

    function hjp_asset_ver($file) {
        $up = wp_get_upload_dir();
        $path = $up['basedir'] . '/hj-design/' . $file;
        return file_exists($path) ? (string) filemtime($path) : '1';
    }

    function hjp_key_of($post_id) {
        $k = array_search((int) $post_id, array_map('intval', hjp_pages()), true);
        return $k === false ? '' : $k;
    }

    function hjp_is_hj_page($post_id) {
        return get_post_meta($post_id, '_wp_page_template', true) === 'hj-design';
    }

    function hjp_ba($id, $p, $alt, $big) {
        $after = wp_get_attachment_image($id, 'large', false, array('alt' => $alt, 'loading' => $big ? 'eager' : 'lazy', 'fetchpriority' => $big ? 'high' : 'auto'));
        $before = wp_get_attachment_image($id, 'large', false, array('alt' => '', 'loading' => $big ? 'eager' : 'lazy', 'aria-hidden' => 'true'));
        return '<div class="ba' . ($big ? ' big' : '') . '" style="--p:' . (int) $p . '%" tabindex="0" role="group" aria-label="Before and after comparison. Use the arrow keys to move the divider.">'
            . $after . '<div class="before">' . $before . '</div>'
            . '<span class="tag l">Before</span><span class="tag r">After</span>'
            . '<div class="line"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg></span></div></div>';
    }

    function hjp_content($post) {
        $html = (string) $post->post_content;
        $html = preg_replace_callback('/\{\{url:([a-z]+)\}\}/', function ($m) {
            return esc_url(hjp_url($m[1]));
        }, $html);
        $html = preg_replace_callback('/\{\{img:(\d+)\|([^|}]*)\|([a-z]*)\}\}/', function ($m) {
            $eager = ($m[3] === 'eager');
            return wp_get_attachment_image((int) $m[1], 'large', false, array('alt' => $m[2], 'loading' => $eager ? 'eager' : 'lazy', 'fetchpriority' => $eager ? 'high' : 'auto'));
        }, $html);
        $html = preg_replace_callback('/\{\{ba:(\d+)\|(\d+)\|([^|}]*)\|([a-z]*)\}\}/', function ($m) {
            return hjp_ba((int) $m[1], (int) $m[2], $m[3], $m[4] === 'big');
        }, $html);
        if (strpos($html, '{{form}}') !== false) {
            $form_id = (int) get_option('hjp_form_id');
            $form = $form_id ? do_shortcode('[wpforms id="' . $form_id . '"]') : '';
            $html = str_replace('{{form}}', $form, $html);
        }
        $html = preg_replace_callback('/\{\{form:(\d+)\}\}/', function ($m) {
            $fid = (int) $m[1];
            return get_post_type($fid) === 'wpforms' ? do_shortcode('[wpforms id="' . $fid . '"]') : '';
        }, $html);
        return $html;
    }

    function hjp_schema($post, $key) {
        $logo = wp_get_attachment_image_url((int) get_option('hjp_logo_id'), 'full');
        $img = wp_get_attachment_image_url(2503, 'large');
        $graph = array();
        $graph[] = array(
            '@type' => 'HousePainter',
            '@id' => home_url('/#business'),
            'name' => 'HJ Painting',
            'url' => home_url('/'),
            'telephone' => '+61470531245',
            'email' => 'info.hjpainting@gmail.com',
            'logo' => $logo,
            'taxID' => '35677541098',
            'image' => $img,
            'description' => 'Licensed and insured residential and commercial painters in Adelaide with more than 15 years of experience.',
            'address' => array('@type' => 'PostalAddress', 'addressLocality' => 'Adelaide', 'addressRegion' => 'SA', 'addressCountry' => 'AU'),
            'areaServed' => array('@type' => 'City', 'name' => 'Adelaide'),
            'openingHoursSpecification' => array(
                array('@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), 'opens' => '07:00', 'closes' => '16:00'),
                array('@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Saturday', 'opens' => '08:00', 'closes' => '13:00'),
            ),
            'hasOfferCatalog' => array('@type' => 'OfferCatalog', 'name' => 'Painting services', 'itemListElement' => array(
                array('@type' => 'Offer', 'itemOffered' => array('@type' => 'Service', 'name' => 'Residential painting')),
                array('@type' => 'Offer', 'itemOffered' => array('@type' => 'Service', 'name' => 'Commercial painting')),
                array('@type' => 'Offer', 'itemOffered' => array('@type' => 'Service', 'name' => 'Interior painting')),
                array('@type' => 'Offer', 'itemOffered' => array('@type' => 'Service', 'name' => 'Exterior painting')),
            )),
        );
        $graph[] = array('@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => 'HJ Painting', 'publisher' => array('@id' => home_url('/#business')));
        if ($key && $key !== 'home') {
            $graph[] = array('@type' => 'BreadcrumbList', 'itemListElement' => array(
                array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
                array('@type' => 'ListItem', 'position' => 2, 'name' => get_the_title($post), 'item' => get_permalink($post)),
            ));
        }
        return wp_json_encode(array('@context' => 'https://schema.org', '@graph' => $graph), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    function hjp_render($post, $is_preview) {
        $key = hjp_key_of($post->ID);
        $title = get_post_meta($post->ID, '_hjp_seo_title', true);
        $desc = get_post_meta($post->ID, '_hjp_seo_desc', true);
        if (!$title) {
            $title = get_the_title($post) . ' | HJ Painting';
        }
        $canonical = ($key === 'home' || (int) get_option('page_on_front') === (int) $post->ID) ? home_url('/') : get_permalink($post);
        $ogimg = wp_get_attachment_image_url(2503, 'large');

        show_admin_bar(false);
        remove_action('wp_head', 'rel_canonical');
        remove_action('wp_head', '_wp_render_title_tag', 1);
        remove_action('wp_head', 'wp_robots', 1);

        // Load only this design's assets plus the form and analytics.
        $strip = function () {
            $keep = array('hjp-site', 'admin-bar', 'dashicons');
            $styles = wp_styles();
            foreach ((array) $styles->queue as $h) {
                if (!in_array($h, $keep, true) && strpos($h, 'wpforms') !== 0) {
                    wp_dequeue_style($h);
                }
            }
            $scripts = wp_scripts();
            foreach ((array) $scripts->queue as $h) {
                if (!in_array($h, $keep, true) && strpos($h, 'wpforms') !== 0 && strpos($h, 'jquery') !== 0 && strpos($h, 'google') !== 0) {
                    wp_dequeue_script($h);
                }
            }
        };
        add_action('wp_enqueue_scripts', function () {
            wp_enqueue_style('hjp-site', hjp_asset('site.css'), array(), hjp_asset_ver('site.css'));
            wp_enqueue_script('hjp-site', hjp_asset('site.js'), array(), hjp_asset_ver('site.js'), array('in_footer' => true, 'strategy' => 'defer'));
        }, 20);
        add_action('wp_enqueue_scripts', $strip, 99999);
        add_action('wp_footer', $strip, 1);

        if ($is_preview) {
            nocache_headers();
            header('X-Robots-Tag: noindex, nofollow');
            do_action('litespeed_control_set_nocache', 'hj design preview');
        }

        $body = hjp_content($post);
        $nav = array('services' => 'Services', 'projects' => 'Projects', 'about' => 'About', 'contact' => 'Contact');
        $logo = wp_get_attachment_image((int) get_option('hjp_logo_id'), 'medium', false, array('alt' => '', 'loading' => 'eager'));
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html($title); ?></title>
<?php if ($desc) : ?><meta name="description" content="<?php echo esc_attr($desc); ?>">
<?php endif; ?>
<?php if ($is_preview || $post->post_status !== 'publish') : ?><meta name="robots" content="noindex, nofollow">
<?php else : ?><meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="<?php echo esc_url($canonical); ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="HJ Painting">
<meta property="og:locale" content="en_AU">
<meta property="og:title" content="<?php echo esc_attr($title); ?>">
<?php if ($desc) : ?><meta property="og:description" content="<?php echo esc_attr($desc); ?>">
<?php endif; ?>
<meta property="og:url" content="<?php echo esc_url($canonical); ?>">
<?php if ($ogimg) : ?><meta property="og:image" content="<?php echo esc_url($ogimg); ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<link rel="preload" href="<?php echo esc_url(hjp_asset('fonts/plus-jakarta-sans.woff2')); ?>" as="font" type="font/woff2" crossorigin>
<script type="application/ld+json"><?php echo hjp_schema($post, $key); ?></script>
<?php wp_head(); ?>
</head>
<body class="hj hj-<?php echo esc_attr($key ? $key : 'page'); ?>">
<?php wp_body_open(); ?>
<a class="sr" href="#main">Skip to content</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></symbol>
<symbol id="shield" viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4.500-3 7.500-7 9-4-1.500-7-4.500-7-9V6z"/><path d="M9 12l2.200 2.200L15 10.200"/></symbol>
<symbol id="id" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.700-1.500 5.300-1.500 6 0M15 10h3M15 14h3"/></symbol>
<symbol id="lift" viewBox="0 0 24 24"><path d="M4 20h16M7 20l10-9M17 20L7 11M6 11h12M8 11V5h8v6"/></symbol>
<symbol id="clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.200 2"/></symbol>
<symbol id="phone" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></symbol>
<symbol id="mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/></symbol>
<symbol id="pin" viewBox="0 0 24 24"><path d="M12 21s7-6.200 7-11a7 7 0 10-14 0c0 4.800 7 11 7 11z"/><circle cx="12" cy="10" r="2.500"/></symbol>
<symbol id="menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
</defs></svg>
<header class="nav"><div class="wrap">
  <a class="brand" href="<?php echo esc_url(hjp_url('home')); ?>" aria-label="HJ Painting home"><?php echo $logo; ?>HJ Painting</a>
  <nav aria-label="Main"><ul id="hj-menu">
<?php foreach ($nav as $k => $label) : ?>    <li<?php echo $k === $key ? ' class="on"' : ''; ?>><a href="<?php echo esc_url(hjp_url($k)); ?>"<?php echo $k === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a></li>
<?php endforeach; ?>
  </ul></nav>
  <div class="nav-r"><span><svg class="ic" aria-hidden="true"><use href="#phone"/></svg><a href="tel:+61470531245">0470 531 245</a></span><a class="btn btn-blue" href="<?php echo esc_url(hjp_url('contact')); ?>">Get a free quote</a>
  <button class="menu-btn" type="button" aria-label="Menu" aria-controls="hj-menu" aria-expanded="false"><svg class="ic" aria-hidden="true"><use href="#menu"/></svg></button></div>
</div></header>
<main id="main">
<?php echo $body; ?>
</main>
<footer><div class="wrap">
  <div class="fg">
    <div><a class="brand" href="<?php echo esc_url(hjp_url('home')); ?>"><?php echo $logo; ?>HJ Painting</a><p>Residential and commercial painters serving Adelaide for more than 15 years.</p></div>
    <div><p class="fh">Services</p><ul><li><a href="<?php echo esc_url(hjp_url('services')); ?>">Residential painting</a></li><li><a href="<?php echo esc_url(hjp_url('services')); ?>">Commercial painting</a></li><li><a href="<?php echo esc_url(hjp_url('services')); ?>">Interior painting</a></li><li><a href="<?php echo esc_url(hjp_url('services')); ?>">Exterior painting</a></li></ul></div>
    <div><p class="fh">Company</p><ul><li><a href="<?php echo esc_url(hjp_url('about')); ?>">About</a></li><li><a href="<?php echo esc_url(hjp_url('projects')); ?>">Projects</a></li><li><a href="<?php echo esc_url(hjp_url('contact')); ?>">Contact</a></li></ul></div>
    <div><p class="fh">Contact</p><ul><li><a href="tel:+61470531245">0470 531 245</a></li><li><a href="mailto:info.hjpainting@gmail.com">info.hjpainting@gmail.com</a></li><li>Adelaide, Australia</li></ul></div>
  </div>
  <div class="legal"><span>&copy; <?php echo esc_html(gmdate('Y')); ?> HJ Painting. All rights reserved.</span><span>Builders Licence BLD283374 &middot; ABN 35 677 541 098</span></div>
</div></footer>
<?php wp_footer(); ?>
</body>
</html>
<?php
    }

    // Offer "HJ Design" in the page template list so WordPress accepts it.
    add_filter('theme_page_templates', function ($templates) {
        $templates['hj-design'] = 'HJ Design';
        return $templates;
    });

    // Private preview links for draft pages: ?hj_preview=<token>&hj_page=<key>
    add_action('template_redirect', function () {
        if (!hjp_is_preview() || empty($_GET['hj_page']) || !is_string($_GET['hj_page'])) {
            return;
        }
        $pages = hjp_pages();
        $key = sanitize_key($_GET['hj_page']);
        if (empty($pages[$key])) {
            return;
        }
        $post = get_post((int) $pages[$key]);
        if (!$post || $post->post_type !== 'page' || !hjp_is_hj_page($post->ID)) {
            return;
        }
        status_header(200);
        hjp_render($post, true);
        exit;
    }, 1);

    // Old addresses from the previous site go to the matching new page.
    add_action('template_redirect', function () {
        $map = get_option('hjp_redirects');
        if (!is_array($map) || !$map || hjp_is_preview() || is_user_logged_in()) {
            return;
        }
        $path = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
        if ($path !== '' && isset($map[$path])) {
            wp_safe_redirect(hjp_url(sanitize_key($map[$path])), 301);
            exit;
        }
    }, 0);

    // Published pages using the template.
    add_action('template_redirect', function () {
        if (!is_page()) {
            return;
        }
        $post = get_queried_object();
        if (!$post || empty($post->ID) || !hjp_is_hj_page($post->ID)) {
            return;
        }
        hjp_render($post, false);
        exit;
    }, 99);
}
