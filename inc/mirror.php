<?php

/**
 * Serves the public Dog Training Elite mirror on the WordPress front end.
 * Admin, login, and REST requests are left to WordPress.
 */

function dte_pages_base() {
    if (defined('DTE_PAGES_BASE') && DTE_PAGES_BASE) {
        return rtrim(DTE_PAGES_BASE, '/');
    }

    return 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/pages';
}

function dte_supabase_media_base() {
    return 'https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media';
}

function dte_media_local_dir() {
    return get_template_directory() . '/site/media';
}

function dte_media_base() {
    if (defined('DTE_MEDIA_BASE') && DTE_MEDIA_BASE) {
        return rtrim(DTE_MEDIA_BASE, '/');
    }

    // Do not use /wp-content/themes/{hash}/site/media/oak/files — that 404s on
    // WP Engine even when the folder exists. Images live on Supabase.
    return dte_supabase_media_base();
}

function dte_rewrite_supabase_media_urls($html) {
    $remote = dte_supabase_media_base();
    $local_base = rtrim(get_template_directory_uri(), '/') . '/site/media';
    $local_dir = dte_media_local_dir();

    $resolve = static function ($raw_path) use ($remote, $local_base, $local_dir) {
        $path = rawurldecode(rtrim($raw_path, " \t"));
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/\./#', '/', $path);
        $path = ltrim($path, '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return null;
        }
        $file = $local_dir . '/' . $path;
        $parts = array_map('rawurlencode', explode('/', $path));
        // oak/files is not served from the hashed theme directory on WP Engine.
        if (strpos($path, 'oak/files/') === 0) {
            return $remote . '/' . implode('/', $parts);
        }
        if (is_file($file) && filesize($file) > 0) {
            return $local_base . '/' . implode('/', $parts);
        }
        return $remote . '/' . implode('/', $parts);
    };

    $html = preg_replace_callback(
        '#' . preg_quote($remote, '#') . '/([^"\'\s>]+)#',
        static function ($matches) use ($resolve) {
            $url = $resolve($matches[1]);
            return $url !== null ? $url : $matches[0];
        },
        $html
    );

    $html = preg_replace_callback(
        '#' . preg_quote($local_base, '#') . '/([^"\'\s>]+)#',
        static function ($matches) use ($resolve) {
            $url = $resolve($matches[1]);
            return $url !== null ? $url : $matches[0];
        },
        $html
    );

    // Any leftover hashed-theme oak/files URL (relative or absolute) → Supabase.
    $html = preg_replace(
        '#(?:https?://[^"\'\s>]+)?/wp-content/themes/[^/"\'\s>]+/site/media(/oak/files/[^"\'\s>?]+)#i',
        rtrim($remote, '/') . '$1',
        $html
    );

    return $html;
}

function dte_serve_local_media_file($file) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $map = array(
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'ttf' => 'font/ttf',
        'json' => 'application/json',
        'mp4' => 'video/mp4',
        'pdf' => 'application/pdf',
    );
    status_header(200);
    $mime = isset($map[$ext]) ? $map[$ext] : 'application/octet-stream';
    if (!isset($map[$ext]) && function_exists('mime_content_type')) {
        $detected = mime_content_type($file);
        if (is_string($detected) && $detected !== '' && $detected !== 'text/plain') {
            $mime = $detected;
        }
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($file));
    header('Cache-Control: public, max-age=86400');
    readfile($file);
    exit;
}

function dte_request_raw_path() {
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
    if (function_exists('wp_unslash')) {
        $uri = wp_unslash($uri);
    }
    $path = parse_url($uri, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '/';
    }

    return $path;
}

function dte_request_path() {
    $path = preg_replace('#/+#', '/', dte_request_raw_path());
    if (!is_string($path) || $path === '') {
        return '/';
    }

    if ($path !== '/' && substr($path, -1) === '/') {
        $path = rtrim($path, '/');
    }

    $path = $path === '' ? '/' : $path;
    if ($path !== '/' && !dte_is_wordpress_request($path)) {
        $path = strtolower($path);
    }

    return $path === '' ? '/' : $path;
}

function dte_is_wordpress_request($path) {
    $prefixes = array(
        '/wp-admin',
        '/wp-json',
        '/wp-content',
        '/wp-includes',
    );
    foreach ($prefixes as $prefix) {
        if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
            return true;
        }
    }

    $files = array(
        '/wp-login.php',
        '/wp-cron.php',
        '/wp-comments-post.php',
        '/xmlrpc.php',
    );

    return in_array($path, $files, true);
}

function dte_slug_aliases() {
    return array(
        // Existing studio aliases
        'austintx' => 'austin',
        'chicagoland' => 'chicago',
        'chitown' => 'chicago',
        'greater-philadelphia' => 'philadelphia',
        'greater-tampa-south-hillsborough' => 'tampa',
        'hillcountry' => 'austin',
        'nm' => 'albuquerque',
        'north-east-houston' => 'houston',
        'north-orlando' => 'orlando',
        'northeast-ohio' => 'cleveland',
        'orlando-fl' => 'orlando',
        'south-houston' => 'houston',
        'southie' => 'boston',
        'west-houston' => 'houston',
        'west-philadelphia' => 'philadelphia',
        'dfw' => 'dallas',
        'main-line' => 'west-philadelphia',
        'sanantonio' => 'san-antonio',
        'gilbertaz' => 'gilbert',
        'mesaaz' => 'mesa',
        'phoenixaz' => 'phoenix',
        'scottsdale-az' => 'scottsdale',
        'denver-co' => 'denver',
        'boston-ma' => 'boston',
        'pittsburgh-pa' => 'pittsburgh',
        'corpus-christi-tx' => 'corpus-christi',
        'dallas-fort-worth' => 'dallas',
        'dallas-fort-worth-tx' => 'dallas',
        'dallasfortworth' => 'dallas',
        'west-palm-beach' => 'palm-beach-county',
        'west-tampa' => 'tampa',
        'emerald-coast' => 'panama-city',
        'emeraldcoast' => 'panama-city',
        'south-hillsborough' => 'tampa',
        'cobbcounty' => 'atlanta',
        'cobb-county' => 'atlanta',
        'tooelevalley' => 'tooele-valley',

        // Display-name aliases → canonical location slugs (301)
        'broward' => 'fort-lauderdale',
        'broward-county' => 'fort-lauderdale',
        'wilmington-nc' => 'wilmington',
        'coastal-bend' => 'corpus-christi',
        'first-coast' => 'jacksonville',
        'greater-new-hampshire' => 'manchester',
        'greater-nh' => 'manchester',
        'lowcountry' => 'charleston',
        'michiana' => 'south-bend',
        'midlands' => 'columbia-sc',
        'midlands-sc' => 'columbia-sc',
        'new-hampshire' => 'manchester',
        'northeast-indiana' => 'fort-wayne',
        'northeast-wisconsin' => 'green-bay',
        'northern-central-nj' => 'bridgewater',
        'northern-michigan' => 'traverse-city',
        'northern-utah' => 'davis-weber-county',
        'okc' => 'oklahoma-city',
        'southeast-michigan' => 'metro-detroit',
        'southern-connecticut' => 'connecticut',
        'southern-ct' => 'connecticut',
        'southwest-las-vegas' => 'las-vegas',
        'sw-las-vegas'        => 'las-vegas',
        'treasure-coast' => 'port-st-lucie',
        'treasurecoast' => 'port-st-lucie',
        'greater-nashville' => 'hendersonville',
        'new-haven' => 'connecticut',
        'western-chicago' => 'naperville',
        'twin-cities' => 'minneapolis',
        'upstate-sc' => 'greenville',
        'west-michigan' => 'grand-rapids',

        // Live 404s from the Dec 1 short-link sheet (P0/P1). Do not alias
        // hubs that already 200: austin, boston, chicago, cleveland, houston,
        // orlando, philadelphia, tampa, myrtle-beach, utah-county.
        'albuquerque-santa-fe' => 'albuquerque',
        'carmel' => 'carmel-fishers',
        'central-nashville' => 'nashville',
        'chicagoland-north' => 'chicagoland',
        'chi-town' => 'chitown',
        'fishers' => 'carmel-fishers',
        'grand-strand' => 'myrtle-beach',
        'greater-cincinnati' => 'cincinnati',
        'greater-pittsburgh' => 'pittsburgh',
        'greater-tampa' => 'tampa',
        'hill-country' => 'hillcountry',
        'howard-and-anne-arundel-county' => 'howard-county',
        'kenosha-and-racine' => 'kenosha',
        'northeast-atlanta' => 'atlanta',
        'northern-central-new-jersey' => 'bridgewater',
        'santa-fe' => 'albuquerque',
        'sarasota-venice' => 'sarasota',
        'south-boston' => 'southie',
        'southwest-florida' => 'sarasota',
        'swfl' => 'sarasota',
        'venice' => 'sarasota',
        'westchester' => 'westchester-county',
        'pensacola-fl' => 'pensacola',
        'boulder-co' => 'boulder',
        'southeast-louisana' => 'new-orleans',
        'southeast-louisiana' => 'new-orleans',
    );
}

/**
 * Exact path redirects. The agency spreadsheet is not in this project, so
 * this list stays empty until a confirmed source and destination are known.
 *
 * @return array<string, string>
 */
function dte_exact_redirects() {
    return array(
        '/careers' => '/about/careers',
        '/facilitytraining' => '/facility-training',
        '/dfw' => '/dallas',
        // Confirmed: no West Atlanta franchise page. City page under Atlanta.
        '/west-atlanta' => '/atlanta/cities-we-serve/west-atlanta',
        '/port-charlotte' => '/sarasota/cities-we-serve/port-charlotte',
        '/swfl' => '/sarasota',
        '/southwest-florida' => '/sarasota',
        '/news' => '/blog',
        '/about/about' => '/about',
        '/puppy-training-classes' => '/training/puppy',
        '/house-training-a-dog' => '/behavior-solutions/potty-training',
        '/dog-tricks' => '/training',
        '/how-to-train-a-puppy-to-lie-down' => '/training/puppy',
        '/dog-on-the-bed' => '/blog',
        '/petsafe-yard-park-remote-dog-trainer-review-best-selling-and-highest-rated-dog-training-collar' => '/blog',
        '/houston/contact/north-east-houston' => '/houston/contact?location=north-east-houston',
        '/sw-las-vegas' => '/las-vegas',
        '/southwest-las-vegas' => '/las-vegas',
        '/emerald-coast' => '/panama-city',
        '/emeraldcoast' => '/panama-city',
        '/training/retired-k9-training' => '/training',
        '/miami' => '/locations',
        '/{fran_facebook_url}' => '/',
        '/+dogtrainingeliteinc' => '/',
    );
}

/**
 * Old-site redirect map: 301 only for URLs that currently 404.
 * Live 200 pages from the same sheet are not listed here.
 *
 * @return array<string, string>
 */
function dte_old_path_redirects() {
    return array(
        '/atlanta/training/anxiety-aggression/aggressive-dog-training' => '/atlanta/training/anxiety-aggression',
        '/baton-rouge' => '/albuquerque',
        '/baton-rouge/contact' => '/new-orleans/contact',
        '/boulder' => '/',
        '/boulder/cities-we-serve/evans' => '/',
        '/central-kentucky/cities-we-serve/versailles' => '/lexington/cities-we-serve/versailles',
        '/chicago/training/rescue-dog-training' => '/chicago/training/obedience',
        '/colorado-springs' => '/',
        '/colorado-springs/about/faqs' => '/',
        '/colorado-springs/about/in-the-community/e-collar-dog-training' => '/',
        '/colorado-springs/cities-we-serve/dog-training-air-force-academy' => '/',
        '/colorado-springs/professional-dog-trainers/doberman-training' => '/',
        '/colorado-springs/training/obedience/positive-reinforcement' => '/',
        '/colorado-springs/training/service-dog/ptsd-service-dog' => '/',
        '/columbia-sc/training/anxiety-aggression/aggressive-dog-training' => '/columbia-sc/training/anxiety-aggression',
        '/dallas/about/partners' => '/dallas/about',
        '/dallas/training/puppy/puppy-training-classes' => '/dallas/classes/puppy',
        '/dallas/training/rescue-dog-training' => '/dallas/training/obedience',
        '/fort-collins' => '/',
        '/franchise/the-pet-care-industry/franchising-in-the-pet-industry' => '/',
        '/giving-back' => '/',
        '/glendale' => '/phoenix',
        '/lake-county' => '/northeast-ohio',
        '/lowell-ma' => '/',
        '/mandeville' => '/new-orleans',
        '/minneapolis/training/rescue-dog-training' => '/minneapolis/training/obedience',
        '/new-braunfels' => '/san-antonio',
        '/new-orleans' => '/',
        '/new-orleans/contact' => '/',
        '/new-orleans/professional-dog-trainers/german-shepherd-training' => '/',
        '/oklahoma' => '/tulsa',
        '/orlando/training/puppy/how-to-housetrain-your-puppy' => '/orlando/behavior-solutions/potty-training',
        '/panama-city/training/puppy/how-to-stop-puppy-biting' => '/panama-city/behavior-solutions/biting',
        '/pensacola' => '/panama-city',
        '/pensacola/training/service-dog/autism-support' => '/panama-city/training/service-dog/autism-support',
        '/philadelphia/training/rescue-dog-training' => '/philadelphia/training/obedience',
        '/port-charlotte/cities-we-serve/dog-training-north-fort-myers' => '/sarasota',
        '/port-charlotte/facility-training' => '/sarasota/facility-training',
        '/port-st-lucie/training/facility-training' => '/port-st-lucie/facility-training',
        '/port-st-lucie/training/puppy/how-to-housetrain-your-puppy' => '/port-st-lucie/behavior-solutions/potty-training',
        '/san-antonio/training/facility-training' => '/san-antonio/facility-training',
        '/shreveport' => '/',
        '/shreveport/professional-dog-trainers' => '/',
        '/south-miami' => '/',
        '/spartanburg' => '/greenville',
        '/tooele-valley' => '/salt-lake-city',
        '/training/personal-protection/guard-dog-trainer-near-me' => '/training/personal-protection',
        '/west-la/pricing' => '/los-angeles/pricing',
        '/west-valley/pricing' => '/salt-lake-city/cities-we-serve/dog-training-west-valley?location=westsaltlake',
    );
}

/**
 * Query-string rows from the old redirect map that currently 404.
 *
 * @return array<string, string>
 */
function dte_old_query_redirects() {
    return array(
        '/franchise/blog?post=2022-dog-training-industry' => '/',
        '/franchise/blog?post=first-responders-in-the-dog-training-franchise' => '/',
        '/port-charlotte/blog?post=addressing-destructive-dog-behavior' => '/sarasota/blog',
        '/port-charlotte/blog?post=navigating-best-service-dog-breeds' => '/sarasota/blog',
        '/port-charlotte/blog?post=plants-toxic-to-dogs' => '/sarasota/blog',
    );
}

/**
 * 301 target for a 404 URL that includes ?post= from the old map.
 *
 * @param string $path Request path.
 * @return string
 */
function dte_old_query_redirect($path) {
    $path = $path === '/' ? '/' : rtrim((string) $path, '/');
    if ($path === '') {
        $path = '/';
    }
    if (!isset($_GET['post']) || !is_scalar($_GET['post'])) {
        return '';
    }
    $post = sanitize_title(wp_unslash((string) $_GET['post']));
    if ($post === '') {
        return '';
    }
    $key = $path . '?post=' . $post;
    $map = dte_old_query_redirects();
    return isset($map[$key]) ? $map[$key] : '';
}

/**
 * First-segment redirects that drop the rest of the path.
 *
 * Confirmed on https://dogtrainingelite.com:
 * /new-mexico and /new-mexico/* -> /albuquerque
 *
 * MA studios (Fitchburg, Lowell, North Shore, Worcester, North Boston)
 * are live. Do not collapse them to /. Lowercase and Title-Case URLs
 * must hit the same location page.
 *
 * @return array<string, string>
 */
function dte_collapsed_redirects() {
    return array(
        'new-mexico' => '/albuquerque',
        'arizona'    => '/phoenix',
        'texas'      => '/san-antonio',
        'utah'       => '/utah-county',
        'emerald-coast' => '/panama-city',
        'emeraldcoast' => '/panama-city',
        'miami' => '/locations',
    );
}

/**
 * Legacy ?location= values that belong to a different studio than the hub URL.
 *
 * @return array<string, string>
 */
function dte_off_hub_location_map() {
    return array(
        'north-boston'    => 'north-boston',
        'western-chicago' => 'naperville',
        'henderson'       => 'henderson',
        'suncoast'           => 'suncoast',
        'greater-cleveland'  => 'greater-cleveland',
    );
}

/**
 * Redirect /hub?location=other-studio onto that studio's own URL.
 *
 * @return string Path plus optional remaining query, or empty.
 */
function dte_off_hub_location_redirect() {
    $raw = '';
    if (isset($_GET['location']) && is_scalar($_GET['location'])) {
        $raw = sanitize_title(wp_unslash((string) $_GET['location']));
    } elseif (!empty($_SERVER['QUERY_STRING'])) {
        $qs = array();
        parse_str((string) $_SERVER['QUERY_STRING'], $qs);
        if (isset($qs['location']) && is_scalar($qs['location'])) {
            $raw = sanitize_title((string) $qs['location']);
        }
    }
    if ($raw === '') {
        return '';
    }

    $path = function_exists('dte_request_raw_path') ? dte_request_raw_path() : '/';
    $clean = rtrim(preg_replace('#/+#', '/', $path), '/');
    $segments = array_values(array_filter(explode('/', is_string($clean) ? $clean : '')));
    $hub = isset($segments[0]) ? $segments[0] : '';

    $map = dte_off_hub_location_map();
    $target_slug = isset($map[$raw]) ? $map[$raw] : '';
    if ($target_slug === '' && $raw === $hub) {
        $target_slug = $hub;
    }

    $qs_keep = array();
    if (!empty($_GET) && is_array($_GET)) {
        foreach ($_GET as $key => $value) {
            if ($key === 'location' || !is_scalar($value)) {
                continue;
            }
            $qs_keep[$key] = wp_unslash((string) $value);
        }
    }
    $with_qs = static function ($dest) use ($qs_keep) {
        if ($qs_keep !== array()) {
            $dest .= '?' . http_build_query($qs_keep);
        }
        return $dest;
    };

    if ($target_slug !== '' && $hub !== '' && ($target_slug === $hub || $raw === $hub)) {
        $dest = $clean === '' ? '/' : $clean;
        return $with_qs($dest);
    }

    if ($target_slug === '') {
        return '';
    }
    if ($segments === array()) {
        return '';
    }

    if (function_exists('dte_shared_hubs')) {
        $hubs = dte_shared_hubs();
        if (isset($hubs[$hub]) && in_array($raw, $hubs[$hub], true)) {
            return '';
        }
    }

    $segments[0] = $target_slug;
    $dest = '/' . implode('/', $segments);

    return $with_qs($dest);
}

/**
 * 301 off-hub ?location= before templates. Cached Nitro HTML never reaches
 * this; dte_purge_offhub_caches_once() drops that cache on the next PHP hit.
 */
function dte_off_hub_early() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (defined('WP_CLI') && WP_CLI) {
        return;
    }

    $dest = dte_off_hub_location_redirect();
    if ($dest === '') {
        $path = dte_request_path();
        $dest = dte_old_query_redirect($path);
        if ($dest === '') {
            $dest = dte_resolve_redirect($path);
        }
    }
    if ($dest === '') {
        return;
    }

    nocache_headers();
    $target = home_url($dest);
    if (!empty($_SERVER['QUERY_STRING']) && strpos($dest, '?') === false) {
        $qs = array();
        parse_str((string) $_SERVER['QUERY_STRING'], $qs);
        unset($qs['location']);
        if ($qs !== array()) {
            $target .= '?' . http_build_query($qs);
        }
    }
    wp_redirect($target, 301);
    exit;
}

/**
 * Drop the stale /cleveland Nitro + Varnish copies once per deploy.
 */
function dte_purge_offhub_caches_once() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    $stamp = 'blog-feat-img-supabase-1';
    if (get_option('dte_offhub_purge') === $stamp) {
        return;
    }

    // Save before any purge. A site-wide Varnish/Nitro wipe here dropped every
    // cached location page, and those pages then timed out before cache could rebuild.
    update_option('dte_offhub_purge', $stamp, false);

    $urls = array(
        home_url('/cleveland'),
        home_url('/cleveland/'),
        home_url('/cleveland?location=greater-cleveland'),
        home_url('/cleveland/pricing?location=greater-cleveland'),
        'https://www.dogtrainingelite.com/cleveland',
        'https://www.dogtrainingelite.com/cleveland?location=greater-cleveland',
        home_url('/sw-las-vegas'),
        home_url('/sw-las-vegas/'),
        'https://www.dogtrainingelite.com/sw-las-vegas',
        home_url('/training/anxiety-aggression/aggressive-dog-training'),
        home_url('/training/anxiety-aggression/aggressive-dog-training/'),
        'https://www.dogtrainingelite.com/training/anxiety-aggression/aggressive-dog-training',
        'https://www.dogtrainingelite.com/training/anxiety-aggression/aggressive-dog-training/',
        home_url('/blog'),
        home_url('/blog/'),
        'https://www.dogtrainingelite.com/blog',
        'https://www.dogtrainingelite.com/blog/',
    );

    foreach ($urls as $url) {
        if (function_exists('nitropack_sdk_purge_url')) {
            nitropack_sdk_purge_url($url);
        }
        if (function_exists('nitropack_sdk_invalidate_url')) {
            nitropack_sdk_invalidate_url($url);
        }
        do_action('nitropack_integration_purge_url', $url);
        do_action('nitropack_cache_invalidate_url', $url);
    }

}

/**
 * Strip Moz junk (template 404 text, placeholders, phone tails) so the
 * remaining path can 301 to a real studio page.
 *
 * @param string $path Request path.
 * @return string Cleaner path, or empty when unchanged.
 */
function dte_tidy_request_path($path) {
    $original = $path === '/' ? '/' : rtrim($path, '/');
    $work     = rawurldecode($original);
    $work     = str_replace(array("\n", "\r", "\t"), '', $work);
    $work     = preg_replace('#page\s*path\s*not\s*found.*$#i', '', $work);
    $work     = preg_replace('#\{[^}]+\}#', '', $work);
    $work     = preg_replace('#\}+#', '', $work);
    $work     = str_replace(array('"/franchise"', '"/franchise', '/franchise"'), '', $work);
    $work     = preg_replace('/[&?].*$/', '', $work);
    $work     = preg_replace('#^\+/+#', '/', $work);
    $work     = rtrim($work, '?&. ');
    $work     = preg_replace('#/+#', '/', $work);
    $work     = '/' . trim($work, '/');
    if ($work === '/' || $work === '') {
        return $original === '/' ? '' : '/';
    }

    $segments = array_values(array_filter(explode('/', $work)));
    $out      = array();
    foreach ($segments as $seg) {
        $seg = trim($seg);
        if ($seg === '' || $seg === 'ess' || preg_match('#^page\s*path#i', $seg)) {
            continue;
        }
        $seg = rtrim($seg, '.}?&');
        if (preg_match('#^[\d\-\.\(\)+]{7,}$#', $seg)) {
            continue;
        }
        if ($seg === 'news') {
            $seg = 'blog';
        }
        if ($seg === 'free-evaluation') {
            $seg = 'get-started';
        }
        $out[] = $seg;
    }
    $target = $out === array() ? '/' : '/' . implode('/', $out);
    return $target === $original ? '' : $target;
}

/**
 * Old Oak rest paths (after an optional studio slug) → current pages.
 *
 * @return array<string, string>
 */
function dte_legacy_rest_map() {
    static $sorted = null;
    if ($sorted !== null) {
        return $sorted;
    }

    $map = array(
        'training/in-home-training' => 'training',
        'training/facility-training' => 'training',
        'training/facility-lessons' => 'training',
        'training/elite-training-camp' => 'training',
        'training/elite-bootcamp' => 'training',
        'training/personal-dog-trainer' => 'training',
        'training/k9-training' => 'training',
        'training/positive-reinforcement-dog-training' => 'training/obedience/positive-reinforcement',
        'training/off-leash-dog-training' => 'training/obedience/off-leash',
        'training/therapy-animal' => 'training/therapy-dog-training-program',
        'training/puppy-webinar' => 'training/puppy',
        'training/puppy/how-to-train-a-puppy' => 'training/puppy',
        'training/puppy/puppy-webinar' => 'training/puppy',
        'training/puppy/puppy-evaluation' => 'training/puppy',
        'training/puppy/puppy-socialization-classes' => 'classes/puppy/socialization',
        'training/puppy/start-puppy-training' => 'training/puppy',
        'training/puppy/potty-training' => 'behavior-solutions/potty-training',
        'training/puppy/puppy-obedience-training' => 'training/puppy',
        'training/puppy/puppy-training-classes-prices' => 'training/puppy',
        'training/puppy/puppy-trainers-near-me' => 'training/puppy',
        'training/obedience/dog-obedience-basics' => 'training/obedience',
        'training/obedience/puppy-obedience-training' => 'training/obedience/puppy',
        'training/obedience/basic-commands' => 'training/obedience',
        'training/obedience/obedience-training-near-me' => 'training/obedience',
        'training/obedience/dog-obedience-training' => 'training/obedience',
        'training/obedience/classical-conditioning' => 'training/obedience',
        'training/retired-k9-training' => 'training',
        'retired-k9-training' => 'training',
        'training/service-dog/service-and-therapy-dog-training' => 'training/service-dog',
        'training/service-dog/emotional-support-animal' => 'training/therapy-dog-training-program',
        'training/service-dog/service-dogs-for-veterans' => 'training/service-dog',
        'training/service-dog/seizure-alert-dog-training' => 'training/service-dog/medical-response-dog-training',
        'training/service-dog/diabetic-alert-service-dog' => 'training/service-dog/medical-response-dog-training/diabetic-alert',
        'about/real-stories' => 'about/reviews',
        'about/reviews/reviews' => 'about/reviews',
        'about/blog' => 'blog',
        'about/in-the-community/contact' => 'contact',
        'about/training-method' => 'about',
        'reviews' => 'about/reviews',
        'search' => '',
        'events' => '',
        'events/promo' => '',
        'dog-trainer' => '',
        'dog-trainer-ecollar' => 'about/in-the-community/e-collar-dog-training',
        'professional-dog-trainers/hire-a-dog-trainer' => 'professional-dog-trainers',
        'learn-more/dog-training-programs/obedience' => 'training/obedience',
        'learn-more/dog-training-programs/therapy-animal' => 'training/therapy-dog-training-program',
        'learn-more/dog-training-programs/personal-dog-trainer' => 'training',
        'learn-more' => 'training',
        'franchise/research/blog' => 'blog',
        'franchise/why-dog-training-elite' => 'about',
        'franchise/research' => 'blog',
        'training/entrenadores-de-perros' => 'training',
        'hometown-hero' => 'about/in-the-community/military-retired-vet-programs',
    );

    uksort($map, static function ($a, $b) {
        return strlen($b) - strlen($a);
    });
    $sorted = $map;

    return $sorted;
}

/**
 * @param string $rest Path after the studio slug, no leading slash.
 * @return string|null Mapped rest (empty = studio home), or null when unchanged.
 */
function dte_map_legacy_rest($rest) {
    $rest = trim((string) $rest, '/');
    if ($rest === '') {
        return null;
    }

    foreach (dte_legacy_rest_map() as $from => $to) {
        if ($rest === $from || strpos($rest, $from . '/') === 0) {
            return $to;
        }
    }

    return null;
}

/**
 * Rewrite an old Oak page URL to a live theme path.
 *
 * @param string $path Request path.
 * @return string Target path, or empty when this is already a current URL.
 */
function dte_rewrite_legacy_page_path($path) {
    $incoming = $path === '/' ? '/' : rtrim($path, '/');
    $segments = array_values(array_filter(explode('/', strtolower($incoming))));
    if ($segments === array()) {
        return '';
    }

    $norm = array();
    foreach ($segments as $seg) {
        $seg = trim($seg);
        if ($seg === '' || $seg === 'ess') {
            continue;
        }
        if ($norm && $seg === 'training' && end($norm) === 'training') {
            continue;
        }
        $norm[] = $seg;
    }
    if ($norm === array()) {
        return '/';
    }

    $roots = array(
        'training', 'about', 'blog', 'classes', 'behavior-solutions', 'locations',
        'contact', 'pricing', 'get-started', 'privacy-policy', 'professional-dog-trainers',
        'cities-we-serve', 'franchise', 'learn-more', 'news', 'careers', 'oak', 'scripts',
        'facility-training', 'facilitytraining',
    );
    $first = $norm[0];
    $is_national = in_array($first, $roots, true);

    if (!$is_national) {
        $loc = $first;
        $rest_segs = array_slice($norm, 1);
        $rest = implode('/', $rest_segs);
        $mapped = dte_map_legacy_rest($rest);
        if ($mapped !== null) {
            $target = $mapped === '' ? '/' . $loc : '/' . $loc . '/' . $mapped;
            return $target === $incoming ? '' : $target;
        }
        if (function_exists('dte_location_page_rests') && in_array($rest, dte_location_page_rests(), true)) {
            return '';
        }
        if (preg_match('#(?:^|/)reviews$#', $rest) && strpos($rest, 'about/reviews') !== 0) {
            $target = '/' . $loc . '/about/reviews';
            return $target === $incoming ? '' : $target;
        }
        if (count($rest_segs) === 1 && preg_match('#dog-train#', $rest_segs[0]) && strpos($rest_segs[0], 'professional-dog-trainers') !== 0) {
            $target = '/' . $loc . '/cities-we-serve/' . $rest_segs[0];
            return $target === $incoming ? '' : $target;
        }
        if (count($rest_segs) === 1 && function_exists('dte_location_page_rests') && !in_array($rest, dte_location_page_rests(), true) && !in_array($rest_segs[0], $roots, true)) {
            $city_slug = $rest_segs[0];
            $target    = '/' . $loc . '/cities-we-serve/' . $city_slug;
            if (function_exists('dte_get_location_by_slug') && function_exists('dte_location_published_city_slugs')) {
                $loc_row = dte_get_location_by_slug($loc);
                if ($loc_row && !in_array($city_slug, dte_location_published_city_slugs($loc_row), true)) {
                    $target = '/' . $loc . '/cities-we-serve';
                }
            }
            return $target === $incoming ? '' : $target;
        }
        if (strpos($rest, 'cities-we-serve/') === 0 && function_exists('dte_get_location_by_slug') && function_exists('dte_location_published_city_slugs')) {
            $city_slug = substr($rest, strlen('cities-we-serve/'));
            $loc_row   = dte_get_location_by_slug($loc);
            if ($loc_row && $city_slug !== '' && strpos($city_slug, '/') === false) {
                $published = dte_location_published_city_slugs($loc_row);
                if (!in_array($city_slug, $published, true)) {
                    $target = '/' . $loc . '/cities-we-serve';
                    return $target === $incoming ? '' : $target;
                }
            }
        }
        $collapsed = '/' . implode('/', $norm);
        return $collapsed === $incoming ? '' : $collapsed;
    }

    if ($first === 'cities-we-serve') {
        return $incoming === '/' ? '' : '/';
    }

    $rest = implode('/', $norm);
    $mapped = dte_map_legacy_rest($rest);
    if ($mapped !== null) {
        $target = $mapped === '' ? '/' : '/' . $mapped;
        return $target === $incoming ? '' : $target;
    }

    $collapsed = '/' . implode('/', $norm);
    return $collapsed === $incoming ? '' : $collapsed;
}

function dte_resolve_redirect($path) {
    $incoming = $path === '/' ? '/' : rtrim($path, '/');
    if ($incoming === '') {
        $incoming = '/';
    }

    $tidied = dte_tidy_request_path($incoming);
    $clean  = $tidied !== '' ? $tidied : $incoming;

    $old_paths = dte_old_path_redirects();
    if (isset($old_paths[$incoming])) {
        return $old_paths[$incoming] === $incoming ? '' : $old_paths[$incoming];
    }
    if (isset($old_paths[$clean])) {
        return $old_paths[$clean] === $incoming ? '' : $old_paths[$clean];
    }

    $exact = dte_exact_redirects();
    if (isset($exact[$incoming])) {
        return $exact[$incoming] === $incoming ? '' : $exact[$incoming];
    }
    if (isset($exact[$clean])) {
        return $exact[$clean] === $incoming ? '' : $exact[$clean];
    }

    $segments = array_values(array_filter(explode('/', $clean)));
    if ($segments === array()) {
        return '';
    }

    // Management Draft: entire /{location}/* tree redirects (default /). Published rows are unchanged.
    if (function_exists('dte_get_location_by_exact_slug') && function_exists('dte_location_is_draft')) {
        $draft_slug = $segments[0];
        if (function_exists('dte_slug_aliases')) {
            $aliases = dte_slug_aliases();
            if (isset($aliases[$draft_slug]) && $aliases[$draft_slug] !== '') {
                $draft_slug = $aliases[$draft_slug];
            }
        }
        $draft_loc = dte_get_location_by_exact_slug($draft_slug);
        if (!$draft_loc) {
            $draft_loc = dte_get_location_by_exact_slug($segments[0]);
        }
        if ($draft_loc && dte_location_is_draft($draft_loc)) {
            $own = dte_location_slug(isset($draft_loc['path']) ? $draft_loc['path'] : '');
            $target = function_exists('dte_location_redirect_target') ? dte_location_redirect_target($draft_loc) : '/';
            $target_path = $target;
            $qpos = strpos($target_path, '?');
            if ($qpos !== false) {
                $target_path = substr($target_path, 0, $qpos);
            }
            $target_path = $target_path === '/' ? '/' : rtrim($target_path, '/');
            // Never redirect a draft back into its own URL tree.
            if ($own !== '' && ($target_path === '/' . $own || strpos($target_path . '/', '/' . $own . '/') === 0)) {
                $target = '/';
                $target_path = '/';
            }
            return $target_path === $clean ? '' : $target;
        }
    }

    $collapsed = dte_collapsed_redirects();
    if (isset($collapsed[$segments[0]])) {
        $target = $collapsed[$segments[0]];
        $target = $target === '/' ? '/' : rtrim($target, '/');
        return $target === $clean ? '' : $target;
    }

    // Old "Package Details" URLs → Pricing (location + corporate).
    if (end($segments) === 'package-details') {
        array_pop($segments);
        $target = $segments === array() ? '/pricing' : '/' . implode('/', $segments) . '/pricing';
        return $target === $clean ? '' : $target;
    }

    // Old blog permalinks (/blog/post-name and /city/blog/post-name) now live at ?post=.
    $legacy_blog = dte_legacy_blog_redirect($segments);
    if ($legacy_blog !== '') {
        return $legacy_blog;
    }

    $aliases = dte_slug_aliases();
    $from = $segments[0];
    if (isset($aliases[$from])) {
        $segments[0] = $aliases[$from];
    }
    $aliased = '/' . implode('/', $segments);

    // Locations without a training facility must not keep a live facility page.
    if (count($segments) >= 2 && in_array(end($segments), array('facility-training', 'facilitytraining'), true)) {
        $loc = function_exists('dte_get_location_by_slug') ? dte_get_location_by_slug($segments[0]) : null;
        if ($loc && function_exists('dte_location_offers_facility') && !dte_location_offers_facility($loc)) {
            array_pop($segments);
            $target = '/' . implode('/', $segments) . '/training';
            $target = preg_replace('#/+#', '/', $target);
            return $target === $clean ? '' : $target;
        }
    }

    $legacy = dte_rewrite_legacy_page_path($aliased);
    if ($legacy !== '') {
        $target = $legacy;
    } elseif ($aliased !== $incoming && isset($aliases[$from])) {
        $target = $aliased;
    } elseif ($tidied !== '' && $tidied !== $incoming) {
        $target = $tidied;
    } else {
        $target = '';
    }

    if ($target === '' || $target === $incoming) {
        return '';
    }

    if (isset($aliases[$from]) && function_exists('dte_is_shared_hub_member') && dte_is_shared_hub_member($from)) {
        $has_location = isset($_GET['location']) && sanitize_title(wp_unslash((string) $_GET['location'])) !== '';
        if (!$has_location && strpos($target, '?') === false) {
            $target .= '?location=' . rawurlencode($from);
        }
    }

    return $target;
}

/**
 * Old pretty blog URLs. The articles are served at /blog?post=slug.
 *
 * @param string[] $segments Path segments.
 * @return string
 */
function dte_legacy_blog_redirect($segments) {
    $count = count($segments);
    $slug  = '';
    $base  = '';

    if ($count === 2 && $segments[0] === 'blog') {
        $slug = $segments[1];
        $base = '/blog';
    } elseif ($count === 3 && $segments[1] === 'blog') {
        $slug = $segments[2];
        $base = '/' . $segments[0] . '/blog';
    }

    if ($slug === '' || !preg_match('/^[a-z0-9-]{1,200}$/', $slug)) {
        return '';
    }

    return $base . '?post=' . rawurlencode($slug);
}

function dte_trailing_slash_redirect_url() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_customize_preview()) {
        return '';
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return '';
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return '';
    }

    $raw = dte_request_raw_path();
    $normalized = preg_replace('#/+#', '/', $raw);
    if (!is_string($normalized) || $normalized === '' || $normalized === '/') {
        return '';
    }

    $clean = rtrim($normalized, '/');
    if ($clean === '' || $clean === '/') {
        return '';
    }
    if ($clean === $raw) {
        return '';
    }

    if (dte_is_wordpress_request($clean) || strpos($clean, '/scripts') === 0 || strpos($clean, '/oak') === 0) {
        return '';
    }
    if (preg_match('#\.[a-z0-9]{1,8}$#i', $clean)) {
        return '';
    }

    $alias = dte_resolve_redirect($clean);
    if ($alias !== '') {
        $clean = $alias;
    }

    $target = home_url($clean);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $target .= (strpos($target, '?') === false ? '?' : '&') . $_SERVER['QUERY_STRING'];
    }

    return $target;
}

function dte_canonical_case_redirect_url() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_customize_preview()) {
        return '';
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return '';
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return '';
    }

    $raw = dte_request_raw_path();
    $normalized = preg_replace('#/+#', '/', $raw);
    if (!is_string($normalized) || $normalized === '' || $normalized === '/') {
        return '';
    }
    if (!preg_match('#[A-Z]#', $normalized)) {
        return '';
    }
    if (dte_is_wordpress_request($normalized) || strpos($normalized, '/scripts') === 0 || strpos($normalized, '/oak') === 0) {
        return '';
    }

    $clean = rtrim($normalized, '/') === '' ? '/' : strtolower(rtrim($normalized, '/'));
    $alias = dte_resolve_redirect($clean);
    if ($alias !== '') {
        $clean = $alias;
    }

    $target = home_url($clean);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $target .= (strpos($target, '?') === false ? '?' : '&') . $_SERVER['QUERY_STRING'];
    }

    return $target;
}

function dte_page_object_key($path) {
    $clean = rtrim(preg_replace('#/+#', '/', $path), '/');
    if ($clean === '' || $clean === '/') {
        return 'index.html';
    }

    return ltrim($clean, '/') . '/index.html';
}

function dte_nitro_asset_url($rest) {
    $media = dte_media_base();
    if (strpos($rest, 'dogtrainingelite.com/') === 0) {
        return $media . '/' . substr($rest, strlen('dogtrainingelite.com/'));
    }

    $host = strtok($rest, '/');
    // Keep public CDNs on their own hosts. Nitro encodes "@" as %40 and prefixes
    // nitro-min-; stuffing those under /media/nitro/ 404s (breaks Fancybox).
    if (preg_match('/^(?:[a-z0-9-]+\.)*(?:tctm\.co|broadly\.com|brandcdn\.com|apigateway\.co|jsdelivr\.net|jquery\.com)$/i', $host)) {
        $path = preg_replace('#(^|/)nitro-min-#', '$1', $rest);
        $path = str_replace('%40', '@', $path);
        return 'https://' . $path;
    }

    return $media . '/nitro/' . $rest;
}

/**
 * Meet-the-trainers "Read Bio" uses Fancybox inline targets (.wi-team-cards-bio).
 * Nitro-stripped mirrors lose jQuery/Fancybox, so bios dump into the page flow.
 *
 * @param string $html Document HTML.
 * @return string
 */
/**
 * Nitro often leaves Bootstrap as a dead marker tag, so #popupContact never
 * opens (especially on mobile sticky teaser taps). Inject a clean Bootstrap
 * bundle + a click fallback for the assessment popup.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_ensure_assessment_popup($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }
    if (stripos($html, 'id="popupContact"') === false && stripos($html, "id='popupContact'") === false) {
        return $html;
    }

    $html = preg_replace('#<script id="dte-bootstrap-js"[^>]*>\s*</script>#i', '', $html);
    $html = preg_replace('#<script id="dte-assessment-popup-boot">[\s\S]*?</script>#i', '', $html);

    $boot = '<script id="dte-assessment-popup-boot">(function(){'
        . 'function showPopup(){'
        . 'var modal=document.getElementById("popupContact"); if(!modal)return;'
        . 'try{if(window.bootstrap&&bootstrap.Modal){bootstrap.Modal.getOrCreateInstance(modal).show();return;}}catch(e){}'
        . 'modal.classList.add("show"); modal.style.display="block"; modal.removeAttribute("aria-hidden");'
        . 'document.body.classList.add("modal-open");'
        . 'if(!document.getElementById("dte-popup-backdrop")){'
        . 'var b=document.createElement("div"); b.id="dte-popup-backdrop"; b.className="modal-backdrop fade show"; document.body.appendChild(b);'
        . '}'
        . '}'
        . 'function hidePopup(){'
        . 'var modal=document.getElementById("popupContact"); if(!modal)return;'
        . 'try{if(window.bootstrap&&bootstrap.Modal){var i=bootstrap.Modal.getInstance(modal); if(i){i.hide();return;}}}catch(e){}'
        . 'modal.classList.remove("show"); modal.style.display="none"; modal.setAttribute("aria-hidden","true");'
        . 'document.body.classList.remove("modal-open");'
        . 'var b=document.getElementById("dte-popup-backdrop"); if(b)b.remove();'
        . '}'
        . 'function openWhenReady(){'
        . 'if(window.bootstrap&&bootstrap.Modal){showPopup();return;}'
        . 'var n=0,t=setInterval(function(){n++; if((window.bootstrap&&bootstrap.Modal)||n>30){clearInterval(t);showPopup();}},100);'
        . '}'
        . 'document.addEventListener("click",function(e){'
        . 'var close=e.target.closest(\'#popupContact [data-bs-dismiss="modal"], #popupContact .btn-close, #dte-popup-backdrop\');'
        . 'if(close){e.preventDefault(); hidePopup(); return;}'
        . 'var el=e.target.closest(\'[data-bs-target="#popupContact"], [href="#popupContact"]\');'
        . 'if(!el)return;'
        . 'e.preventDefault(); e.stopPropagation(); openWhenReady();'
        . '},true);'
        . '})();</script>';

    $script = '<script id="dte-bootstrap-js" src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" defer></script>';

    $tail = $script . "\n" . $boot;
    if (preg_match('#</body\s*>#i', $html)) {
        $html = preg_replace('#</body\s*>#i', $tail . "\n</body>", $html, 1);
    } else {
        $html .= "\n" . $tail;
    }

    return $html;
}

function dte_ensure_fancybox($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }
    if (stripos($html, 'data-fancybox') === false && stripos($html, 'wi-team-cards-bio') === false) {
        return $html;
    }

    // Only treat real <link>/<script> tags as present — Nitro registry strings
    // still mention fancybox/jquery even when those assets never load.
    $needs_css = !preg_match('#<link\b[^>]+(?:jquery\.fancybox\.min\.css|id=["\']dte-fancybox-css)#i', $html);
    $needs_js = !preg_match('#<script\b[^>]+(?:jquery\.fancybox\.min\.js|id=["\']dte-fancybox-js)#i', $html);
    $needs_jquery = !preg_match('#<script\b[^>]+src=["\'][^"\']*(?:code\.jquery\.com/jquery-|jquery(?:-\d|\.min\.js))#i', $html);

    $head = '';
    if ($needs_css) {
        $head .= '<link id="dte-fancybox-css" rel="stylesheet" href="https://cdn.jsdelivr.net/gh/fancyapps/fancybox@3.5.2/dist/jquery.fancybox.min.css" />';
    }
    // Hide bio panels in-page. Opaque white modal; restore bios before tearing down Fancybox.
    $html = preg_replace('#<style id="dte-fancybox-hide">[\s\S]*?</style>#i', '', $html);
    $head .= '<style id="dte-fancybox-hide">'
        . '.wi-team-cards-bio{display:none!important;visibility:hidden!important}'
        . '.fancybox-container{z-index:100000!important}'
        . '.fancybox-bg{opacity:.9!important;background:#1e1e1e!important}'
        . '.fancybox-slide--html{display:flex!important;align-items:flex-start!important;justify-content:center!important;overflow:auto!important}'
        . '.fancybox-slide--html:before{display:none!important;content:none!important;height:0!important}'
        . '.fancybox-slide--html .fancybox-content,'
        . '.fancybox-container .wi-team-cards-bio,'
        . '.fancybox-content.wi-team-cards-bio{'
        . 'display:block!important;visibility:visible!important;opacity:1!important;'
        . 'background:#fff!important;background-color:#fff!important;'
        . 'position:relative!important;top:auto!important;left:auto!important;transform:none!important;'
        . 'margin:24px auto!important;max-width:min(960px,96vw)!important;width:auto!important;'
        . 'max-height:none!important;height:auto!important;overflow:visible!important;'
        . 'padding:1.25rem!important;border-radius:4px;box-shadow:0 12px 40px rgba(0,0,0,.35)'
        . '}'
        . 'body.fancybox-active{overflow:hidden!important}'
        . '</style>';
    if ($head !== '' && preg_match('#</head>#i', $html)) {
        $html = preg_replace('#</head>#i', $head . "\n</head>", $html, 1);
    }

    $html = preg_replace('#<script id="dte-fancybox-boot">[\s\S]*?</script>#i', '', $html);
    $boot = '<script id="dte-fancybox-boot">(function(){'
        . 'function moveBios(){try{document.querySelectorAll(".wi-team-cards-bio,[data-move-to-body]").forEach(function(el){if(el.parentElement!==document.body){document.body.appendChild(el);}});}catch(e){}}'
        . 'function hideBios(){try{document.querySelectorAll(".wi-team-cards-bio").forEach(function(el){el.style.setProperty("display","none","important");el.style.setProperty("visibility","hidden","important");});}catch(e){}}'
        . 'function stripOverlay(){try{'
        . 'jQuery(".fancybox-container,.fancybox-bg").remove();'
        . 'jQuery("body").removeClass("fancybox-active compensate-for-scrollbar");'
        . 'jQuery("html").removeClass("fancybox-enabled");'
        . 'jQuery("body,html").css({overflow:"",marginRight:"",paddingRight:""});'
        . '}catch(e){}}'
        . 'function cleanup(){if(window.__dteBioCleaning)return; window.__dteBioCleaning=1; try{'
        . 'moveBios(); hideBios();'
        . 'var inst=jQuery.fancybox.getInstance&&jQuery.fancybox.getInstance();'
        . 'if(inst){try{inst.close(true);}catch(e){}}'
        . 'moveBios(); hideBios(); stripOverlay();'
        . '}catch(e){} window.__dteBioCleaning=0;}'
        . 'function pin(cur){try{'
        . 'if(cur&&cur.$content){cur.$content.css({display:"block",visibility:"visible",opacity:1,background:"#fff",backgroundColor:"#fff",marginTop:"24px",transform:"none",top:"auto"});} '
        . 'if(cur&&cur.$slide){cur.$slide.scrollTop(0);} '
        . '}catch(e){}}'
        . 'function openBio(src){'
        . 'if(!src)return; moveBios();'
        . 'var $t=jQuery(src); if(!$t.length){return;}'
        . 'var inst=jQuery.fancybox.getInstance&&jQuery.fancybox.getInstance();'
        . 'if(inst){try{window.__dteBioCleaning=1; inst.close(true); moveBios(); hideBios(); stripOverlay(); window.__dteBioCleaning=0;}catch(e){window.__dteBioCleaning=0;}}'
        . 'else{stripOverlay();}'
        . '$t=jQuery(src); if(!$t.length){return;}'
        . '$t[0].style.setProperty("display","block","important");'
        . '$t[0].style.setProperty("visibility","visible","important");'
        . '$t.css({opacity:1,background:"#fff",backgroundColor:"#fff"});'
        . 'jQuery.fancybox.open([{src:src,type:"inline"}],{'
        . 'closeExisting:true,touch:false,hash:false,loop:false,arrows:false,infobar:false,'
        . 'buttons:["close"],hideScrollbar:true,clickSlide:"close",clickOutside:"close",'
        . 'baseClass:"dte-bio-fancybox",'
        . 'afterShow:function(i,c){pin(c);},'
        . 'afterClose:function(){moveBios(); hideBios(); stripOverlay();'
        . 'try{if(/^#dte-bio-/.test(location.hash)){history.replaceState(null,"",location.pathname+location.search);}}catch(e){}'
        . '}'
        . '});'
        . '}'
        . 'function bind(){if(!window.jQuery||!jQuery.fancybox)return false;'
        . 'try{if(jQuery.fancybox.defaults){jQuery.fancybox.defaults.hash=false;}}catch(e){}'
        . 'moveBios();hideBios();'
        . 'jQuery(document).off("click.dteBio click.dteBioClose");'
        . 'jQuery("a[data-fancybox][data-src^=\'#\'],button[data-fancybox][data-src^=\'#\'],[data-fancybox][data-src^=\'#\']").each(function(i,el){'
        . 'var $el=jQuery(el), src=$el.attr("data-src");'
        . '$el.removeData("fancybox");'
        . '$el.removeAttr("data-fancybox");'
        . '$el.attr("data-dte-bio",src);'
        . '$el.off("click.fb click.fb-start");'
        . '});'
        . 'jQuery(document).on("click.dteBio","[data-dte-bio]",function(e){'
        . 'e.preventDefault(); e.stopImmediatePropagation();'
        . 'openBio(jQuery(this).attr("data-dte-bio"));'
        . 'return false;});'
        . 'jQuery(document).on("click.dteBioClose","[data-fancybox-close],.fancybox-close",function(e){'
        . 'e.preventDefault(); e.stopImmediatePropagation(); cleanup(); return false;});'
        . 'try{var h=location.hash; if(h&&/^#dte-bio-/.test(h)&&jQuery(h).length){history.replaceState(null,"",location.pathname+location.search); setTimeout(function(){openBio(h);},0);}}catch(e){}'
        . 'return true;}'
        . 'function ready(fn){if(document.readyState!=="loading")fn();else document.addEventListener("DOMContentLoaded",fn);}'
        . 'ready(function(){moveBios(); if(bind())return; var n=0,t=setInterval(function(){n++; if(bind()||n>40)clearInterval(t);},100);});'
        . '})();</script>';


    $tail = '';
    if ($needs_jquery) {
        $tail .= '<script id="dte-jquery" src="https://code.jquery.com/jquery-3.3.1.min.js"></script>';
    }
    if ($needs_js) {
        $tail .= '<script id="dte-fancybox-js" src="https://cdn.jsdelivr.net/gh/fancyapps/fancybox@3.5.2/dist/jquery.fancybox.min.js"></script>';
    }
    $tail .= $boot;
    if ($tail !== '') {
        if (preg_match('#</body\s*>#i', $html)) {
            $html = preg_replace('#</body\s*>#i', $tail . "\n</body>", $html, 1);
        } else {
            $html .= "\n" . $tail;
        }
    }

    return $html;
}

/**
 * The mirrored payment card lost its picture sources. Live pages use
 * owner-dog-training-18. Prefer local media when present; otherwise Supabase
 * (clean_theme / WP Engine packages omit oak/files).
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_repair_empty_payment_picture($html) {
    if (!is_string($html) || strpos($html, 'srcset=""') === false) {
        return $html;
    }

    $jpg_path = '/oak/files/images/dogs-owners/owner-dog-training-18.jpg';
    $webp_path = '/oak/files/images/dogs-owners/webp/owner-dog-training-18.webp';
    $media = rtrim((string) dte_media_base(), '/');
    $local_jpg = dte_media_local_dir() . $jpg_path;
    $local_webp = dte_media_local_dir() . $webp_path;

    // Local oak/files when available; otherwise absolute media base (Supabase).
    if (is_file($local_jpg) && filesize($local_jpg) > 0) {
        $jpg = $jpg_path;
        $webp = (is_file($local_webp) && filesize($local_webp) > 0) ? $webp_path : '';
    } elseif ($media !== '') {
        $jpg = $media . $jpg_path;
        $webp = $media . $webp_path;
    } else {
        return $html;
    }

    return preg_replace_callback(
        '#<picture>\s*<source\s+srcset=""\s+type="image/webp"\s*/?>\s*<source\s+srcset=""\s+type="[^"]*"\s*/?>\s*<img\s+src=""\s+alt="([^"]*)"\s*/?>\s*</picture>(\s*</div>\s*<div class="details">\s*<h3\b[^>]*>\s*Payment Options\b)#i',
        static function ($matches) use ($jpg, $webp) {
            $alt = $matches[1];
            $sources = '';
            if ($webp !== '') {
                $sources .= '<source srcset="' . esc_url($webp) . '" type="image/webp" /> ';
            }
            $sources .= '<source srcset="' . esc_url($jpg) . '" type="image/jpeg" /> ';
            $image = '<img src="' . esc_url($jpg) . '" alt="' . $alt . '" />';
            return '<picture> ' . $sources . $image . ' </picture>' . $matches[2];
        },
        $html
    );
}

/**
 * Nitro's combined stylesheet is a cache-busted CDN file. When that exact
 * file is not in local media, and the page already links the Oak stylesheets,
 * drop the dead combined link instead of requesting a missing object.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_drop_missing_combined_stylesheets($html) {
    if (!is_string($html) || strpos($html, 'combinedCss/nitro-min-noimport-') === false) {
        return $html;
    }
    if (stripos($html, 'bootstrap.v3.') === false && stripos($html, 'styles.v3.') === false) {
        return $html;
    }

    return preg_replace_callback(
        '#<link\b[^>]*href=["\']([^"\']*combinedCss/nitro-min-noimport-[a-f0-9]+-stylesheet\.css[^"\']*)["\'][^>]*>#i',
        static function ($matches) {
            if (!preg_match('#combinedCss/(nitro-min-noimport-[a-f0-9]+-stylesheet\.css)#', $matches[1], $file)) {
                return $matches[0];
            }
            $local = dte_media_local_dir() . '/combinedCss/' . $file[1];
            if (is_file($local) && filesize($local) > 0) {
                return $matches[0];
            }
            return '';
        },
        $html
    );
}

/**
 * Newest Oak theme asset build that exists locally (CSS trio + nine.min).
 * Falls back to 268, which is the only build still on Supabase.
 *
 * @return string
 */
function dte_oak_theme_asset_build() {
    static $build = null;
    if ($build !== null) {
        return $build;
    }

    $base = dte_media_local_dir() . '/oak/themes/dog_training_elite_24';
    $css_dir = $base . '/css';
    $js_dir = $base . '/js';
    $builds = array();

    if (is_dir($css_dir)) {
        foreach (glob($css_dir . '/styles.v3.*.css') ?: array() as $file) {
            if (!preg_match('/styles\.v3\.(\d+)\.css$/', basename($file), $m)) {
                continue;
            }
            $n = $m[1];
            if (!is_file($css_dir . '/bootstrap.v3.' . $n . '.css') || filesize($css_dir . '/bootstrap.v3.' . $n . '.css') < 1) {
                continue;
            }
            if (!is_file($css_dir . '/items.' . $n . '.css') || filesize($css_dir . '/items.' . $n . '.css') < 1) {
                continue;
            }
            $js = $js_dir . '/nine.min' . $n . '.js';
            $js_nitro = $js_dir . '/nitro-min-nine.min' . $n . '.js';
            if ((is_file($js) && filesize($js) > 0) || (is_file($js_nitro) && filesize($js_nitro) > 0)) {
                $builds[] = (int) $n;
            }
        }
    }

    if ($builds) {
        rsort($builds, SORT_NUMERIC);
        $build = (string) $builds[0];
        return $build;
    }

    $build = '268';
    return $build;
}

/**
 * Live Oak pages bump stylesheet/js build numbers (e.g. 303) that are not on
 * Supabase or in theme media. Pin every document to a build we can actually serve.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_pin_oak_theme_assets($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }

    $build = dte_oak_theme_asset_build();
    $html = preg_replace('#bootstrap\.v3\.\d+\.css#', 'bootstrap.v3.' . $build . '.css', $html);
    $html = preg_replace('#styles\.v3\.\d+\.css#', 'styles.v3.' . $build . '.css', $html);
    $html = preg_replace('#(?<=/css/)items\.\d+\.css#', 'items.' . $build . '.css', $html);
    $html = preg_replace('#(?:nitro-min-)?nine\.min\d+\.js#', 'nine.min' . $build . '.js', $html);

    $js = dte_media_local_dir() . '/oak/themes/dog_training_elite_24/js/nine.min' . $build . '.js';
    $js_nitro = dte_media_local_dir() . '/oak/themes/dog_training_elite_24/js/nitro-min-nine.min' . $build . '.js';
    if ((!is_file($js) || filesize($js) < 1) && is_file($js_nitro) && filesize($js_nitro) > 0) {
        $html = preg_replace('#nine\.min' . preg_quote($build, '#') . '\.js#', 'nitro-min-nine.min' . $build . '.js', $html);
    }

    return $html;
}

/**
 * Remove former vendor credit from mirrored footers.
 *
 * @param string $html Page HTML.
 * @return string
 */
function dte_strip_ninthroot_footer_credit($html) {
    if (!is_string($html) || $html === '' || stripos($html, 'ninthroot') === false) {
        return $html;
    }

    // Optional pipe separator + "Digital Marketing By Ninthroot" span.
    $updated = preg_replace(
        '#(?:\s*<span class="me-1 vert-bar">\|</span>\s*)?<span>\s*Digital Marketing By\s*<a\b[^>]*ninthroot\.com[^>]*>\s*Ninthroot\s*</a>\s*</span>#i',
        '',
        $html
    );

    return is_string($updated) ? $updated : $html;
}

/**
 * Sitewide copy fixes that must not change URLs or legal clauses.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_apply_copy_standards($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }

    $html = dte_strip_ninthroot_footer_credit($html);

    $html = str_replace(
        array(
            'Schedule Your Free Consultation',
            'Request a Free Consultation',
            'Get Your Free Consultation',
            'Free Consultations',
            'free consultations',
            'Free Consultation',
            'free consultation',
        ),
        array(
            'Schedule Your Free Assessment',
            'Request a Free Assessment',
            'Get Your Free Assessment',
            'Free Assessments',
            'free assessments',
            'Free Assessment',
            'free assessment',
        ),
        $html
    );

    $old_balanced = 'our trainers understand dogs respond best to positive reinforcement, where good behavior is rewarded and trust is built. By focusing on rewards, praise, and encouragement, we help dogs learn desired behaviors in an effective and humane way.';
    $new_balanced = 'our trainers use a balanced approach: positive reinforcement is the foundation, and we pair it with additional tools such as gentle e-collar communication when needed. Rewards, praise, and clear structure help dogs learn desired behaviors in an effective and humane way.';
    $html = str_ireplace($old_balanced, $new_balanced, $html);

    $path = function_exists('dte_request_path') ? rtrim(dte_request_path(), '/') : '';
    if ($path === '/training' || substr($path, -9) === '/training') {
        $html = str_replace(
            '> Positive Reinforcement Training <',
            '> Balanced Training, Built on Positive Reinforcement <',
            $html
        );
    }

    if (function_exists('dte_location_remove_marked_divs') && stripos($html, 'Retired K9 Training') !== false) {
        $html = preg_replace(
            '#<section\b[^>]*>.*?Retired K9 Training.*?</section>#is',
            '',
            $html,
            1
        );
        if (!is_string($html)) {
            $html = '';
        }
    }

    return $html;
}

function dte_enhance_html($html) {
    // Keep campaign attribution on same-location inquiry links.
    if (strpos($html, 'id="dte-campaign-links"') === false) {
        $campaign_script = <<<'DTE_CAMPAIGN_LINKS'
<script id="dte-campaign-links" nitro-exclude>
(function () {
    const site = 'https://www.dogtrainingelite.com';
    if (window.location.origin !== site) return;

    const fields = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
    const explicit = /^(utm_(source|medium|campaign|term|content|id|source_platform)|gclid|gbraid|wbraid|msclkid|fbclid|ttclid|dclid|gad_source|gad_campaignid)$/i;
    const searchHosts = new Set(['google.com', 'google.ca', 'google.co.uk', 'bing.com', 'duckduckgo.com',
        'ecosia.org', 'search.yahoo.com', 'search.brave.com']);
    const hasExplicit = (url) => [...url.searchParams.keys()].some((key) => explicit.test(key));
    const current = new URL(window.location.href);
    const existing = current.searchParams.getAll('referrer_host');
    let host;
    if (URL.canParse(document.referrer) && !hasExplicit(current)) {
        const referrer = new URL(document.referrer);
        if (/^https?:$/.test(referrer.protocol) && !referrer.username && !referrer.password && !referrer.port) {
            const candidate = referrer.origin === site
                ? (existing.length === 1 ? existing[0] : '')
                : referrer.hostname.replace(/^www\./, '');
            if (searchHosts.has(candidate)) host = candidate;
        }
    }
    if (host) current.searchParams.set('referrer_host', host);
    else current.searchParams.delete('referrer_host');
    if (current.href !== window.location.href) {
        try { window.history.replaceState(window.history.state, '', current.href); }
        catch { host = undefined; }
    }

    const inquiry = /^\/(?:(?<location>[a-z0-9][a-z0-9-]*)\/)?(?:contact|get-started)\/?$/;
    function keepAttribution(event) {
        const link = event.target?.closest?.('a[href]');
        if (!(link instanceof HTMLAnchorElement) || link.hasAttribute('download') ||
            !URL.canParse(link.href, window.location.href)) return;
        const page = new URL(window.location.href);
        const target = new URL(link.href, page);
        const destination = inquiry.exec(target.pathname);
        const source = inquiry.exec(page.pathname);
        const location = source ? source.groups.location : page.pathname.split('/')[1];
        if (target.origin !== site || !destination ||
            (destination.groups.location || '') !== (location || '') ||
            fields.some((field) => target.searchParams.has(field))) return;

        let changed = false;
        for (const field of fields) {
            const values = page.searchParams.getAll(field);
            if (values.length !== 1 || !/^[\p{L}\p{N} .,+_~()-]{1,120}$/u.test(values[0])) continue;
            target.searchParams.set(field, values[0]);
            changed = true;
        }
        const referrers = page.searchParams.getAll('referrer_host');
        if (referrers.length === 1 && referrers[0] === host && !hasExplicit(page) && !hasExplicit(target) &&
            !target.searchParams.has('referrer_host')) {
            target.searchParams.set('referrer_host', host);
            changed = true;
        }
        if (changed) link.href = target.href;
    }
    for (const event of ['pointerdown', 'click', 'auxclick', 'contextmenu']) {
        document.addEventListener(event, keepAttribution, true);
    }
})();
</script>
DTE_CAMPAIGN_LINKS;
        $html = preg_replace_callback('#<head\b[^>]*>#i', static function ($match) use ($campaign_script) {
            return $match[0] . "\n" . $campaign_script;
        }, $html, 1);
    }

    $media = dte_media_base();
    $html = dte_repair_empty_payment_picture($html);
    $html = preg_replace('#/oak//+#', '/oak/', $html);
    $html = dte_pin_oak_theme_assets($html);
    $html = dte_rewrite_supabase_media_urls($html);

    $html = preg_replace_callback(
        '#https://cdn-[a-z0-9]+\.nitrocdn\.com/[A-Za-z0-9]+/assets/(?:static|images)/(?:optimized|source)/rev-[a-z0-9]+/([^"\'\s>)]+)#',
        static function ($matches) {
            return dte_nitro_asset_url($matches[1]);
        },
        $html
    );

    $html = preg_replace(
        '#<link[^>]+rel="(?:preconnect|dns-prefetch)"[^>]+nitrocdn\.com[^>]*>#i',
        '',
        $html
    );

    $html = preg_replace('#<link[^>]+fonts\.googleapis\.com/css2\?family=Montserrat[^>]*>#i', '', $html);
    $html = preg_replace('#<link[^>]+assets/fonts/(?:site-fonts|fonts)\.css[^>]*>#i', '', $html);
    $html = preg_replace('#<link[^>]+rel="preconnect"[^>]+fonts\.(?:googleapis|gstatic)\.com[^>]*>#i', '', $html);
    $html = preg_replace('#<style id="dte-site-fonts">.*?</style>#s', '', $html);

    $theme_path = untrailingslashit((string) wp_parse_url(get_template_directory_uri(), PHP_URL_PATH));
    if ($theme_path === '') {
        $theme_path = '/wp-content/themes/dogtrainingelite';
    }
    $font_uri = get_template_directory_uri() . '/assets/fonts';
    $font_ver = '20261014fonts3';
    $woff     = $font_uri . '/font-5.woff2';
    $font_face = '@font-face{font-family:"Montserrat";font-style:normal;font-weight:100 900;font-display:optional;src:url("' . esc_url($woff) . '") format("woff2")}'
        . '@font-face{font-family:"Montserrat";font-style:italic;font-weight:100 900;font-display:optional;src:url("' . esc_url($woff) . '") format("woff2")}'
        . 'html,body{--font-primary:Montserrat,Arial,sans-serif}';
    $font_start = '<script>window.DTE_THEME_URI=' . wp_json_encode($theme_path) . ';</script>'
        . '<link rel="preload" href="' . esc_url($woff) . '" as="font" type="font/woff2" crossorigin />';
    $font_end   = '<link rel="stylesheet" href="' . esc_url($font_uri . '/fonts.css?v=' . $font_ver) . '" />'
        . '<link rel="stylesheet" href="' . esc_url($font_uri . '/site-fonts.css?v=' . $font_ver) . '" />'
        . '<style id="dte-site-fonts">' . $font_face . '</style>';
    $html = preg_replace('/<head(\s[^>]*)?>/i', '<head$1>' . $font_start, $html, 1);
    $html = preg_replace('#</head>#i', $font_end . "\n</head>", $html, 1);

    if (preg_match('/map_full_|leaflet/i', $html) && strpos($html, 'leaflet.min.css') === false) {
        $html = preg_replace(
            '#</head>#i',
            '<link rel="stylesheet" href="' . $media . '/oak/themes/dog_training_elite_24/vendors/leaflet/leaflet.min.css" />' . "\n</head>",
            $html,
            1
        );
    }

    // Location hubs and any page with Slick markup ship JS without vendor CSS
    // after Nitro stripping. Without slick.css Prev/Next controls float broken.
    $needs_slick = (
        preg_match('/slick-item|wi-slicktrack-slider|slick-prev|slick-next|slick\.min\.js|nitro-min-slick|section-hide-empty-slick/i', $html)
        || (function_exists('dte_match_location_prefix') && dte_match_location_prefix(dte_request_path()))
    );
    if (
        $needs_slick
        && stripos($html, 'vendors/slick/slick.css') === false
        && stripos($html, 'id="dte-slick-fix"') === false
    ) {
        $slick_base = is_dir(dte_media_local_dir() . '/oak/themes/dog_training_elite_24/vendors/slick')
            ? rtrim(get_template_directory_uri(), '/') . '/site/media/oak/themes/dog_training_elite_24/vendors/slick'
            : rtrim(dte_supabase_media_base(), '/') . '/oak/themes/dog_training_elite_24/vendors/slick';
        $slick_css = '<link rel="stylesheet" href="' . $slick_base . '/slick.css" />'
            . '<link rel="stylesheet" href="' . $slick_base . '/slick-theme.css" />'
            . '<style id="dte-slick-fix">'
            . '.slick-prev,.slick-next{font-size:0!important;line-height:0!important;color:transparent!important;width:40px;height:40px;z-index:2}'
            . '.slick-prev:before,.slick-next:before{font-family:slick;font-size:28px;line-height:1;opacity:.85;color:#0762ab}'
            . '.wi-slicktrack-slider .slick-prev,.wi-promotions-events-slider .slick-prev{left:-15px}'
            . '.wi-slicktrack-slider .slick-next,.wi-promotions-events-slider .slick-next{right:-15px}'
            . '@media (max-width:767.98px){.wi-slicktrack-slider .slick-prev,.wi-promotions-events-slider .slick-prev{left:5px}.wi-slicktrack-slider .slick-next,.wi-promotions-events-slider .slick-next{right:5px}}'
            . '</style>';
        $html = preg_replace('#</head>#i', $slick_css . "\n</head>", $html, 1);
    }

    if (
        strpos($html, 'wi-content-cards') !== false
        && strpos($html, 'id="dte-program-card-snap"') === false
    ) {
        $snap = '<style id="dte-program-card-snap">'
            . '.wi-content-cards .wi-subnav-card .page .content{justify-content:flex-start}'
            . '.wi-content-cards .wi-subnav-card .page .content p{margin-bottom:.75rem}'
            . '.wi-content-cards .wi-subnav-card .page .content .button{flex-grow:0;align-items:flex-start;margin-top:.75rem}'
            . '</style>';
        $html = preg_replace('#</head>#i', $snap . "\n</head>", $html, 1);
    }

    if (strpos($html, 'id="dte-off-hub-jump"') === false) {
        $jump = '<script id="dte-off-hub-jump" nitro-exclude>(function(){var p=location.pathname.replace(/\\/+$/,\'\');var parts=p.split(\'/\').filter(Boolean);var hub=parts[0]||\'\';var paths={\'sw-las-vegas\':\'las-vegas\',\'southwest-las-vegas\':\'las-vegas\',\'emerald-coast\':\'panama-city\',\'emeraldcoast\':\'panama-city\'};if(paths[hub]){location.replace(\'/\'+paths[hub]+p.slice(hub.length+1)+location.hash);return;}var m=location.search.match(/[?&]location=([a-z0-9-]+)/i);if(!m)return;var map={suncoast:\'suncoast\',\'greater-cleveland\':\'greater-cleveland\',henderson:\'henderson\',\'north-boston\':\'north-boston\',\'western-chicago\':\'naperville\'};var t=map[m[1].toLowerCase()];if(!t)return;if(!hub||hub===t)return;location.replace(\'/\'+t+p.slice(hub.length+1)+location.hash);})();</script>';
        if (preg_match('/<head[^>]*>/i', $html)) {
            $html = preg_replace('/<head[^>]*>/i', '$0' . $jump, $html, 1);
        } else {
            $html = preg_replace('#</head>#i', $jump . "\n</head>", $html, 1);
        }
    }

    $html = dte_ensure_assessment_popup($html);
    $html = dte_ensure_fancybox($html);

    // Do not append ?v= to these URLs. Nitro encodes the registry src with
    // encodeURIComponent, so a query string becomes part of the file path and
    // the map script 403s.
    $html = str_replace(
        array(
            'map-full-2.min268.js?v=osm2',
            'map-full-3.min268.js?v=osm2',
            'map-well-1.min268.js?v=osm2',
            'map-full-2.min268.js%3Fv%3Dosm2',
            'map-full-3.min268.js%3Fv%3Dosm2',
            'map-well-1.min268.js%3Fv%3Dosm2',
        ),
        array(
            'map-full-2.min268.js',
            'map-full-3.min268.js',
            'map-well-1.min268.js',
            'map-full-2.min268.js',
            'map-full-3.min268.js',
            'map-well-1.min268.js',
        ),
        $html
    );

    $html = preg_replace(
        '#((?:' . preg_quote(dte_supabase_media_base(), '#') . '|/wp-content/themes/[^"\'\s>]+/site/media)/[^"\'>\s]+)\s+#',
        '$1',
        $html
    );
    $html = dte_rewrite_supabase_media_urls($html);

    $assessment_boot = '<script>window.DTE_ASSESSMENT_API="/wp-json/dte/v1/form-submissions";window.DTE_REST_NONCE='
        . wp_json_encode(wp_create_nonce('wp_rest'))
        . ';</script>';
    $html = preg_replace('#<script[^>]*src=["\'][^"\']*dte-leads\.js[^"\']*["\'][^>]*>\s*</script>#i', '', $html);
    $inject = $assessment_boot . "\n"
        . '<script src="/scripts/dte-hydrate.js?v=blogimg1" defer></script>' . "\n"
        . '<script src="/scripts/dte-leads.js?v=assessment8" defer></script>';

    if (strpos($html, 'dte-map.js') === false) {
        if (preg_match('/<head[\s>]/i', $html)) {
            $html = preg_replace('/<head[\s>]/i', "$0\n<script src=\"/scripts/dte-map.js\"></script>", $html, 1);
        } elseif (preg_match('#</body\s*>#i', $html)) {
            $html = preg_replace('#</body\s*>#i', "<script src=\"/scripts/dte-map.js\"></script>\n</body>", $html, 1);
        } else {
            $html = '<script src="/scripts/dte-map.js"></script>' . "\n" . $html;
        }
    }

    if (strpos($html, 'dte-hydrate.js') === false) {
        if (preg_match('#</body\s*>#i', $html)) {
            $html = preg_replace('#</body\s*>#i', $inject . "\n</body>", $html, 1);
        } else {
            $html .= "\n" . $inject;
        }
    } elseif (strpos($html, 'dte-leads.js') === false) {
        $html = preg_replace(
            '#(<script src="/scripts/dte-hydrate\.js"[^>]*></script>)#i',
            $assessment_boot . "\n$1\n<script src=\"/scripts/dte-leads.js?v=assessment8\" defer></script>",
            $html,
            1
        );
    }

    $html = str_replace('/api/leads', '/wp-json/dte/v1/form-submissions', $html);
    $html = str_replace(
        'function init_maps(){$("[data-init-map]").each(function(){func=$(this).data("init-map");if(func!=""){try{window[func]($(this))}catch(t){$(this).text("Method "+func+" not found for map.");console.log(t.message)}}})}$(document).ready(init_maps);',
        'function init_maps(last){$("[data-init-map]").each(function(){var el=$(this);if(el.data("dteMapReady"))return;var func=el.attr("data-init-map");if(!func)return;if(typeof window[func]!=="function"){if(last)el.text("Method "+func+" not found for map.");return;}try{window[func](el);el.data("dteMapReady",1);}catch(t){console.log(t);if($("#map_full_3,#map_full_2,#map_well_1").filter(".leaflet-container").length){el.data("dteMapReady",1);return;}if(last)el.text("Method "+func+" not found for map.");}});}function dteBootMaps(){var n=0;init_maps(false);var timer=setInterval(function(){n++;init_maps(n>40);if(n>40)clearInterval(timer);},250);}if(window.jQuery){jQuery(dteBootMaps);}else{document.addEventListener("DOMContentLoaded",function(){if(window.jQuery)jQuery(dteBootMaps);});}',
        $html
    );

    $theme_files = trailingslashit($theme_path);
    $oak_files = $media . '/oak/files/';
    $themes_dir = dte_media_local_dir() . '/oak/themes';
    $oak_themes = is_dir($themes_dir)
        ? rtrim(get_template_directory_uri(), '/') . '/site/media/oak/themes/'
        : dte_supabase_media_base() . '/oak/themes/';
    $html = str_replace(
        array('"/oak/files/', "'/oak/files/", '(/oak/files/'),
        array('"' . $oak_files, "'" . $oak_files, '(' . $oak_files),
        $html
    );
    $html = str_replace(
        array('"/oak/themes/', "'/oak/themes/", '(/oak/themes/'),
        array('"' . $oak_themes, "'" . $oak_themes, '(' . $oak_themes),
        $html
    );
    $legacy_theme = '/wp-content/themes/dogtrainingelite/';
    if ($theme_files !== $legacy_theme) {
        $html = str_replace($legacy_theme, $theme_files, $html);
    }
    // Only root-relative /scripts/… URLs. Do not rewrite a path that already
    // ends in public/scripts/ or the prefix is applied twice.
    $html = preg_replace(
        '#(?<![\w-])/scripts/#',
        $theme_files . 'site/public/scripts/',
        $html
    );
    $map_script = $theme_files . 'site/public/scripts/';
    $html = preg_replace(
        '#https://qdftzheevrglffyvcmnz\.supabase\.co/storage/v1/object/public/media/oak/themes/dog_training_elite_24/js/wi/(?:nitro-min-)?(map-(?:full-2|full-3|well-1)\.min268\.js)(?:\?v=osm2)?#',
        $map_script . 'nitro-min-$1',
        $html
    );

    if (strpos($html, 'DTE_ASSESSMENT_API') === false) {
        if (preg_match('#</body\s*>#i', $html)) {
            $html = preg_replace('#</body\s*>#i', $assessment_boot . "\n</body>", $html, 1);
        } else {
            $html .= "\n" . $assessment_boot;
        }
    }

    if (function_exists('dte_apply_location_selects')) {
        $html = dte_apply_location_selects($html);
    }

    $restored = function_exists('dte_is_restored_location_request') && dte_is_restored_location_request();
    if (!$restored) {
        if (function_exists('dte_apply_page_reviews')) {
            $html = dte_apply_page_reviews($html, dte_request_path());
        }
        if (function_exists('dte_apply_team_frontend')) {
            $html = dte_apply_team_frontend($html, dte_request_path());
        }
        if (function_exists('dte_apply_faqs_frontend')) {
            $html = dte_apply_faqs_frontend($html);
        }
        if (function_exists('dte_apply_gallery_frontend')) {
            $html = dte_apply_gallery_frontend($html);
        }
        if (function_exists('dte_apply_instagram_frontend')) {
            $html = dte_apply_instagram_frontend($html);
        }
	if (function_exists('dte_pages_apply_seo')) {
            $html = dte_pages_apply_seo($html);
        }
        if (function_exists('dte_location_pages_apply_seo')) {
            $html = dte_location_pages_apply_seo($html);
        }
        if (function_exists('dte_blog_pages_apply_seo')) {
            $html = dte_blog_pages_apply_seo($html);
        }
    }

    if (function_exists('dte_location_national_blog_links')) {
        $html = dte_location_national_blog_links($html);
    }

    $html = dte_rewrite_supabase_media_urls($html);
    if (function_exists('dte_strip_policy_spam_review')) {
        $html = dte_strip_policy_spam_review($html);
    }
    if (function_exists('dte_rewrite_origin_urls')) {
        $html = dte_rewrite_origin_urls($html);
    }
    if (function_exists('dte_apply_document_meta')) {
        $html = dte_apply_document_meta($html);
    }

    $html = preg_replace('#/oak//+#', '/oak/', $html);
    $html = str_replace(
        array('"/oak/files/', "'/oak/files/", '(/oak/files/'),
        array('"' . $oak_files, "'" . $oak_files, '(' . $oak_files),
        $html
    );
    $html = str_replace(
        array('"/oak/themes/', "'/oak/themes/", '(/oak/themes/'),
        array('"' . $oak_themes, "'" . $oak_themes, '(' . $oak_themes),
        $html
    );
    $html = dte_rewrite_supabase_media_urls($html);
    $html = dte_drop_missing_combined_stylesheets($html);

    if (function_exists('dte_apply_analytics')) {
        $html = dte_apply_analytics($html);
    }

    if (function_exists('dte_a2p_apply')) {
        $html = dte_a2p_apply($html);
    }

    $html = dte_apply_copy_standards($html);

    if (function_exists('dte_apply_national_widgets')) {
        $html = dte_apply_national_widgets($html);
    }

    $html = dte_apply_copy_standards($html);

    $html = dte_ensure_oak_theme_stylesheets($html);

    return $html;
}

/**
 * Nitro keeps the Oak CSS trio in noscript#nitro-deferred-styles and promotes
 * those links after load. A few mirrored pages lost that node, so only the
 * critical CSS remains and widgets (group-class cards, maps, wells) render
 * unstyled. Restore the same deferred block sibling pages already have.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_ensure_oak_theme_stylesheets($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }
    if (stripos($html, 'bootstrap.v3.') !== false || stripos($html, 'styles.v3.') !== false) {
        return $html;
    }
    if (stripos($html, 'id="nitro-critical-css"') === false && stripos($html, "id='nitro-critical-css'") === false) {
        return $html;
    }
    if (stripos($html, 'id="nitro-deferred-styles"') !== false || stripos($html, "id='nitro-deferred-styles'") !== false) {
        return $html;
    }

    $build = dte_oak_theme_asset_build();
    $local_css = dte_media_local_dir() . '/oak/themes/dog_training_elite_24/css';
    $css_base = is_dir($local_css)
        ? rtrim(get_template_directory_uri(), '/') . '/site/media/oak/themes/dog_training_elite_24/css'
        : rtrim((string) dte_supabase_media_base(), '/') . '/oak/themes/dog_training_elite_24/css';

    $links = '';
    foreach (array('bootstrap.v3.' . $build . '.css', 'styles.v3.' . $build . '.css', 'items.' . $build . '.css') as $file) {
        $links .= '<link rel="stylesheet" type="text/css" onload="NPRL.onLoadStyle(this)" onerror="NPRL.onErrorStyle(this)" href="' . esc_url($css_base . '/' . $file) . '" />';
    }
    $block = '<noscript id="nitro-deferred-styles">' . $links . '</noscript>';

    if (preg_match('#</body\s*>#i', $html)) {
        return preg_replace('#</body\s*>#i', $block . "\n</body>", $html, 1);
    }

    return $html . $block;
}

function dte_inject_admin_bar($html) {
    if (is_customize_preview() || !is_admin_bar_showing()) {
        return $html;
    }

    if (!isset($GLOBALS['wp_admin_bar']) || !is_object($GLOBALS['wp_admin_bar'])) {
        _wp_admin_bar_init();
    }
    if (!is_admin_bar_showing() || !isset($GLOBALS['wp_admin_bar']) || !is_object($GLOBALS['wp_admin_bar'])) {
        return $html;
    }

    if (!did_action('wp_enqueue_scripts')) {
        ob_start();
        do_action('wp_enqueue_scripts');
        ob_end_clean();
    }

    ob_start();
    wp_print_styles(array('dashicons', 'admin-bar'));
    $head = ob_get_clean();

    ob_start();
    wp_admin_bar_render();
    wp_customize_support_script();
    $bar = ob_get_clean();

    ob_start();
    wp_scripts()->do_items(array('admin-bar'), 1);
    $scripts = ob_get_clean();

    $html = preg_replace_callback(
        '/<body\b([^>]*)>/i',
        static function ($matches) {
            $attrs = $matches[1];
            if (preg_match('/\bclass=(["\'])(.*?)\1/i', $attrs, $class)) {
                if (!preg_match('/(^|\s)admin-bar(\s|$)/', $class[2])) {
                    $attrs = preg_replace(
                        '/\bclass=(["\'])(.*?)\1/i',
                        'class=$1$2 admin-bar$1',
                        $attrs,
                        1
                    );
                }
            } else {
                $attrs .= ' class="admin-bar"';
            }
            return '<body' . $attrs . '>';
        },
        $html,
        1
    );

    if (stripos($html, '</head>') !== false) {
        $html = preg_replace('/<\/head>/i', $head . '</head>', $html, 1);
    }

    $with_bar = preg_replace('/<body\b[^>]*>/i', '$0' . $bar, $html, 1, $count);
    if ($count) {
        $html = $with_bar;
    }

    if (stripos($html, '</body>') !== false) {
        $html = preg_replace('/<\/body>/i', $scripts . '</body>', $html, 1);
    }

    return $html;
}

function dte_send_html($html, $status) {
    if (function_exists('dte_location_national_blog_links')) {
        $html = dte_location_national_blog_links($html);
    }
    if (function_exists('dte_apply_location_tracking_request')) {
        $html = dte_apply_location_tracking_request($html);
    }
    if (function_exists('dte_apply_national_widgets')) {
        $html = dte_apply_national_widgets($html);
    }
    $html = dte_apply_copy_standards($html);
    $req  = function_exists('dte_request_path') ? dte_request_path() : '';
    if ($req !== '' && function_exists('dte_match_location_prefix') && function_exists('dte_location_strip_unoffered_services')) {
        $loc_match = dte_match_location_prefix($req);
        if ($loc_match) {
            $html = dte_location_strip_unoffered_services($html, $loc_match['location']);
            if (function_exists('dte_location_replace_phoenix_copy')) {
                $html = dte_location_replace_phoenix_copy($html, $loc_match['location']);
            }
            if (function_exists('dte_location_apply_phone')) {
                $html = dte_location_apply_phone($html, $loc_match['location']);
            }
        }
    }
    $html = dte_inject_admin_bar($html);
    if (function_exists('dte_send_staging_headers')) {
        dte_send_staging_headers();
    }
    status_header($status);
    header('Content-Type: text/html; charset=utf-8');
    $is_blog_req = $req === '/blog' || (bool) preg_match('#/blog$#', $req);
    if ((int) $status >= 400 || $is_blog_req || (isset($_GET['location']) && sanitize_title(wp_unslash((string) $_GET['location'])) !== '')) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Vary: X-Requested-With');
    }
    echo $html;
    exit;
}

function dte_serve_script($path) {
    $rel = rawurldecode(substr($path, strlen('/scripts/')));
    $rel = str_replace('\\', '/', $rel);
    if ($rel === '' || strpos($rel, '..') !== false) {
        status_header(404);
        exit;
    }

    $base = realpath(get_template_directory() . '/site/public/scripts');
    if ($base === false) {
        status_header(404);
        exit;
    }

    $file = realpath($base . DIRECTORY_SEPARATOR . $rel);
    $base_norm = wp_normalize_path($base);
    $file_norm = $file === false ? '' : wp_normalize_path($file);
    if ($file === false || strpos($file_norm, $base_norm) !== 0 || !is_file($file)) {
        status_header(404);
        exit;
    }

    $type = 'application/octet-stream';
    if (substr($file, -3) === '.js') {
        $type = 'application/javascript; charset=utf-8';
    } elseif (substr($file, -4) === '.css') {
        $type = 'text/css; charset=utf-8';
    } elseif (substr($file, -4) === '.svg') {
        $type = 'image/svg+xml';
    } elseif (substr($file, -5) === '.json') {
        $type = 'application/json';
    }

    status_header(200);
    header('Content-Type: ' . $type);
    header('Cache-Control: public, max-age=300');
    readfile($file);
    exit;
}

function dte_template_paths() {
    $paths = array(
        '/',
        '/about',
        '/about/reviews',
        '/about/reviews/leave-a-review',
        '/about/faqs',
        '/about/meet-trainers',
        '/about/gallery',
        '/about/careers',
        '/about/in-the-community',
        '/about/in-the-community/e-collar-dog-training',
        '/about/in-the-community/military-retired-vet-programs',
        '/classes',
        '/classes/puppy',
        '/classes/puppy/socialization',
        '/blog',
        '/training',
        '/training/obedience',
        '/training/puppy',
        '/training/service-dog',
        '/training/anxiety-aggression',
        '/training/anxiety-aggression/aggressive-dog-training',
        '/training/therapy-dog-training-program',
        '/training/personal-protection',
        '/training/group-classes',
        '/behavior-solutions',
        '/behavior-solutions/socialization',
        '/behavior-solutions/biting',
        '/behavior-solutions/fear-and-reactiveness',
        '/behavior-solutions/excessive-barking',
        '/behavior-solutions/staying-and-coming',
        '/behavior-solutions/destructive-chewing-and-digging',
        '/behavior-solutions/potty-training',
        '/behavior-solutions/separation-anxiety',
        '/privacy-policy',
    );

    return $paths;
}

function dte_is_template_path($path) {
    return in_array($path, dte_template_paths(), true);
}

function dte_skip_template_canonical($redirect) {
    if (is_string($redirect) && $redirect !== '') {
        $dest = parse_url($redirect, PHP_URL_PATH);
        if (is_string($dest) && $dest !== '/' && substr($dest, -1) === '/') {
            return false;
        }
    }

    $path = dte_request_path();
    if (dte_is_template_path($path)) {
        return false;
    }
    if (function_exists('dte_is_location_page_path') && dte_is_location_page_path($path) && dte_location_page_html($path) !== '') {
        return false;
    }
    return $redirect;
}

function dte_unslash_permalinks($url) {
    if (!is_string($url) || $url === '' || $url === '/') {
        return $url;
    }

    $path = parse_url($url, PHP_URL_PATH);
    if ($path === '/' || $path === null) {
        return $url;
    }

    return untrailingslashit($url);
}

function dte_mirror_fetch_html($object_key) {
    $segments = array_map('rawurlencode', explode('/', $object_key));
    $url = dte_pages_base() . '/' . implode('/', $segments);

    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 20,
            'redirection' => 3,
        )
    );

    if (is_wp_error($response)) {
        return new WP_Error('dte_mirror', $response->get_error_message());
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    if ($status < 200 || $status >= 300) {
        return '';
    }

    return wp_remote_retrieve_body($response);
}

function dte_location_fallback_keys($rest) {
    $keys = array();

    if ($rest === '') {
        $keys[] = 'phoenix/index.html';
        return $keys;
    }

    if ($rest === '404' || $rest === 'not-found') {
        return $keys;
    }

    $keys[] = 'phoenix/' . $rest . '/index.html';

    if ($rest === 'reviews') {
        $keys[] = 'about/reviews/index.html';
    }

    if ($rest === 'about/reviews/leave-a-review') {
        $keys[] = 'about/reviews/index.html';
    }

    $keys[] = $rest . '/index.html';

    if (strpos($rest, 'cities-we-serve') === 0) {
        $keys[] = 'locations/index.html';
    }

    if ($rest === 'blog' || strpos($rest, 'blog/') === 0) {
        $keys[] = 'blog/index.html';
    }

    return array_values(array_unique($keys));
}

/**
 * True when a location-specific mirror page is really the studio home page.
 *
 * Some nested service objects were uploaded as copies of /{slug}/index.html.
 *
 * @param string               $html  Fetched HTML.
 * @param array<string, mixed> $match Location prefix match.
 * @return bool
 */
function dte_location_mirror_is_soft_home($html, $match) {
    if (!is_string($html) || $html === '' || !is_array($match)) {
        return false;
    }

    $rest = isset($match['rest']) ? (string) $match['rest'] : '';
    if ($rest === '' || strpos($rest, '/') === false) {
        return false;
    }

    $slug = '';
    if (!empty($match['location']) && function_exists('dte_location_public_slug')) {
        $slug = (string) dte_location_public_slug($match['location']);
    }
    if ($slug === '') {
        return false;
    }

    $title = '';
    if (preg_match('#<title>(.*?)</title>#is', $html, $m)) {
        $title = html_entity_decode(trim(wp_strip_all_tags($m[1])), ENT_QUOTES, 'UTF-8');
    }

    $place = '';
    if (!empty($match['location']) && function_exists('dte_location_public_place')) {
        $place = trim((string) dte_location_public_place($match['location']));
    }
    if ($place === '' && !empty($match['location']['city'])) {
        $place = trim((string) $match['location']['city']);
    }

    // Exact soft-home title used by location landing pages.
    if ($place !== '' && preg_match('/^Dog Training in\s+' . preg_quote($place, '/') . '\b/i', $title)) {
        $service_bits = array(
            'diabetic',
            'medical response',
            'seizure',
            'mobility',
            'ptsd',
            'psychiatric',
            'autism',
            'obedience',
            'puppy',
            'therapy',
            'protection',
            'sitemap',
            'reviews',
            'faq',
        );
        foreach ($service_bits as $bit) {
            if (stripos($title, $bit) !== false) {
                return false;
            }
        }
        return true;
    }

    $home = dte_mirror_fetch_html($slug . '/index.html');
    if (is_string($home) && $home !== '' && !is_wp_error($home)) {
        $home_title = '';
        if (preg_match('#<title>(.*?)</title>#is', $home, $hm)) {
            $home_title = html_entity_decode(trim(wp_strip_all_tags($hm[1])), ENT_QUOTES, 'UTF-8');
        }
        if ($title !== '' && $home_title !== '' && strcasecmp($title, $home_title) === 0) {
            return true;
        }
        if (strlen($html) > 1000 && abs(strlen($html) - strlen($home)) < 64) {
            return true;
        }
    }

    return false;
}

function dte_restore_location_html($path) {
    if (!function_exists('dte_match_location_prefix')) {
        return '';
    }

    $match = dte_match_location_prefix($path);
    if (!$match) {
        return '';
    }

    $slug = function_exists('dte_location_public_slug') ? dte_location_public_slug($match['location']) : '';

    foreach (dte_location_fallback_keys($match['rest']) as $key) {
        $html = dte_mirror_fetch_html($key);
        if (is_wp_error($html) || $html === '') {
            continue;
        }

        if ($slug !== '' && $slug !== 'phoenix' && strpos($key, 'phoenix/') === 0 && function_exists('dte_location_adopt_phoenix_shell')) {
            return dte_location_adopt_phoenix_shell($html, $match['location']);
        }
        if ($slug !== '' && $slug !== 'phoenix' && function_exists('dte_location_prefix_nav')) {
            return dte_location_prefix_nav($html, $slug);
        }

        return $html;
    }

    return '';
}

function dte_serve_public_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    $off_hub_early = dte_off_hub_location_redirect();
    if ($off_hub_early !== '') {
        nocache_headers();
        wp_redirect(home_url($off_hub_early), 301);
        exit;
    }

    $path = dte_request_path();
    if (dte_is_wordpress_request($path)) {
        return;
    }

    if (function_exists('dte_sitemap_intercept_request') && preg_match('#sitemap\\.xml$#', $path)) {
        dte_sitemap_intercept_request();
    }

    if ($path === '/robots.txt') {
        dte_serve_robots_txt();
    }

    if ($path === '/wp-sitemap.xml') {
        wp_redirect(home_url('/sitemap_index.xml'), 301);
        exit;
    }

    if ($path === '/sitemap_index.xml' && function_exists('dte_serve_xml_sitemap_index')) {
        dte_serve_xml_sitemap_index();
    }

    if ($path === '/sitemap.xml' && function_exists('dte_serve_xml_sitemap')) {
        dte_serve_xml_sitemap();
    }

    if (preg_match('#^/([a-z0-9-]+)/sitemap\\.xml$#', $path, $sitemap_match) && function_exists('dte_serve_xml_location_sitemap')) {
        dte_serve_xml_location_sitemap($sitemap_match[1]);
    }

    $slash_redirect = dte_trailing_slash_redirect_url();
    if ($slash_redirect !== '') {
        wp_redirect($slash_redirect, 301);
        exit;
    }

    $case_redirect = dte_canonical_case_redirect_url();
    if ($case_redirect !== '') {
        wp_redirect($case_redirect, 301);
        exit;
    }

    if (strpos($path, '/scripts/') === 0 || $path === '/scripts') {
        dte_serve_script($path);
    }

    $off_hub = dte_off_hub_location_redirect();
    if ($off_hub !== '') {
        nocache_headers();
        wp_redirect(home_url($off_hub), 301);
        exit;
    }

    $old_query = dte_old_query_redirect($path);
    if ($old_query !== '') {
        nocache_headers();
        wp_redirect(home_url($old_query), 301);
        exit;
    }

    $redirect = dte_resolve_redirect($path);
    if ($redirect !== '') {
        $target = home_url($redirect);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $target .= (strpos($target, '?') === false ? '?' : '&') . $_SERVER['QUERY_STRING'];
        }
        nocache_headers();
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        wp_redirect($target, 301);
        exit;
    }

    if ($path === '/oak' || strpos($path, '/oak/') === 0) {
        $local = dte_media_local_dir() . $path;
        if (is_file($local)) {
            dte_serve_local_media_file($local);
        }
        if (strpos($path, '/oak/themes/') === 0) {
            wp_redirect(dte_supabase_media_base() . $path, 302);
            exit;
        }
        wp_redirect(dte_supabase_media_base() . $path, 302);
        exit;
    }

    if (dte_is_template_path($path)) {
        return;
    }

    $location_match = function_exists('dte_match_location_prefix') ? dte_match_location_prefix($path) : null;
    if ($location_match && in_array($location_match['rest'], array('404', 'not-found'), true)) {
        dte_render_not_found();
    }

    if (function_exists('dte_pages_can_serve') && !dte_pages_can_serve($path)) {
        dte_render_not_found();
    }

    $html = '';
    if ($location_match && function_exists('dte_location_service_document') && dte_location_rest_is_service_area($location_match['rest'])) {
        $html = dte_location_service_document($path, $location_match);
        if (!empty($GLOBALS['dte_city_redirect'])) {
            wp_redirect(home_url($GLOBALS['dte_city_redirect']), 301);
            exit;
        }
        if ($html === '' && $location_match['rest'] !== 'cities-we-serve') {
            dte_render_not_found();
        }
    }

    if ($html === '') {
        $html = function_exists('dte_location_page_html') ? dte_location_page_html($path) : '';
    }
    if ($html === '') {
        $html = dte_mirror_fetch_html(dte_page_object_key($path));
        if (is_wp_error($html)) {
            status_header(502);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Upstream page fetch failed';
            exit;
        }
        // Bad location mirrors sometimes upload the studio home under a nested
        // service URL (e.g. chicago .../diabetic-alert). Drop those so the
        // national/location fallback can serve the real page.
        if (
            $html !== ''
            && $location_match
            && isset($location_match['rest'])
            && $location_match['rest'] !== ''
            && dte_location_mirror_is_soft_home($html, $location_match)
        ) {
            $html = '';
        }
    }

    if ($html === '') {
        $html = dte_restore_location_html($path);
    }

    if ($html === '') {
        dte_render_not_found();
    }

    $location_match = function_exists('dte_match_location_prefix') ? dte_match_location_prefix($path) : null;
    $is_blog = $path === '/blog' || ($location_match && $location_match['rest'] === 'blog');
    $blog_slug = $is_blog ? dte_blog_query_value('post') : '';
    $location_single = '';
    if ($blog_slug !== '' && function_exists('dte_blog_managed_document')) {
        $managed_doc = dte_blog_managed_document($location_match ? $location_match['location'] : null, $blog_slug, $html);
        if ($managed_doc !== '') {
            $html = $managed_doc;
            $location_single = $managed_doc;
        }
    }
    if ($location_single === '' && $blog_slug !== '' && $location_match && function_exists('dte_location_blog_single_document')) {
        $location_single = dte_location_blog_single_document($location_match['location'], $blog_slug);
        if ($location_single !== '') {
            $html = $location_single;
        }
    }
    if ($is_blog) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Cacheable: NO');
    }

    $html = dte_enhance_html($html);
    if (function_exists('dte_apply_location_admin')) {
        $html = dte_apply_location_admin($html, $path);
    } elseif (!function_exists('dte_is_restored_location_request') || !dte_is_restored_location_request($path)) {
        $html = dte_apply_location_frontend($html, $path);
    }
    $html = dte_apply_locations_hub($html, $path);
    $html = dte_apply_get_started_locations($html, $path);

    if ($is_blog && $location_single === '') {
        $html = dte_render_dynamic_blog($html);
        $html = dte_rewrite_supabase_media_urls($html);
    }
    if ($blog_slug !== '' && $location_match && function_exists('dte_blog_localize_single')) {
        $html = dte_blog_localize_single($html, $location_match['location']);
    }

    dte_send_html($html, 200);
}

require_once __DIR__ . '/blog.php';

add_action('send_headers', 'dte_off_hub_early', -30);
add_action('init', 'dte_purge_offhub_caches_once', 0);
add_action('init', 'dte_off_hub_early', 0);
add_action('template_redirect', 'dte_serve_public_request', 0);
add_filter('redirect_canonical', 'dte_skip_template_canonical');
add_filter('user_trailingslashit', 'dte_unslash_permalinks');
add_filter('template_include', 'dte_front_page_template', 99);
