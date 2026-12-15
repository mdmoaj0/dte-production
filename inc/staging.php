<?php
/**
 * Staging SEO guards and environment-aware public URLs.
 *
 * Local and other non-production hosts stay out of search indexes.
 * At launch, set the WordPress home and site URL to https://dogtrainingelite.com
 * and turn Settings → Reading → "Discourage search engines" off. This file
 * then stops sending noindex, and robots.txt allows crawling and names
 * /sitemap.xml. Do not ship that cutover while the site is still on localhost.
 *
 * @package DogTrainingElite
 */

defined('ABSPATH') || exit;

/**
 * True when this install must not be indexed.
 *
 * Production is only the public Dog Training Elite host. Every other host,
 * including localhost, is treated as staging.
 *
 * @return bool
 */
function dte_request_is_staging() {
    $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $host = preg_replace('/:\d+$/', '', $host);

    return !in_array($host, array('dogtrainingelite.com', 'www.dogtrainingelite.com'), true);
}

/**
 * Send the staging robots header on front-end responses.
 */
function dte_send_staging_headers() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }
    if (!dte_request_is_staging() || headers_sent()) {
        return;
    }

    header('X-Robots-Tag: noindex, nofollow', true);
}

/**
 * Local media URL when the file is on disk, otherwise the media mirror.
 *
 * @param string $relative Path under the media root, such as oak/files/logo.png.
 * @return string
 */
function dte_public_media_url($relative) {
    $relative = str_replace('\\', '/', (string) $relative);
    $query = '';
    $hash = '';
    if (strpos($relative, '#') !== false) {
        $hash = substr($relative, strpos($relative, '#'));
        $relative = substr($relative, 0, strpos($relative, '#'));
    }
    if (strpos($relative, '?') !== false) {
        $query = substr($relative, strpos($relative, '?'));
        $relative = substr($relative, 0, strpos($relative, '?'));
    }
    $relative = rawurldecode(ltrim($relative, '/'));
    $relative = preg_replace('#/\./#', '/', $relative);
    if ($relative === '' || strpos($relative, '..') !== false) {
        return '';
    }

    $file = dte_media_local_dir() . '/' . $relative;
    $encoded = implode('/', array_map('rawurlencode', explode('/', $relative)));
    if (is_file($file) && filesize($file) > 0) {
        return rtrim(get_template_directory_uri(), '/') . '/site/media/' . $encoded . $query . $hash;
    }

    return dte_supabase_media_base() . '/' . $encoded . $query . $hash;
}

/**
 * Point production-domain page and asset URLs at this install.
 *
 * Oak media is served from the local media directory when the file exists.
 * Other dogtrainingelite.com URLs follow home_url(), so staging does not
 * advertise the production origin and production stays on its own host.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_rewrite_origin_urls($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }

    $html = preg_replace_callback(
        '#https?://(?:www\.)?dogtrainingelite\.com/(oak/[^"\'\s<)]*)#i',
        static function ($matches) {
            $url = dte_public_media_url($matches[1]);
            return $url !== '' ? $url : $matches[0];
        },
        $html
    );

    $home = untrailingslashit(home_url());
    return str_replace(
        array(
            'https://www.dogtrainingelite.com',
            'http://www.dogtrainingelite.com',
            'https://dogtrainingelite.com',
            'http://dogtrainingelite.com',
        ),
        array($home, $home, $home, $home),
        $html
    );
}

/**
 * Canonical URL for the current public request, on this install's host.
 *
 * @return string
 */
function dte_public_canonical_url() {
    $path = function_exists('dte_request_path') ? dte_request_path() : '/';
    $post = function_exists('dte_blog_query_value') ? dte_blog_query_value('post') : '';
    if ($post !== '') {
        if (function_exists('dte_blog_managed_canonical_url')) {
            $managed = dte_blog_managed_canonical_url($path, $post);
            if ($managed !== '') {
                return $managed;
            }
        }
        if (function_exists('dte_blog_pages_canonical')) {
            $blog_canonical = dte_blog_pages_canonical($path, $post);
            if ($blog_canonical !== '') {
                return $blog_canonical;
            }
        }
        return add_query_arg('post', $post, home_url($path === '/' ? '/' : $path));
    }

    if (function_exists('dte_page_locations_canonical')) {
        $location_canonical = dte_page_locations_canonical($path);
        if ($location_canonical !== '') {
            return $location_canonical;
        }
    }

    $custom = '';
    if (function_exists('dte_pages_current') && function_exists('dte_pages_find') && function_exists('dte_pages_seo_for')) {
        $page = dte_pages_current();
        if (is_array($page)) {
            $id = dte_pages_find($page['key'], $page['path']);
            $seo = dte_pages_seo_for($id, $page);
            if (!empty($seo['canonical'])) {
                $custom = (string) $seo['canonical'];
            }
        }
    }

    if ($custom !== '') {
        if (preg_match('#^https?://#i', $custom)) {
            $custom_path = parse_url($custom, PHP_URL_PATH);
            $custom_query = parse_url($custom, PHP_URL_QUERY);
            $url = home_url(is_string($custom_path) && $custom_path !== '' ? $custom_path : '/');
            if (is_string($custom_query) && $custom_query !== '') {
                $url .= '?' . $custom_query;
            }
            return $url;
        }
        if ($custom[0] !== '/') {
            $custom = '/' . $custom;
        }
        return home_url($custom);
    }

    return home_url($path === '/' ? '/' : $path);
}

/**
 * Self canonical, local og:url, and staging noindex.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_apply_document_meta($html) {
    if (!is_string($html) || $html === '' || stripos($html, '</head>') === false) {
        return $html;
    }

    $canonical = esc_url(dte_public_canonical_url());
    $canon_tag = '<link rel="canonical" href="' . $canonical . '" />';
    if (preg_match('#<link\b[^>]*rel=["\']canonical["\'][^>]*>#i', $html)) {
        $html = preg_replace('#<link\b[^>]*rel=["\']canonical["\'][^>]*>#i', $canon_tag, $html, 1);
    } else {
        $html = preg_replace('#</head>#i', $canon_tag . '</head>', $html, 1);
    }

    $html = preg_replace_callback(
        '#<meta\b[^>]*property=["\']og:url["\'][^>]*>#i',
        static function ($matches) use ($canonical) {
            $tag = $matches[0];
            if (preg_match('/\bcontent=(["\'])(.*?)\1/i', $tag)) {
                return preg_replace('/\bcontent=(["\'])(.*?)\1/i', 'content=$1' . $canonical . '$1', $tag, 1);
            }
            return $tag;
        },
        $html
    );

    if (dte_request_is_staging()) {
        $robots = '<meta name="robots" content="noindex, nofollow" />';
        if (preg_match('#<meta\b[^>]*name=["\']robots["\'][^>]*>#i', $html)) {
            $html = preg_replace('#<meta\b[^>]*name=["\']robots["\'][^>]*>#i', $robots, $html, 1);
        } else {
            $html = preg_replace('#</head>#i', $robots . '</head>', $html, 1);
        }
    }

    // Twitter cards from existing OG/title when the document has no twitter:card yet.
    if (stripos($html, 'twitter:card') === false) {
        $tw_title = '';
        $tw_desc  = '';
        $tw_image = '';
        if (preg_match('#<meta\b[^>]*property=["\']og:title["\'][^>]*content=(["\'])(.*?)\1#i', $html, $m)
            || preg_match('#<meta\b[^>]*content=(["\'])(.*?)\1[^>]*property=["\']og:title["\']#i', $html, $m)) {
            $tw_title = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        } elseif (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
            $tw_title = trim(html_entity_decode(wp_strip_all_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        }
        if (preg_match('#<meta\b[^>]*property=["\']og:description["\'][^>]*content=(["\'])(.*?)\1#i', $html, $m)
            || preg_match('#<meta\b[^>]*content=(["\'])(.*?)\1[^>]*property=["\']og:description["\']#i', $html, $m)
            || preg_match('#<meta\b[^>]*name=["\']description["\'][^>]*content=(["\'])(.*?)\1#i', $html, $m)) {
            $tw_desc = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('#<meta\b[^>]*property=["\']og:image["\'][^>]*content=(["\'])(.*?)\1#i', $html, $m)
            || preg_match('#<meta\b[^>]*content=(["\'])(.*?)\1[^>]*property=["\']og:image["\']#i', $html, $m)) {
            $tw_image = $m[2];
        }

        $tags = '<meta name="twitter:card" content="summary_large_image" />';
        if ($tw_title !== '') {
            $tags .= '<meta name="twitter:title" content="' . esc_attr($tw_title) . '" />';
        }
        if ($tw_desc !== '') {
            $tags .= '<meta name="twitter:description" content="' . esc_attr($tw_desc) . '" />';
        }
        if ($tw_image !== '') {
            $tags .= '<meta name="twitter:image" content="' . esc_url($tw_image) . '" />';
        }
        $html = preg_replace('#</head>#i', $tags . '</head>', $html, 1);
    }

    return $html;
}

/**
 * robots.txt for this host. Production uses the static file in /site/robots.txt.
 */
function dte_serve_robots_txt() {
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    if (dte_request_is_staging()) {
        header('X-Robots-Tag: noindex, nofollow', true);
        echo "User-agent: *\nDisallow: /\n";
        exit;
    }

    $file = get_template_directory() . '/site/robots.txt';
    if (is_readable($file)) {
        readfile($file);
        exit;
    }

    echo "User-agent: *\nAllow: /\nSitemap: https://www.dogtrainingelite.com/sitemap_index.xml\n";
    exit;
}

/**
 * Always use www on production so ajax, cookies, and zip lookup share one host.
 *
 * Paid ads land on the bare domain with utm_/gclid/fbclid. Keep the full
 * query string on the 301, and do not let caches store a query-less Location.
 */
function dte_force_www_host_redirect() {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return;
	}
	if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
		return;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( $host !== 'dogtrainingelite.com' ) {
		return;
	}

	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	if ( $uri === '' || $uri[0] !== '/' ) {
		$uri = '/' . ltrim( $uri, '/' );
	}

	// Some proxies leave the path in REQUEST_URI and the tracking params only
	// in QUERY_STRING. Rebuild so UTMs survive apex → www.
	$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';
	if ( $query !== '' && strpos( $uri, '?' ) === false ) {
		$uri .= '?' . $query;
	}

	$target = 'https://www.dogtrainingelite.com' . $uri;
	if ( ! headers_sent() ) {
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
		header( 'Location: ' . $target, true, 301 );
		exit;
	}
}

add_action('send_headers', 'dte_send_staging_headers');
add_action('init', 'dte_force_www_host_redirect', 0);
add_action('template_redirect', 'dte_force_www_host_redirect', -20);
