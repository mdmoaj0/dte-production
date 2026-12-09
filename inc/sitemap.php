<?php
/**
 * Production XML sitemap.
 *
 * Locations use the public slug, so alias and collapsed redirects are omitted.
 * Stored canonicals are read to confirm the path, and are not rewritten.
 * On staging the document still names https://dogtrainingelite.com. After the
 * WordPress home URL is the production host, locations follow that host.
 *
 * @package DogTrainingElite
 */

defined('ABSPATH') || exit;

/**
 * Host used inside sitemap <loc> values.
 *
 * @return string
 */
function dte_sitemap_origin() {
    if (function_exists('dte_request_is_staging') && dte_request_is_staging()) {
        return 'https://dogtrainingelite.com';
    }

    return untrailingslashit(home_url());
}

/**
 * Published page records keyed by their managed page key.
 *
 * Read-only. This does not create or repair page meta.
 *
 * @return array<string, object>
 */
function dte_sitemap_page_index() {
    static $index = null;
    if ($index !== null) {
        return $index;
    }

    global $wpdb;
    $index = array();
    $rows = $wpdb->get_results(
        "SELECT p.ID, p.post_status, p.post_modified_gmt, k.meta_value AS page_key
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} k
            ON k.post_id = p.ID AND k.meta_key = '_dte_page_key'
        WHERE p.post_type = 'page'"
    );
    if (!is_array($rows)) {
        return $index;
    }

    foreach ($rows as $row) {
        $key = (string) $row->page_key;
        if ($key !== '') {
            $index[$key] = $row;
        }
    }

    return $index;
}

/**
 * Stored canonicals for the page index, keyed by post ID.
 *
 * @return array<int, string>
 */
function dte_sitemap_canonicals() {
    static $canonicals = null;
    if ($canonicals !== null) {
        return $canonicals;
    }

    $canonicals = array();
    $ids = array();
    foreach (dte_sitemap_page_index() as $row) {
        $ids[] = (int) $row->ID;
    }
    if ($ids === array()) {
        return $canonicals;
    }

    global $wpdb;
    $in = implode(',', $ids);
    $rows = $wpdb->get_results(
        "SELECT post_id, meta_value
        FROM {$wpdb->postmeta}
        WHERE meta_key = '_dte_canonical' AND post_id IN ({$in})"
    );
    if (!is_array($rows)) {
        return $canonicals;
    }

    foreach ($rows as $row) {
        $canonicals[(int) $row->post_id] = (string) $row->meta_value;
    }

    return $canonicals;
}

/**
 * Whether this path is a public canonical, rather than a redirect or asset.
 *
 * @param string $path Path, optionally with a query string.
 * @return bool
 */
function dte_sitemap_path_allowed($path) {
    $path = (string) $path;
    $bare = $path;
    if (strpos($bare, '?') !== false) {
        $bare = substr($bare, 0, strpos($bare, '?'));
    }
    if ($bare === '' || $bare[0] !== '/' || strpos($bare, '..') !== false) {
        return false;
    }
    if ($bare !== '/') {
        $bare = rtrim($bare, '/');
    }

    $blocked = array('/sitemap.xml', '/sitemap_index.xml', '/wp-sitemap.xml', '/robots.txt');
    if (in_array($bare, $blocked, true)) {
        return false;
    }
    if (substr($bare, -12) === '/sitemap.xml') {
        return false;
    }
    if (strpos($bare, '/wp-') === 0 || strpos($bare, '/oak') === 0 || strpos($bare, '/ajax') === 0) {
        return false;
    }
    if (function_exists('dte_resolve_redirect') && dte_resolve_redirect($bare) !== '') {
        return false;
    }

    return true;
}

/**
 * Normalize a public path.
 *
 * @param string $path Raw path.
 * @return string
 */
function dte_sitemap_clean_path($path) {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    if ($path !== '/' && substr($path, -1) === '/') {
        $path = rtrim($path, '/');
    }

    return $path;
}

/**
 * Public path for one managed page, or an empty string when it should be omitted.
 *
 * @param array<string, mixed> $page Page definition.
 * @return string
 */
function dte_sitemap_page_path($page) {
    $status = isset($page['status']) ? (string) $page['status'] : 'publish';
    if ($status !== 'publish') {
        return '';
    }

    $key = isset($page['key']) ? (string) $page['key'] : '';
    $path = dte_sitemap_clean_path(isset($page['path']) ? (string) $page['path'] : '');
    if ($path === '' || $key === '') {
        return '';
    }

    $index = dte_sitemap_page_index();
    $post_id = isset($index[$key]) ? (int) $index[$key]->ID : 0;
    if ($post_id && (string) $index[$key]->post_status !== 'publish') {
        return '';
    }

    if (strpos($key, 'loc-') === 0) {
        $file = get_template_directory() . '/site/restored-pages' . ($path === '/' ? '' : $path) . '/index.html';
        if (!is_file($file)) {
            return '';
        }
    } elseif (!function_exists('dte_is_template_path') || !dte_is_template_path($path)) {
        if (!dte_sitemap_mirror_available($path)) {
            return '';
        }
    }

    $canonical = '';
    if ($post_id && isset(dte_sitemap_canonicals()[$post_id])) {
        $canonical = dte_sitemap_canonicals()[$post_id];
    }
    if ($canonical === '' && !empty($page['canonical'])) {
        $canonical = (string) $page['canonical'];
    }

    if ($canonical !== '' && preg_match('#^https?://#i', $canonical)) {
        $host = strtolower((string) wp_parse_url($canonical, PHP_URL_HOST));
        $host = preg_replace('/:\d+$/', '', $host);
        $host = preg_replace('/^www\./', '', $host);
        if ($host !== 'dogtrainingelite.com') {
            return '';
        }
        $canonical_path = wp_parse_url($canonical, PHP_URL_PATH);
        $canonical_path = dte_sitemap_clean_path(is_string($canonical_path) ? $canonical_path : '/');
        if ($canonical_path !== $path) {
            return '';
        }
    }

    if (!dte_sitemap_path_allowed($path)) {
        return '';
    }

    return $path;
}

/**
 * Whether the mirrored HTML object for a path is available.
 *
 * Missing objects are omitted. A short cache avoids repeating the lookup
 * on every sitemap request. Failures are cached briefly so a later upload
 * can appear without a code change.
 *
 * @param string $path Public path.
 * @return bool
 */
function dte_sitemap_mirror_available($path) {
    $cached = get_transient('dte_sitemap_mirror_v2');
    if (!is_array($cached)) {
        $cached = array();
    }
    if (array_key_exists($path, $cached)) {
        return (bool) $cached[$path];
    }

    $available = false;
    if (function_exists('dte_location_page_file')) {
        $local = dte_location_page_file($path);
        if (is_string($local) && is_readable($local)) {
            $available = true;
        }
    }

    if (!$available) {
        $key = function_exists('dte_page_object_key') ? dte_page_object_key($path) : '';
        $base = function_exists('dte_pages_base') ? dte_pages_base() : '';
        if ($key !== '' && $base !== '') {
            $url = $base . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));
            $response = wp_remote_head($url, array('timeout' => 12, 'redirection' => 2));
            $available = !is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200;
        }
    }

    $cached[$path] = $available;
    set_transient('dte_sitemap_mirror_v2', $cached, HOUR_IN_SECONDS);

    return $available;
}

/**
 * W3C lastmod for a managed page, when a published record has one.
 *
 * @param string $key Page key.
 * @return string
 */
function dte_sitemap_lastmod($key) {
    $index = dte_sitemap_page_index();
    if (!isset($index[$key])) {
        return '';
    }

    $gmt = (string) $index[$key]->post_modified_gmt;
    $stamp = strtotime($gmt . ' UTC');
    if (!$stamp) {
        return '';
    }

    return gmdate('c', $stamp);
}

/**
 * Indexable public paths and optional lastmod values.
 *
 * @return array<string, string>
 */
function dte_sitemap_paths() {
    $paths = array();

    if (function_exists('dte_pages_definitions')) {
        foreach (dte_pages_definitions() as $page) {
            $path = dte_sitemap_page_path($page);
            if ($path === '') {
                continue;
            }
            $paths[$path] = dte_sitemap_lastmod(isset($page['key']) ? (string) $page['key'] : '');
        }
    }

    if (function_exists('dte_get_locations') && function_exists('dte_location_public_slug')) {
        foreach (dte_get_locations() as $location) {
            $slug = dte_location_public_slug($location);
            if ($slug === '') {
                continue;
            }
            $path = '/' . $slug;
            if (!dte_sitemap_path_allowed($path) || isset($paths[$path])) {
                continue;
            }
            $paths[$path] = '';
        }
    }

    if (function_exists('dte_blog_post_is_dte')) {
        $posts = get_posts(
            array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'numberposts' => 100,
                'ignore_sticky_posts' => true,
            )
        );
        foreach ($posts as $post) {
            if (!dte_blog_post_is_dte($post)) {
                continue;
            }
            $path = '/blog?post=' . $post->post_name;
            if (!dte_sitemap_path_allowed($path)) {
                continue;
            }
            $stamp = strtotime($post->post_modified_gmt . ' UTC');
            $paths[$path] = $stamp ? gmdate('c', $stamp) : '';
        }
    }

    if (function_exists('dte_blog_posts_sitemap_paths')) {
        foreach (dte_blog_posts_sitemap_paths() as $path => $lastmod) {
            if (!isset($paths[$path]) && dte_sitemap_path_allowed($path)) {
                $paths[$path] = $lastmod;
            }
        }
    }

    ksort($paths);

    return $paths;
}

/**
 * Absolute production URLs for the sitemap.
 *
 * @return array<int, array{loc: string, lastmod: string}>
 */
function dte_sitemap_entries() {
    $origin = dte_sitemap_origin();
    $entries = array();
    foreach (dte_sitemap_paths() as $path => $lastmod) {
        $loc = $origin . $path;
        $entries[] = array(
            'loc' => $loc,
            'lastmod' => $lastmod,
        );
    }

    return $entries;
}

/**
 * Public location slug to one studio row. Hub members are folded into the hub.
 *
 * @return array<string, array<string, mixed>>
 */
function dte_sitemap_public_locations() {
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = array();
    if (!function_exists('dte_get_locations') || !function_exists('dte_location_public_slug')) {
        return $map;
    }

    foreach (dte_get_locations() as $location) {
        $slug = dte_location_public_slug($location);
        if ($slug === '' || isset($map[$slug])) {
            continue;
        }
        $path = '/' . $slug;
        if (!dte_sitemap_path_allowed($path)) {
            continue;
        }
        $map[$slug] = $location;
    }

    ksort($map);

    return $map;
}

/**
 * Nested paths under one location: templates, extras, Cities We Serve.
 *
 * @param array<string, mixed> $location Location row.
 * @return array<string, string>
 */
function dte_sitemap_location_paths($location) {
    $slug = function_exists('dte_location_public_slug') ? dte_location_public_slug($location) : '';
    if ($slug === '') {
        return array();
    }

    $paths = array();
    $home = '/' . $slug;
    if (dte_sitemap_path_allowed($home)) {
        $paths[$home] = '';
    }

    $rests = function_exists('dte_location_page_rests') ? dte_location_page_rests() : array();
    if (function_exists('dte_location_page_extra_rests')) {
        $extras = dte_location_page_extra_rests();
        if (!empty($extras[$slug]) && is_array($extras[$slug])) {
            $rests = array_merge($rests, $extras[$slug]);
        }
    }
    $rests[] = 'cities-we-serve';
    $rests = array_values(array_unique($rests));

    foreach ($rests as $rest) {
        $rest = trim((string) $rest, '/');
        if ($rest === '' || $rest === 'sitemap.xml') {
            continue;
        }
        $path = '/' . $slug . '/' . $rest;
        if (dte_sitemap_path_allowed($path)) {
            $paths[$path] = '';
        }
    }

    if (function_exists('dte_location_service_cities')) {
        foreach (dte_location_service_cities($location) as $city) {
            if (empty($city['slug'])) {
                continue;
            }
            $path = '/' . $slug . '/cities-we-serve/' . sanitize_title((string) $city['slug']);
            if (dte_sitemap_path_allowed($path)) {
                $paths[$path] = '';
            }
        }
    }

    ksort($paths);

    return $paths;
}

/**
 * Corporate and blog URLs (not under a location slug).
 *
 * @return array<string, string>
 */
function dte_sitemap_national_paths() {
    $locations = dte_sitemap_public_locations();
    $national = array();
    foreach (dte_sitemap_paths() as $path => $lastmod) {
        $bare = $path;
        if (strpos($bare, '?') !== false) {
            $bare = substr($bare, 0, strpos($bare, '?'));
        }
        $bare = $bare === '/' ? '/' : rtrim($bare, '/');
        $segments = array_values(array_filter(explode('/', $bare), 'strlen'));
        if (isset($segments[0], $locations[$segments[0]])) {
            continue;
        }
        $national[$path] = $lastmod;
    }

    return $national;
}

/**
 * @param array<string, string> $paths Path => lastmod.
 * @return array<int, array{loc: string, lastmod: string}>
 */
function dte_sitemap_entries_from_paths($paths) {
    $origin = dte_sitemap_origin();
    $entries = array();
    foreach ($paths as $path => $lastmod) {
        $entries[] = array(
            'loc' => $origin . $path,
            'lastmod' => (string) $lastmod,
        );
    }

    return $entries;
}

/**
 * Print a urlset and stop.
 *
 * @param array<int, array{loc: string, lastmod: string}> $entries Rows.
 */
function dte_sitemap_send_urlset($entries) {
    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=300');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($entries as $entry) {
        echo '  <url><loc>' . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</loc>';
        if ($entry['lastmod'] !== '') {
            echo '<lastmod>' . htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</lastmod>';
        }
        echo "</url>\n";
    }
    echo "</urlset>\n";
    exit;
}

/**
 * Send /sitemap.xml (national pages + blog) and stop.
 */
function dte_serve_xml_sitemap() {
    dte_sitemap_send_urlset(dte_sitemap_entries_from_paths(dte_sitemap_national_paths()));
}

/**
 * Send /sitemap_index.xml and stop.
 */
function dte_serve_xml_sitemap_index() {
    $origin = dte_sitemap_origin();
    $files = array($origin . '/sitemap.xml');
    foreach (array_keys(dte_sitemap_public_locations()) as $slug) {
        $files[] = $origin . '/' . $slug . '/sitemap.xml';
    }

    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($files as $loc) {
        echo '  <sitemap><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</loc></sitemap>' . "\n";
    }
    echo "</sitemapindex>\n";
    exit;
}

/**
 * Send /{slug}/sitemap.xml, or 301 alias/member slugs onto the public location.
 *
 * @param string $slug First path segment.
 */
function dte_serve_xml_location_sitemap($slug) {
    $slug = sanitize_title($slug);
    $locations = dte_sitemap_public_locations();
    if (isset($locations[$slug])) {
        dte_sitemap_send_urlset(dte_sitemap_entries_from_paths(dte_sitemap_location_paths($locations[$slug])));
    }

    $from = '/' . $slug;
    $target = function_exists('dte_resolve_redirect') ? dte_resolve_redirect($from) : '';
    if ($target !== '') {
        $target_path = (string) wp_parse_url($target, PHP_URL_PATH);
        if ($target_path === '' || $target_path === '/') {
            $target_path = $target;
        }
        $target_path = rtrim($target_path, '/');
        if ($target_path !== '' && $target_path !== $from) {
            wp_redirect(dte_sitemap_origin() . $target_path . '/sitemap.xml', 301);
            exit;
        }
    }

    $row = function_exists('dte_get_location_by_slug') ? dte_get_location_by_slug($slug) : null;
    if (is_array($row)) {
        dte_sitemap_send_urlset(dte_sitemap_entries_from_paths(dte_sitemap_location_paths($row)));
    }

    status_header(404);
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>' . "\n";
    exit;
}

/**
 * Path from REQUEST_URI so sitemap.xml is seen even when WP rewrites the host.
 *
 * @return string
 */
function dte_sitemap_request_path() {
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $parsed = parse_url($uri, PHP_URL_PATH);
    $path = is_string($parsed) && $parsed !== '' ? $parsed : '/';
    $path = strtolower(preg_replace('#/+#', '/', $path));
    if ($path !== '/' ) {
        $path = rtrim($path, '/');
    }

    return $path === '' ? '/' : $path;
}

/**
 * Apex host → www. Sitemap loc values and GSC use www.
 */
function dte_sitemap_force_www() {
    if (empty($_SERVER['HTTP_HOST'])) {
        return;
    }
    $host = strtolower(preg_replace('/:\d+$/', '', (string) wp_unslash($_SERVER['HTTP_HOST'])));
    if ($host !== 'dogtrainingelite.com') {
        return;
    }
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $query = isset($_SERVER['QUERY_STRING']) ? (string) wp_unslash($_SERVER['QUERY_STRING']) : '';
    if ($query !== '' && strpos($uri, '?') === false) {
        $uri .= '?' . $query;
    }
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    wp_redirect('https://www.dogtrainingelite.com' . $uri, 301);
    exit;
}

/**
 * Serve XML sitemaps before Yoast and before location 404 HTML.
 */
function dte_sitemap_intercept_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    $path = dte_sitemap_request_path();
    $is_xml = ($path === '/sitemap.xml' || $path === '/sitemap_index.xml' || $path === '/wp-sitemap.xml' || (bool) preg_match('#^/[a-z0-9-]+/sitemap\\.xml$#', $path));
    if (!$is_xml) {
        return;
    }

    dte_sitemap_force_www();

    if ($path === '/sitemap_index.xml' || $path === '/wp-sitemap.xml') {
        dte_serve_xml_sitemap_index();
    }
    if ($path === '/sitemap.xml') {
        dte_serve_xml_sitemap();
    }
    if (preg_match('#^/([a-z0-9-]+)/sitemap\\.xml$#', $path, $match)) {
        dte_serve_xml_location_sitemap($match[1]);
    }
}

add_action('plugins_loaded', 'dte_sitemap_intercept_request', 0);
add_action('init', 'dte_sitemap_intercept_request', 0);
add_action('template_redirect', 'dte_sitemap_intercept_request', 0);
add_filter('wp_sitemaps_enabled', '__return_false');
add_filter('wpseo_enable_xml_sitemap', '__return_false');
