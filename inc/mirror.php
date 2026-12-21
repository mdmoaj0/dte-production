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
        'upstatesc' => 'greenville',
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
        'st-petersburg-fl' => 'st-petersburg',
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
        '/port-charlotte' => '/sarasota',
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
        '/central-mass' => '/',
        '/central-massachusetts' => '/',
        '/{fran_facebook_url}' => '/',
        '/+dogtrainingeliteinc' => '/',
    );
}

/**
 * Generated from SEO migration workbook (Alex/Jay).
 * Main Redirect Map fully included; Old Site only Apply map + not map target.
 * Keep live pages excluded: Denver, Suncoast, Atlanta Marietta/mobility/medical, Cincinnati medical.
 * Re-run: python clean_theme/tools/_gen_migration_redirects.py
 */
function dte_migration_sheet_redirects() {
    return array(
        '/atlanta/cities-we-serve/dog-training-alpharetta' => '/atlanta',
        '/atlanta/cities-we-serve/dog-training-dallas' => '/atlanta',
        '/atlanta/cities-we-serve/dog-training-douglasville' => '/atlanta',
        '/chicago/cities-we-serve/la-grange-dog-trainer' => '/chicago',
        '/cincinnati/cities-we-serve/youngstown-oh' => '/cincinnati/cities-we-serve/dog-training-lebanon',
        '/cleveland/cities-we-serve/warren-oh' => '/cleveland/cities-we-serve/dog-training-cleveland-heights',
        '/connecticut/training/in-home-training/classical-conditioning' => '/connecticut/training/obedience/classical-conditioning',
        '/dallas/home' => '/dallas',
        '/dallas/payment' => '/dallas/contact',
        '/sarasota/payment' => '/sarasota/contact',
        '/sarasota/training/personal-protection' => '/sarasota/training',
        '/sarasota/training/personal-protection/' => '/sarasota/training',
        '/dallas/training/in-home-training/dog-training-classes' => '/dallas/training/group-classes',
        '/dallas/training/in-home-training/professional-dog-trainers' => '/dallas/home',
        '/denver/about' => '/about',
        '/denver/about/careers' => '/about/careers',
        '/denver/about/faqs' => '/about/faqs',
        '/denver/about/gallery' => '/about/gallery',
        '/denver/about/in-the-community' => '/about/in-the-community',
        '/denver/about/in-the-community/e-collar-dog-training' => '/about/in-the-community/e-collar-dog-training',
        '/denver/about/in-the-community/military-retired-vet-programs' => '/about/in-the-community/military-retired-vet-programs',
        '/denver/accessibility' => '/accessibility',
        '/denver/behavior-solutions' => '/behavior-solutions',
        '/denver/behavior-solutions/biting' => '/behavior-solutions/biting',
        '/denver/behavior-solutions/destructive-chewing-and-digging' => '/behavior-solutions/destructive-chewing-and-digging',
        '/denver/behavior-solutions/excessive-barking' => '/behavior-solutions/excessive-barking',
        '/denver/behavior-solutions/fear-and-reactiveness' => '/behavior-solutions/fear-and-reactiveness',
        '/denver/behavior-solutions/potty-training' => '/behavior-solutions/potty-training',
        '/denver/behavior-solutions/separation-anxiety' => '/behavior-solutions/separation-anxiety',
        '/denver/behavior-solutions/socialization' => '/behavior-solutions/socialization',
        '/denver/behavior-solutions/staying-and-coming' => '/behavior-solutions/staying-and-coming',
        '/denver/blog' => '/blog',
        '/denver/cities-we-serve' => '/locations',
        '/denver/cities-we-serve/berthoud' => '/locations',
        '/denver/cities-we-serve/boulder' => '/locations',
        '/denver/cities-we-serve/brighton' => '/locations',
        '/denver/cities-we-serve/colorado-springs' => '/locations',
        '/denver/cities-we-serve/dacono' => '/locations',
        '/denver/cities-we-serve/derby' => '/locations',
        '/denver/cities-we-serve/dog-training-arvada' => '/locations',
        '/denver/cities-we-serve/dog-training-aurora' => '/locations',
        '/denver/cities-we-serve/dog-training-broomfield' => '/locations',
        '/denver/cities-we-serve/dog-training-castle-rock' => '/locations',
        '/denver/cities-we-serve/dog-training-centennial' => '/locations',
        '/denver/cities-we-serve/dog-training-cherry-creek' => '/locations',
        '/denver/cities-we-serve/dog-training-commerce-city' => '/',
        '/denver/cities-we-serve/dog-training-douglas-county' => '/locations',
        '/denver/cities-we-serve/dog-training-englewood' => '/locations',
        '/denver/cities-we-serve/dog-training-golden' => '/locations',
        '/denver/cities-we-serve/dog-training-green-valley-ranch' => '/locations',
        '/denver/cities-we-serve/dog-training-greenwood-village' => '/locations',
        '/denver/cities-we-serve/dog-training-highlands-ranch' => '/locations',
        '/denver/cities-we-serve/dog-training-jefferson-county' => '/locations',
        '/denver/cities-we-serve/dog-training-lakewood' => '/locations',
        '/denver/cities-we-serve/dog-training-littleton' => '/locations',
        '/denver/cities-we-serve/dog-training-lone-tree' => '/locations',
        '/denver/cities-we-serve/dog-training-parker' => '/locations',
        '/denver/cities-we-serve/dog-training-thornton' => '/locations',
        '/denver/cities-we-serve/dog-training-westminster' => '/locations',
        '/denver/cities-we-serve/eldorado-springs' => '/locations',
        '/denver/cities-we-serve/erie' => '/locations',
        '/denver/cities-we-serve/firestone' => '/locations',
        '/denver/cities-we-serve/fort-collins' => '/locations',
        '/denver/cities-we-serve/fort-lupton' => '/locations',
        '/denver/cities-we-serve/foxfield' => '/locations',
        '/denver/cities-we-serve/frederick' => '/locations',
        '/denver/cities-we-serve/greeley' => '/locations',
        '/denver/cities-we-serve/lafayette' => '/locations',
        '/denver/cities-we-serve/lochbuie' => '/locations',
        '/denver/cities-we-serve/longmont' => '/locations',
        '/denver/cities-we-serve/loveland' => '/locations',
        '/denver/cities-we-serve/mead' => '/locations',
        '/denver/cities-we-serve/milliken' => '/locations',
        '/denver/cities-we-serve/montclair' => '/locations',
        '/denver/cities-we-serve/niwot' => '/locations',
        '/denver/cities-we-serve/platteville' => '/locations',
        '/denver/cities-we-serve/severance' => '/locations',
        '/denver/cities-we-serve/superior' => '/locations',
        '/denver/cities-we-serve/timnath' => '/locations',
        '/denver/cities-we-serve/windsor' => '/locations',
        '/denver/classes' => '/classes',
        '/denver/classes/puppy' => '/classes/puppy',
        '/denver/classes/puppy/socialization' => '/classes/puppy/socialization',
        '/denver/contact' => '/contact',
        '/denver/get-started' => '/get-started',
        '/denver/pricing' => '/pricing',
        '/denver/privacy-policy' => '/privacy-policy',
        '/denver/professional-dog-trainers' => '/professional-dog-trainers',
        '/denver/professional-dog-trainers/beagle-training' => '/professional-dog-trainers/beagle-training',
        '/denver/professional-dog-trainers/border-collie-training' => '/professional-dog-trainers/border-collie-training',
        '/denver/professional-dog-trainers/boxer-dog-training' => '/professional-dog-trainers/boxer-dog-training',
        '/denver/professional-dog-trainers/doberman-training' => '/professional-dog-trainers/doberman-training',
        '/denver/professional-dog-trainers/french-bulldog-training' => '/professional-dog-trainers/french-bulldog-training',
        '/denver/professional-dog-trainers/german-shepherd-training' => '/professional-dog-trainers/german-shepherd-training',
        '/denver/professional-dog-trainers/golden-doodle-dog-training' => '/professional-dog-trainers/golden-doodle-dog-training',
        '/denver/professional-dog-trainers/golden-retriever-puppy-training' => '/professional-dog-trainers/golden-retriever-puppy-training',
        '/denver/professional-dog-trainers/labrador-puppy-training' => '/professional-dog-trainers/labrador-puppy-training',
        '/denver/professional-dog-trainers/pitbull-training' => '/professional-dog-trainers/pitbull-training',
        '/denver/reviews' => '/locations',
        '/denver/sitemap' => '/sitemap',
        '/denver/training' => '/training',
        '/denver/training/anxiety-aggression' => '/training/anxiety-aggression',
        '/denver/training/group-classes' => '/training/group-classes',
        '/denver/training/obedience' => '/training/obedience',
        '/denver/training/obedience/agility' => '/training/obedience/agility',
        '/denver/training/obedience/classical-conditioning' => '/training/obedience/classical-conditioning',
        '/denver/training/obedience/off-leash' => '/training/obedience/off-leash',
        '/denver/training/obedience/positive-reinforcement' => '/training/obedience/positive-reinforcement',
        '/denver/training/obedience/puppy' => '/training/obedience/puppy',
        '/denver/training/puppy' => '/training/puppy',
        '/denver/training/puppy/crate-training' => '/training/puppy/crate-training',
        '/denver/training/service-dog' => '/training/service-dog',
        '/denver/training/service-dog/autism-support' => '/training/service-dog/autism-support',
        '/denver/training/service-dog/psychiatric-service-dog-training' => '/training/service-dog/psychiatric-service-dog-training',
        '/denver/training/service-dog/ptsd-service-dog' => '/training/service-dog/ptsd-service-dog',
        '/des-moines/free-evaluation' => '/des-moines/contact',
        '/des-moines/training/facility-training' => '/des-moines/facility-training',
        '/fort-wayne/training/in-home-training' => '/fort-wayne/about',
        '/franchise' => '/',
        '/franchise.' => '/',
        '/franchise/why-dog-training-elite' => '/',
        '/franchise/why-dog-training-elite/affordable-franchise-initial-investment' => '/',
        '/franchise/why-dog-training-elite/business-model' => '/',
        '/franchise/why-dog-training-elite/tips-for-starting-a-dog-training-business' => '/',
        '/frisco/training/in-home-training/classical-conditioning/training-with-ecollar' => '/frisco/about/in-the-community/e-collar-dog-training',
        '/greater-philadelphia/contact' => '/philadelphia/contact',
        '/greater-tampa-south-hillsborough' => '/tampa',
        '/knoxville/professional-dog-trainers/hire-a-dog-trainer' => '/knoxville/about/in-the-community',
        '/knoxville/training/in-home-training/behavioral-training-in-dogs' => '/knoxville/behavior-solutions',
        '/learn-more/about-dog-training-elite' => '/about',
        '/louisville/cities-we-serve/versailles' => '/central-kentucky/cities-we-serve/versailles',
        '/miami/training/service-dog' => '/',
        '/minneapolis/training/in-home-training/behavioral-training-in-dogs' => '/minneapolis/behavior-solutions',
        // Montgomery County is a live market — do not redirect the tree to national.
        '/myrtle-beach' => '/charleston',
        '/myrtle-beach/cities-we-serve' => '/charleston',
        '/myrtle-beach/pricing' => '/charleston',
        '/nashville/training/in-home-training/dog-training-classes' => '/nashville/training/group-classes',
        '/nashville/training/service-dog/service-dogs-for-veterans' => '/nashville/training/service-dog/ptsd-service-dog',
        '/north-east-houston' => '/houston',
        '/northeast-ohio' => '/cleveland?location=northeast-ohio',
        '/northeast-ohio/pricing' => '/cleveland/pricing?location=northeast-ohio',
        '/cleveland/training/personal-protection' => '/cleveland/training',
        '/cleveland/training/personal-protection/' => '/cleveland/training',
        '/cleveland/training/service-dog/mobility-support' => '/cleveland/training/service-dog',
        '/cleveland/training/service-dog/medical-response-dog-training' => '/cleveland/training/service-dog',
        '/indianapolis/training/personal-protection' => '/indianapolis/training',
        '/indianapolis/training/personal-protection/' => '/indianapolis/training',
        '/carmel-fishers/training/personal-protection' => '/carmel-fishers/training',
        '/carmel-fishers/training/personal-protection/' => '/carmel-fishers/training',
        '/green-bay/training/personal-protection' => '/green-bay/training',
        '/green-bay/training/personal-protection/' => '/green-bay/training',
        '/kansas-city/training/personal-protection' => '/kansas-city/training',
        '/kansas-city/training/personal-protection/' => '/kansas-city/training',
        '/kansas-city/training/obedience/agility' => '/kansas-city/training/obedience',
        '/kansas-city/training/obedience/agility/' => '/kansas-city/training/obedience',
        '/kansas-city/classes/puppy/socialization' => '/kansas-city/training/puppy',
        '/kansas-city/classes/puppy/socialization/' => '/kansas-city/training/puppy',
        '/augusta/cities-we-serve/north' => '/augusta/cities-we-serve',
        '/augusta/cities-we-serve/north/' => '/augusta/cities-we-serve',
        '/augusta/cities-we-serve/pelion' => '/augusta/cities-we-serve',
        '/augusta/cities-we-serve/pelion/' => '/augusta/cities-we-serve',
        '/augusta/cities-we-serve/fort-gordon' => '/augusta/cities-we-serve/fort-eisenhower',
        '/augusta/cities-we-serve/fort-gordon/' => '/augusta/cities-we-serve/fort-eisenhower',
        '/augusta/blog?post=dog-sitting-or-boarding' => '/augusta/blog',
        '/savannah/blog?post=dog-sitting-or-boarding' => '/savannah/blog',
        '/charleston/blog?post=dog-sitting-or-boarding' => '/charleston/blog',
        '/charleston/blog?post=dog-sitting-or-boarding-which-is-better' => '/charleston/blog',
        '/charleston/cities-we-serve/adrian' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/allen' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/atlantic-beach' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/bucksport' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/bucksville' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/burgess' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/conway' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/garden-city' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/homewood' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/little-river' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/longs' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/murrells-inlet' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/myrtle-beach' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/north-myrtle-beach' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/pawleys-island' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/red-hill' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/socastee' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/surfside-beach' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/toddville' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/wampee' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/white-oak' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/wilson-landing' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/worthams-ferry' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-beaufort' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-bluffton' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-hardeeville' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-hilton-head-island' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-ridgeland' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/lowcountry' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-lowcountry' => '/charleston/cities-we-serve',
        '/charleston/cities-we-serve/dog-training-seabrook' => '/charleston/cities-we-serve',
        '/savannah/cities-we-serve/beaufort' => '/savannah/cities-we-serve/dog-training-beaufort',
        '/savannah/cities-we-serve/bluffton' => '/savannah/cities-we-serve/dog-training-bluffton',
        '/green-bay/training/obedience/classical-conditioning' => '/green-bay/training/obedience#classical-conditioning',
        '/green-bay/training/obedience/classical-conditioning/' => '/green-bay/training/obedience#classical-conditioning',
        '/orlando/free-evaluation' => '/orlando/contact',
        '/orlando/training/puppy/puppy-training-classes-prices' => '/orlando/classes/puppy',
        '/port-charlotte' => '/sarasota',
        '/richmond/home' => '/richmond',
        '/richmond/facility-training' => '/richmond/training',
        '/richmond/facility-training/' => '/richmond/training',
        '/richmond/training/in-home-training/professional-dog-trainers/how-to-choose-a-dog-trainer' => '/richmond/home',
        '/salt-lake-city/cities-we-serve/dog-training-west-valley' => '/tooele-valley?location=westsaltlake',
        '/sarasota/free-evaluation' => '/sarasota/contact',
        '/south-hillsborough' => '/greater-tampa-south-hillsborough',
        '/tampa/training/in-home-training/classical-conditioning/positive-reinforcement-vs-punishment' => '/tampa/training/obedience/positive-reinforcement',
        '/training/in-home-training' => '/about',
        '/training/in-home-training/classical-conditioning/behavior-training-vs-obedience-training' => '/training/obedience/classical-conditioning',
        '/training/in-home-training/strengthen-bond-dog-training' => '/training/puppy',
        '/training/service-dog/emotional-support-animal/service-dog-training' => '/training/service-dog',
        '/tulsa/professional-dog-trainers/hire-a-dog-trainer' => '/tulsa/about/in-the-community',
        '/utah-county/home' => '/utah-county',
        '/utah-county/training/in-home-training/professional-dog-trainers/how-to-choose-a-dog-trainer' => '/utah-county/home',
        '/west-houston' => '/houston',
        '/west-philadelphia' => '/philadelphia',
    );
}

function dte_migration_sheet_query_redirects() {
    return array(
        '/albuquerque/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/albuquerque/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/albuquerque/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/albuquerque/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/albuquerque/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/albuquerque/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/albuquerque/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/albuquerque/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/albuquerque/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/albuquerque/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/albuquerque/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/albuquerque/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/albuquerque/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/albuquerque/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/albuquerque/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/albuquerque/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/albuquerque/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/albuquerque/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/albuquerque/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/albuquerque/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/albuquerque/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/albuquerque/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/albuquerque/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/albuquerque/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/albuquerque/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/albuquerque/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/albuquerque/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/albuquerque/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/albuquerque/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/albuquerque/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/albuquerque/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/albuquerque/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/albuquerque/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/albuquerque/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/albuquerque/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/albuquerque/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/albuquerque/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/albuquerque/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/albuquerque/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/annapolis/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/annapolis/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/annapolis/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/annapolis/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/annapolis/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/annapolis/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/annapolis/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/annapolis/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/annapolis/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/annapolis/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/annapolis/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/annapolis/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/annapolis/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/annapolis/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/annapolis/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/annapolis/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/annapolis/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/annapolis/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/annapolis/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/annapolis/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/annapolis/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/annapolis/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/annapolis/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/asheville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/asheville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/asheville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/asheville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/asheville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/asheville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/asheville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/asheville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/asheville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/asheville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/asheville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/asheville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/asheville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/asheville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/asheville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/asheville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/asheville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/asheville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/asheville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/asheville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/asheville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/asheville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/asheville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/asheville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/asheville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/asheville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/asheville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/asheville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/asheville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/asheville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/asheville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/asheville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/asheville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/asheville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/asheville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/asheville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/asheville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/asheville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/asheville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/asheville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/asheville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/asheville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/asheville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/asheville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/asheville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/asheville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/asheville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/asheville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/asheville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/atlanta/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/atlanta/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/atlanta/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/atlanta/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/atlanta/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/atlanta/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/atlanta/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/atlanta/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/atlanta/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/atlanta/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/atlanta/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/atlanta/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/atlanta/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/atlanta/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/atlanta/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/atlanta/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/atlanta/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/atlanta/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/atlanta/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/atlanta/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/atlanta/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/atlanta/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/atlanta/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/atlanta/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/atlanta/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/atlanta/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/atlanta/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/atlanta/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/atlanta/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/atlanta/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/atlanta/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/atlanta/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/atlanta/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/atlanta/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/atlanta/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/atlanta/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/atlanta/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/atlanta/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/atlanta/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/atlanta/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/atlanta/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/atlanta/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/atlanta/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/atlanta/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/atlanta/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/atlanta/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/atlanta/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/atlanta/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/augusta/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/augusta/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/augusta/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/augusta/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/augusta/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/augusta/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/augusta/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/augusta/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/augusta/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/augusta/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/augusta/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/augusta/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/augusta/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/augusta/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/augusta/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/augusta/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/augusta/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/augusta/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/augusta/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/augusta/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/augusta/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/augusta/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/augusta/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/augusta/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/augusta/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/augusta/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/augusta/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/augusta/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/augusta/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/augusta/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/augusta/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/augusta/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/augusta/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/augusta/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/augusta/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/augusta/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/augusta/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/augusta/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/augusta/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/augusta/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/augusta/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/augusta/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/augusta/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/augusta/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/augusta/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/augusta/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/augusta/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/augusta/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/augusta/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/austin/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/austin/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/austin/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/austin/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/austin/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/austin/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/austin/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/austin/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/austin/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/austin/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/austin/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/austin/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/austin/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/austin/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/austin/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/austin/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/austin/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/austin/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/austin/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/austin/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/austin/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/austin/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/austin/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/austin/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/austin/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/austin/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/austin/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/austin/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/austin/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/austin/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/austin/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/austin/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/austin/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/austin/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/austin/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/austin/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/austin/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/austin/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/austin/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/austin/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/austin/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/austin/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/austin/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/austin/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/austin/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/austin/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/austin/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/austin/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/baltimore/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/baltimore/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/baltimore/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/baltimore/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/baltimore/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/baltimore/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/baltimore/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/baltimore/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/baltimore/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/baltimore/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/baltimore/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/baltimore/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/baltimore/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/baltimore/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/baltimore/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/baltimore/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/baltimore/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/baltimore/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/baltimore/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/baltimore/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/baltimore/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/baltimore/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/baltimore/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/baltimore/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/baltimore/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/baltimore/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/baltimore/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/baltimore/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/baltimore/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/baltimore/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/baltimore/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/baltimore/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/baltimore/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/baltimore/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/baltimore/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/baltimore/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/baltimore/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/baltimore/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/baltimore/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/baltimore/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/baltimore/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/boston/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/boston/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/boston/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/boston/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/boston/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/boston/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/boston/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/boston/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/boston/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/boston/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/boston/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/boston/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/boston/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/boston/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/boston/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/boston/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/boston/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/boston/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/boston/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/boston/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/boston/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/boston/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/boston/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/boston/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/boston/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/boston/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/boston/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/boston/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/boston/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/boston/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/boston/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/boston/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/boston/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/boston/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/boston/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/boston/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/boston/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/boston/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/boston/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/boston/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/boston/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/boston/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/boston/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/boston/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/boston/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/boston/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/boston/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/boston/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/boston/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/bridgewater/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/bridgewater/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/bridgewater/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/bridgewater/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/bridgewater/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/bridgewater/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/bridgewater/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/bridgewater/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/bridgewater/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/bridgewater/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/bridgewater/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/bridgewater/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/bridgewater/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/bridgewater/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/bridgewater/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/bridgewater/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/bridgewater/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/bridgewater/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/bridgewater/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/bridgewater/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/bridgewater/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/bridgewater/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/bridgewater/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/bridgewater/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/bridgewater/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/bridgewater/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/bridgewater/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/bridgewater/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/bridgewater/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/bridgewater/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/bridgewater/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/bridgewater/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/bridgewater/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/carmel-fishers/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/carmel-fishers/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/carmel-fishers/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/carmel-fishers/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/carmel-fishers/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/carmel-fishers/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/carmel-fishers/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/carmel-fishers/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/carmel-fishers/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/carmel-fishers/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/carmel-fishers/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/carmel-fishers/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/carmel-fishers/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/carmel-fishers/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/carmel-fishers/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/carmel-fishers/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/carmel-fishers/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/carmel-fishers/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/carmel-fishers/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/carmel-fishers/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/carmel-fishers/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/carmel-fishers/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/carmel-fishers/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/carmel-fishers/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/carmel-fishers/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/carmel-fishers/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/carmel-fishers/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/carmel-fishers/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/carmel-fishers/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/carmel-fishers/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/carmel-fishers/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/carmel-fishers/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/carmel-fishers/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/carmel-fishers/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/carmel-fishers/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/carmel-fishers/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/carmel-fishers/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/carmel-fishers/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/carmel-fishers/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/carmel-fishers/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/charleston/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/charleston/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/charleston/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/charleston/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/charleston/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/charleston/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/charleston/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/charleston/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/charleston/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/charleston/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/charleston/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/charleston/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/charleston/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/charleston/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/charleston/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/charleston/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/charleston/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/charleston/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/charleston/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/charleston/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/charleston/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/charleston/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/charleston/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/charleston/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/charleston/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/charleston/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/charleston/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/charleston/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/charleston/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/charleston/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/charleston/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/charleston/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/charleston/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/charleston/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/charleston/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/charleston/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/charleston/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/charleston/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/charleston/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/charleston/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/charleston/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/charleston/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/charleston/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/charleston/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/charleston/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/charleston/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/charleston/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/charleston/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/charleston/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/charlotte/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/charlotte/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/charlotte/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/charlotte/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/charlotte/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/charlotte/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/charlotte/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/charlotte/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/charlotte/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/charlotte/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/charlotte/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/charlotte/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/charlotte/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/charlotte/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/charlotte/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/charlotte/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/charlotte/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/charlotte/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/charlotte/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/charlotte/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/charlotte/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/charlotte/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/charlotte/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/charlotte/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/charlotte/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/charlotte/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/charlotte/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/charlotte/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/charlotte/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/charlotte/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/charlotte/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/charlotte/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/charlotte/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/charlotte/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/charlotte/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/charlotte/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/charlotte/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/charlotte/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/charlotte/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/charlotte/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/charlotte/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/charlotte/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/charlotte/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/charlotte/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/charlotte/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/charlotte/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/charlotte/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/charlotte/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/charlotte/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/chattanooga/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/chattanooga/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/chattanooga/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/chattanooga/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/chattanooga/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/chattanooga/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/chattanooga/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/chattanooga/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/chattanooga/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/chattanooga/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/chattanooga/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/chattanooga/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/chattanooga/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/chattanooga/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/chattanooga/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/chattanooga/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/chattanooga/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/chattanooga/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/chattanooga/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/chattanooga/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/chattanooga/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/chattanooga/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/chattanooga/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/chattanooga/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/chattanooga/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/chattanooga/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/chattanooga/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/chattanooga/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/chattanooga/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/chattanooga/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/chattanooga/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/chattanooga/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/chattanooga/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/chattanooga/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/chattanooga/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/chattanooga/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/chattanooga/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/chattanooga/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/chattanooga/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/chattanooga/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/chattanooga/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/chattanooga/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/chattanooga/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/chattanooga/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/chattanooga/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/chattanooga/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/chattanooga/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/chattanooga/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/chattanooga/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/chicago/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/chicago/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/chicago/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/chicago/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/chicago/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/chicago/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/chicago/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/chicago/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/chicago/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/chicago/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/chicago/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/chicago/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/chicago/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/chicago/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/chicago/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/chicago/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/chicago/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/chicago/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/chicago/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/chicago/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/chicago/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/chicago/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/chicago/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/chicago/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/chicago/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/chicago/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/chicago/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/chicago/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/chicago/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/chicago/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/chicago/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/chicago/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/chicago/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/chicago/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/chicago/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/chicago/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/chicago/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/chicago/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/chicago/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/chicago/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/chicago/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/chicago/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/chicago/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/chicago/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/chicago/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/chicago/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/chicago/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/chicago/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/chicago/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/cincinnati/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/cincinnati/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/cincinnati/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/cincinnati/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/cincinnati/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/cincinnati/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/cincinnati/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/cincinnati/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/cincinnati/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/cincinnati/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/cincinnati/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/cincinnati/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/cincinnati/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/cincinnati/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/cincinnati/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/cincinnati/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/cincinnati/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/cincinnati/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/cincinnati/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/cincinnati/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/cincinnati/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/cincinnati/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/cincinnati/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/cincinnati/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/cincinnati/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/cincinnati/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/cincinnati/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/cincinnati/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/cincinnati/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/cincinnati/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/cincinnati/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/cincinnati/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/cincinnati/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/cincinnati/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/cincinnati/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/cincinnati/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/cincinnati/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/cincinnati/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/cincinnati/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/cincinnati/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/cincinnati/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/cincinnati/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/cincinnati/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/cincinnati/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/cincinnati/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/cincinnati/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/cincinnati/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/cincinnati/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/clarksville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/clarksville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/clarksville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/clarksville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/clarksville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/clarksville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/clarksville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/clarksville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/clarksville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/clarksville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/clarksville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/clarksville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/clarksville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/clarksville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/clarksville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/clarksville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/clarksville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/clarksville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/clarksville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/clarksville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/clarksville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/clarksville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/clarksville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/clarksville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/clarksville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/clarksville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/clarksville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/clarksville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/clarksville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/clarksville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/clarksville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/clarksville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/clarksville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/clarksville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/clarksville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/clarksville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/clarksville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/clarksville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/clarksville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/clarksville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/clarksville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/clarksville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/clarksville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/clarksville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/clarksville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/clarksville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/clarksville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/clarksville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/clarksville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/cleveland/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/cleveland/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/cleveland/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/cleveland/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/cleveland/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/cleveland/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/cleveland/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/cleveland/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/cleveland/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/cleveland/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/cleveland/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/cleveland/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/cleveland/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/cleveland/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/cleveland/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/cleveland/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/cleveland/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/cleveland/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/cleveland/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/cleveland/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/cleveland/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/cleveland/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/cleveland/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/cleveland/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/cleveland/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/cleveland/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/cleveland/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/cleveland/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/cleveland/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/cleveland/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/cleveland/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/cleveland/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/cleveland/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/cleveland/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/cleveland/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/cleveland/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/cleveland/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/cleveland/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/cleveland/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/cleveland/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/cleveland/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/cleveland/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/cleveland/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/cleveland/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/cleveland/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/cleveland/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/cleveland/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/cleveland/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/columbia-sc/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/columbia-sc/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/columbia-sc/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/columbia-sc/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/columbia-sc/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/columbia-sc/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/columbia-sc/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/columbia-sc/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/columbia-sc/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/columbia-sc/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/columbia-sc/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/columbia-sc/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/columbia-sc/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/columbia-sc/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/columbia-sc/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/columbia-sc/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/columbia-sc/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/columbia-sc/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/columbia-sc/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/columbia-sc/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/columbia-sc/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/columbia-sc/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/columbia-sc/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/columbia-sc/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/columbia-sc/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/columbia-sc/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/columbia-sc/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/columbia-sc/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/columbia-sc/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/columbia-sc/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/columbia-sc/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/columbia-sc/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/columbia-sc/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/columbia-sc/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/columbia-sc/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/columbia-sc/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/columbia-sc/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/columbia-sc/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/columbia-sc/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/columbia-sc/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/columbia-sc/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/columbia-sc/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/columbia-sc/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/columbia-sc/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/columbia-sc/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/columbia-sc/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/columbia-sc/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/columbia-sc/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/columbia-sc/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/columbus/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/columbus/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/columbus/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/columbus/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/columbus/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/columbus/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/columbus/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/columbus/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/columbus/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/columbus/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/columbus/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/columbus/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/columbus/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/columbus/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/columbus/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/columbus/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/columbus/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/columbus/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/columbus/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/columbus/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/columbus/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/columbus/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/columbus/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/columbus/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/columbus/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/columbus/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/columbus/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/columbus/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/columbus/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/columbus/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/columbus/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/columbus/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/columbus/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/columbus/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/columbus/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/columbus/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/columbus/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/columbus/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/columbus/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/columbus/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/columbus/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/columbus/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/columbus/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/columbus/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/columbus/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/columbus/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/columbus/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/columbus/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/columbus/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/connecticut/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/connecticut/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/connecticut/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/connecticut/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/connecticut/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/connecticut/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/connecticut/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/connecticut/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/connecticut/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/connecticut/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/connecticut/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/connecticut/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/connecticut/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/connecticut/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/connecticut/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/connecticut/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/connecticut/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/connecticut/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/connecticut/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/connecticut/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/connecticut/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/connecticut/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/connecticut/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/connecticut/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/connecticut/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/connecticut/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/connecticut/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/connecticut/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/connecticut/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/connecticut/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/connecticut/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/connecticut/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/connecticut/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/connecticut/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/connecticut/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/connecticut/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/connecticut/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/connecticut/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/connecticut/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/connecticut/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/connecticut/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/connecticut/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/connecticut/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/connecticut/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/connecticut/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/connecticut/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/connecticut/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/connecticut/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/connecticut/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/corpus-christi/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/corpus-christi/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/corpus-christi/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/corpus-christi/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/corpus-christi/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/corpus-christi/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/corpus-christi/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/corpus-christi/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/corpus-christi/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/corpus-christi/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/corpus-christi/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/corpus-christi/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/corpus-christi/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/corpus-christi/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/corpus-christi/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/corpus-christi/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/corpus-christi/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/corpus-christi/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/corpus-christi/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/corpus-christi/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/corpus-christi/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/corpus-christi/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/corpus-christi/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/corpus-christi/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/corpus-christi/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/corpus-christi/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/corpus-christi/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/corpus-christi/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/corpus-christi/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/corpus-christi/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/corpus-christi/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/corpus-christi/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/corpus-christi/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/corpus-christi/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/corpus-christi/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/corpus-christi/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/corpus-christi/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/corpus-christi/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/corpus-christi/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/corpus-christi/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/dallas/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/dallas/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/dallas/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/dallas/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/dallas/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/dallas/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/dallas/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/dallas/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/dallas/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/dallas/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/dallas/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/dallas/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/dallas/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/dallas/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/dallas/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/dallas/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/dallas/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/dallas/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/dallas/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/dallas/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/dallas/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/dallas/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/dallas/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/dallas/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/dallas/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/dallas/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/dallas/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/dallas/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/dallas/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/dallas/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/dallas/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/dallas/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/dallas/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/dallas/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/dallas/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/dallas/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/dallas/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/dallas/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/dallas/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/dallas/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/dallas/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/dallas/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/dallas/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/dallas/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/dallas/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/dallas/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/dallas/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/dallas/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/dallas/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/davis-weber-county/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/davis-weber-county/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/davis-weber-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/davis-weber-county/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/davis-weber-county/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/davis-weber-county/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/davis-weber-county/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/davis-weber-county/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/davis-weber-county/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/davis-weber-county/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/davis-weber-county/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/davis-weber-county/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/davis-weber-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/davis-weber-county/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/davis-weber-county/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/davis-weber-county/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/davis-weber-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/davis-weber-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/davis-weber-county/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/davis-weber-county/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/davis-weber-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/davis-weber-county/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/davis-weber-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/davis-weber-county/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/davis-weber-county/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/davis-weber-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/davis-weber-county/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/davis-weber-county/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/davis-weber-county/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/davis-weber-county/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/denver/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/denver/blog?post=back-to-school-dogs' => '/blog',
        '/denver/blog?post=benefits-of-in-home-dog-training-local' => '/blog',
        '/denver/blog?post=best-cities-to-vacation-with-your-dog' => '/blog',
        '/denver/blog?post=best-dog-cotsumes-for-halloween-2022-near-you' => '/blog',
        '/denver/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/denver/blog?post=camping-with-your-canine-tips' => '/blog?post=camping-with-your-canine',
        '/denver/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/denver/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/denver/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/denver/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/denver/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/denver/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/denver/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/denver/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/denver/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/denver/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/denver/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/denver/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/denver/blog?post=ease-your-dogs-separation-anxiety-when-you-travel' => '/blog',
        '/denver/blog?post=ensuring-a-stress-free-holiday-season-for-your-dog-near-you' => '/blog',
        '/denver/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/denver/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/denver/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/denver/blog?post=gifts-for-your-dog' => '/blog',
        '/denver/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/denver/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/denver/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/denver/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/denver/blog?post=how-service-dogs-improve-the-lives-of-children-with-autism' => '/blog',
        '/denver/blog?post=how-to-choose-the-best-dog-breed-for-your-needs-and-lifestyle' => '/blog',
        '/denver/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/denver/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/denver/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/denver/blog?post=how-to-keep-your-dog-warm-outside-during-winter' => '/blog?post=keep-your-dog-warm-outside-during-winter',
        '/denver/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/denver/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/denver/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/denver/blog?post=how-to-train-your-dog-for-holiday-visitors' => '/blog?post=training-your-dog-for-holiday-visitors',
        '/denver/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/denver/blog?post=ideas-get-dog-active-spring' => '/blog',
        '/denver/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/denver/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/denver/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/denver/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/denver/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/denver/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/denver/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/denver/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/denver/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/denver/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/denver/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/denver/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/denver/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/denver/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/denver/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/denver/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/denver/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/denver/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/denver/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/denver/blog?post=train-your-puppy-to-be-service-dog-near-you' => '/blog',
        '/denver/blog?post=training-a-bad-dog-real-solutions-for-behavior-struggles' => '/blog',
        '/denver/blog?post=ways-to-celebrate-valentines-day-with-dogs' => '/blog',
        '/denver/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/denver/blog?post=why-goldendoodles-make-great-service-dogs' => '/blog',
        '/denver/blog?post=why-in-home-dog-trainers-near-you' => '/blog',
        '/denver/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/denver/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/denver/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/des-moines/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/des-moines/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/des-moines/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/des-moines/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/des-moines/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/des-moines/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/des-moines/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/des-moines/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/des-moines/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/des-moines/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/des-moines/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/des-moines/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/des-moines/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/des-moines/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/des-moines/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/des-moines/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/des-moines/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/des-moines/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/des-moines/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/des-moines/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/des-moines/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/des-moines/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/des-moines/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/des-moines/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/des-moines/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/des-moines/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/des-moines/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/des-moines/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/des-moines/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/des-moines/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/des-moines/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/des-moines/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/des-moines/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/des-moines/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/des-moines/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/des-moines/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/des-moines/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/des-moines/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/des-moines/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/des-moines/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/durham/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/durham/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/durham/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/durham/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/durham/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/durham/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/durham/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/durham/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/durham/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/durham/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/durham/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/durham/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/durham/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/durham/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/durham/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/durham/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/durham/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/durham/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/durham/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/durham/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/durham/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/durham/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/durham/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/durham/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/durham/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/durham/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/durham/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/durham/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/durham/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/durham/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/fitchburg/blog?post=understanding-reactivity-vs-aggression' => '/',
        '/fort-lauderdale/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/fort-lauderdale/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/fort-lauderdale/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/fort-lauderdale/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/fort-lauderdale/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/fort-lauderdale/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/fort-lauderdale/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/fort-lauderdale/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/fort-lauderdale/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/fort-lauderdale/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/fort-lauderdale/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/fort-lauderdale/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/fort-lauderdale/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/fort-lauderdale/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/fort-lauderdale/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/fort-lauderdale/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/fort-lauderdale/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/fort-lauderdale/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/fort-lauderdale/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/fort-lauderdale/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/fort-lauderdale/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/fort-lauderdale/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/fort-lauderdale/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/fort-lauderdale/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/fort-lauderdale/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/fort-lauderdale/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/fort-lauderdale/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/fort-lauderdale/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/fort-lauderdale/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/fort-lauderdale/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/fort-lauderdale/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/fort-wayne/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/fort-wayne/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/fort-wayne/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/fort-wayne/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/fort-wayne/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/fort-wayne/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/fort-wayne/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/fort-wayne/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/fort-wayne/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/fort-wayne/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/fort-wayne/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/fort-wayne/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/fort-wayne/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/fort-wayne/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/fort-wayne/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/fort-wayne/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/fort-wayne/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/fort-wayne/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/fort-wayne/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/fort-wayne/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/fort-wayne/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/fort-wayne/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/fort-wayne/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/fort-wayne/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/fort-wayne/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/fort-wayne/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/fort-wayne/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/fort-wayne/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/fort-wayne/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/fort-wayne/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/fort-wayne/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/fort-wayne/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/fort-wayne/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/fort-wayne/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/fort-wayne/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/fort-wayne/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/fort-wayne/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/fort-wayne/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/fort-wayne/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/fort-worth/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/fort-worth/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/fort-worth/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/fort-worth/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/fort-worth/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/fort-worth/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/fort-worth/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/fort-worth/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/fort-worth/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/fort-worth/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/fort-worth/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/fort-worth/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/fort-worth/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/fort-worth/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/fort-worth/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/fort-worth/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/fort-worth/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/fort-worth/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/fort-worth/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/fort-worth/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/fort-worth/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/fort-worth/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/fort-worth/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/fort-worth/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/fort-worth/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/fort-worth/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/fort-worth/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/fort-worth/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/fort-worth/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/fort-worth/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/fort-worth/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/fort-worth/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/fort-worth/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/fort-worth/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/fort-worth/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/fort-worth/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/fort-worth/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/fort-worth/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/fort-worth/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/fort-worth/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/franchise/blog?post=2022-dog-training-industry' => '/',
        '/franchise/blog?post=first-responders-in-the-dog-training-franchise' => '/',
        '/franchise/research/blog?post=2022-dog-training-industry' => '/',
        '/frisco/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/frisco/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/frisco/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/frisco/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/frisco/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/frisco/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/frisco/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/frisco/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/frisco/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/frisco/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/frisco/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/frisco/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/frisco/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/frisco/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/frisco/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/frisco/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/frisco/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/frisco/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/frisco/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/frisco/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/frisco/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/frisco/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/frisco/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/frisco/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/frisco/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/frisco/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/frisco/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/frisco/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/frisco/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/frisco/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/frisco/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/frisco/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/frisco/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/frisco/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/frisco/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/frisco/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/frisco/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/frisco/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/frisco/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/frisco/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/frisco/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/frisco/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/frisco/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/frisco/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/frisco/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/frisco/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/frisco/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/frisco/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/frisco/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/gilbert/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/gilbert/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/gilbert/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/gilbert/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/gilbert/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/gilbert/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/gilbert/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/gilbert/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/gilbert/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/gilbert/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/gilbert/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/gilbert/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/gilbert/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/gilbert/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/gilbert/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/gilbert/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/gilbert/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/gilbert/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/gilbert/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/gilbert/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/gilbert/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/gilbert/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/gilbert/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/gilbert/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/gilbert/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/gilbert/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/gilbert/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/gilbert/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/gilbert/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/gilbert/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/gilbert/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/gilbert/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/gilbert/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/gilbert/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/gilbert/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/gilbert/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/gilbert/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/gilbert/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/gilbert/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/gilbert/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/gilbert/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/gilbert/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/gilbert/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/gilbert/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/gilbert/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/gilbert/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/gilbert/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/gilbert/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/gilbert/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/gilbert/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/gilbert/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/grand-rapids/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/grand-rapids/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/grand-rapids/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/grand-rapids/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/grand-rapids/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/grand-rapids/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/grand-rapids/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/grand-rapids/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/grand-rapids/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/grand-rapids/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/grand-rapids/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/grand-rapids/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/grand-rapids/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/grand-rapids/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/grand-rapids/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/grand-rapids/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/grand-rapids/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/grand-rapids/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/grand-rapids/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/grand-rapids/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/grand-rapids/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/grand-rapids/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/grand-rapids/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/grand-rapids/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/grand-rapids/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/grand-rapids/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/grand-rapids/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/grand-rapids/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/grand-rapids/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/grand-rapids/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/grand-rapids/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/grand-rapids/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/grand-rapids/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/grand-rapids/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/grand-rapids/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/grand-rapids/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/grand-rapids/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/grand-rapids/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/grand-rapids/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/grand-rapids/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/green-bay/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/green-bay/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/green-bay/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/green-bay/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/green-bay/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/green-bay/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/green-bay/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/green-bay/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/green-bay/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/green-bay/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/green-bay/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/green-bay/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/green-bay/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/green-bay/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/green-bay/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/green-bay/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/green-bay/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/green-bay/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/green-bay/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/green-bay/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/green-bay/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/green-bay/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/green-bay/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/green-bay/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/green-bay/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/green-bay/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/green-bay/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/green-bay/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/green-bay/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/green-bay/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/greenville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/greenville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/greenville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/greenville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/greenville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/greenville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/greenville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/greenville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/greenville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/greenville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/greenville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/greenville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/greenville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/greenville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/greenville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/greenville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/greenville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/greenville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/greenville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/greenville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/greenville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/greenville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/greenville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/greenville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/greenville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/greenville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/greenville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/greenville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/greenville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/greenville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/greenville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/greenville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/greenville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/greenville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/greenville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/greenville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/greenville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/greenville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/greenville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/greenville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/greenville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/greenville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/greenville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/greenville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/greenville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/greenville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/greenville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/greenville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/greenville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/henderson/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/henderson/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/henderson/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/henderson/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/henderson/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/henderson/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/henderson/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/henderson/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/henderson/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/henderson/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/henderson/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/henderson/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/henderson/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/henderson/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/henderson/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/henderson/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/henderson/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/henderson/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/henderson/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/henderson/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/henderson/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/henderson/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/henderson/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/henderson/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/henderson/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/henderson/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/henderson/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/henderson/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/henderson/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/henderson/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/henderson/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/henderson/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/henderson/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/henderson/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/henderson/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/henderson/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/henderson/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/henderson/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/henderson/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/henderson/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/henderson/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/henderson/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/henderson/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/henderson/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/henderson/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/henderson/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/henderson/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/henderson/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/henderson/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/hendersonville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/hendersonville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/hendersonville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/hendersonville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/hendersonville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/hendersonville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/hendersonville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/hendersonville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/hendersonville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/hendersonville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/hendersonville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/hendersonville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/hendersonville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/hendersonville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/hendersonville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/hendersonville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/hendersonville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/hendersonville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/hendersonville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/hendersonville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/hendersonville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/hendersonville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/hendersonville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/hendersonville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/hendersonville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/hendersonville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/hendersonville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/hendersonville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/hendersonville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/hendersonville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/hendersonville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/hendersonville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/hendersonville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/hendersonville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/hendersonville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/hendersonville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/hendersonville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/hendersonville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/hendersonville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/houston/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/houston/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/houston/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/houston/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/houston/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/houston/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/houston/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/houston/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/houston/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/houston/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/houston/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/houston/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/houston/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/houston/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/houston/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/houston/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/houston/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/houston/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/houston/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/houston/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/houston/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/houston/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/houston/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/houston/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/houston/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/houston/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/houston/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/houston/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/houston/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/houston/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/houston/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/houston/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/houston/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/houston/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/houston/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/houston/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/houston/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/houston/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/houston/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/houston/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/houston/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/houston/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/houston/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/houston/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/houston/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/houston/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/houston/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/houston/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/houston/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/howard-county/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/howard-county/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/howard-county/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/howard-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/howard-county/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/howard-county/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/howard-county/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/howard-county/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/howard-county/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/howard-county/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/howard-county/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/howard-county/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/howard-county/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/howard-county/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/howard-county/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/howard-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/howard-county/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/howard-county/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/howard-county/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/howard-county/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/howard-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/howard-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/howard-county/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/howard-county/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/howard-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/howard-county/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/howard-county/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/howard-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/howard-county/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/howard-county/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/howard-county/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/howard-county/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/howard-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/howard-county/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/howard-county/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/howard-county/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/howard-county/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/howard-county/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/howard-county/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/huntsville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/huntsville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/huntsville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/huntsville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/huntsville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/huntsville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/huntsville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/huntsville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/huntsville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/huntsville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/huntsville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/huntsville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/huntsville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/huntsville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/huntsville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/huntsville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/huntsville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/huntsville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/huntsville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/huntsville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/huntsville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/huntsville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/huntsville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/huntsville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/huntsville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/huntsville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/huntsville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/huntsville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/huntsville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/huntsville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/huntsville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/huntsville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/huntsville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/huntsville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/huntsville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/huntsville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/huntsville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/huntsville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/huntsville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/huntsville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/huntsville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/huntsville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/huntsville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/huntsville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/huntsville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/huntsville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/huntsville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/huntsville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/huntsville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/indianapolis/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/indianapolis/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/indianapolis/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/indianapolis/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/indianapolis/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/indianapolis/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/indianapolis/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/indianapolis/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/indianapolis/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/indianapolis/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/indianapolis/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/indianapolis/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/indianapolis/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/indianapolis/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/indianapolis/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/indianapolis/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/indianapolis/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/indianapolis/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/indianapolis/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/indianapolis/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/indianapolis/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/indianapolis/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/indianapolis/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/indianapolis/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/indianapolis/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/indianapolis/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/indianapolis/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/indianapolis/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/indianapolis/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/indianapolis/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/indianapolis/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/indianapolis/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/indianapolis/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/indianapolis/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/indianapolis/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/indianapolis/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/indianapolis/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/indianapolis/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/indianapolis/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/indianapolis/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/indianapolis/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/indianapolis/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/indianapolis/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/indianapolis/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/indianapolis/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/indianapolis/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/indianapolis/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/indianapolis/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/indianapolis/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/jacksonville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/jacksonville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/jacksonville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/jacksonville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/jacksonville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/jacksonville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/jacksonville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/jacksonville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/jacksonville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/jacksonville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/jacksonville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/jacksonville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/jacksonville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/jacksonville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/jacksonville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/jacksonville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/jacksonville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/jacksonville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/jacksonville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/jacksonville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/jacksonville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/jacksonville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/jacksonville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/jacksonville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/jacksonville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/jacksonville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/jacksonville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/jacksonville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/jacksonville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/jacksonville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/jacksonville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/jacksonville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/jacksonville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/jacksonville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/jacksonville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/jacksonville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/jacksonville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/jacksonville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/jacksonville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/kansas-city/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/kansas-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/kansas-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/kansas-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/kansas-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/kansas-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/kansas-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/kansas-city/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/kansas-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/kansas-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/kansas-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/kansas-city/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/kansas-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/kansas-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/kansas-city/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/kansas-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/kansas-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/kansas-city/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/kansas-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/kansas-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/kansas-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/kansas-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/kansas-city/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/kansas-city/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/kansas-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/kansas-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/kansas-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/kansas-city/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/kansas-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/kansas-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/kansas-city/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/kansas-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/kansas-city/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/kansas-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/kansas-city/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/kansas-city/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/kansas-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/kansas-city/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/kansas-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/kansas-city/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/kansas-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/katy/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/katy/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/katy/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/katy/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/katy/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/katy/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/katy/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/katy/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/katy/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/katy/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/katy/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/katy/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/katy/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/katy/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/katy/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/katy/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/katy/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/katy/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/katy/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/katy/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/katy/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/katy/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/katy/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/katy/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/katy/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/katy/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/katy/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/katy/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/katy/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/katy/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/katy/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/katy/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/katy/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/katy/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/katy/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/katy/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/katy/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/katy/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/katy/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/katy/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/katy/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/katy/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/katy/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/katy/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/katy/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/katy/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/katy/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/katy/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/katy/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/katy/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/katy/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/kenosha/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/kenosha/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/kenosha/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/kenosha/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/kenosha/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/kenosha/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/kenosha/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/kenosha/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/kenosha/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/kenosha/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/kenosha/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/kenosha/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/kenosha/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/kenosha/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/kenosha/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/kenosha/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/kenosha/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/kenosha/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/kenosha/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/kenosha/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/kenosha/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/kenosha/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/kenosha/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/kenosha/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/kenosha/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/kenosha/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/kenosha/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/kenosha/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/kenosha/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/kenosha/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/kenosha/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/kenosha/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/kenosha/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/kenosha/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/kenosha/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/kenosha/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/kenosha/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/kenosha/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/kenosha/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/kenosha/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/kentuckiana/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/kentuckiana/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/kentuckiana/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/kentuckiana/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/kentuckiana/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/kentuckiana/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/kentuckiana/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/kentuckiana/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/kentuckiana/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/kentuckiana/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/kentuckiana/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/kentuckiana/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/kentuckiana/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/kentuckiana/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/kentuckiana/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/kentuckiana/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/kentuckiana/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/kentuckiana/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/kentuckiana/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/kentuckiana/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/kentuckiana/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/kentuckiana/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/kentuckiana/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/kentuckiana/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/kentuckiana/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/kentuckiana/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/kentuckiana/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/kentuckiana/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/kentuckiana/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/kentuckiana/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/kentuckiana/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/kentuckiana/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/kentuckiana/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/kentuckiana/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/kentuckiana/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/kentuckiana/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/kentuckiana/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/kentuckiana/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/kentuckiana/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/kentuckiana/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/kentuckiana/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/kentuckiana/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/kentuckiana/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/kentuckiana/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/kentuckiana/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/kentuckiana/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/kentuckiana/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/kentuckiana/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/kentuckiana/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/kentuckiana/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/kentuckiana/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/knoxville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/knoxville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/knoxville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/knoxville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/knoxville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/knoxville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/knoxville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/knoxville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/knoxville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/knoxville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/knoxville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/knoxville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/knoxville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/knoxville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/knoxville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/knoxville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/knoxville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/knoxville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/knoxville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/knoxville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/knoxville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/knoxville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/knoxville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/knoxville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/knoxville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/knoxville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/knoxville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/knoxville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/knoxville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/knoxville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/knoxville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/knoxville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/knoxville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/knoxville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/knoxville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/knoxville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/knoxville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/knoxville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/knoxville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/knoxville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/knoxville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/knoxville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/knoxville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/knoxville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/knoxville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/knoxville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/knoxville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/knoxville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/knoxville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/lancaster/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/lancaster/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/lancaster/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/lancaster/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/lancaster/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/lancaster/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/lancaster/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/lancaster/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/lancaster/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/lancaster/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/lancaster/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/lancaster/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/lancaster/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/lancaster/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/lancaster/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/lancaster/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/lancaster/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/lancaster/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/lancaster/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/lancaster/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/lancaster/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/lancaster/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/lancaster/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/lancaster/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/lancaster/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/lancaster/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/lancaster/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/lancaster/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/lancaster/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/lancaster/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/lancaster/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/lancaster/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/lancaster/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/lancaster/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/lancaster/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/lancaster/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/lancaster/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/lancaster/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/lancaster/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/lancaster/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/lancaster/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/lancaster/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/lancaster/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/lancaster/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/lancaster/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/lancaster/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/lancaster/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/lancaster/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/lancaster/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/las-vegas/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/las-vegas/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/las-vegas/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/las-vegas/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/las-vegas/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/las-vegas/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/las-vegas/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/las-vegas/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/las-vegas/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/las-vegas/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/las-vegas/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/las-vegas/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/las-vegas/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/las-vegas/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/las-vegas/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/las-vegas/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/las-vegas/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/las-vegas/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/las-vegas/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/las-vegas/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/las-vegas/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/las-vegas/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/las-vegas/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/las-vegas/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/las-vegas/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/las-vegas/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/las-vegas/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/las-vegas/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/las-vegas/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/las-vegas/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/las-vegas/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/las-vegas/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/las-vegas/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/las-vegas/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/las-vegas/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/las-vegas/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/lexington/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/lexington/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/lexington/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/lexington/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/lexington/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/lexington/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/lexington/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/lexington/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/lexington/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/lexington/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/lexington/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/lexington/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/lexington/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/lexington/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/lexington/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/lexington/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/lexington/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/lexington/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/lexington/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/lexington/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/lexington/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/lexington/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/lexington/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/lexington/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/lexington/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/lexington/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/lexington/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/lexington/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/lexington/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/lexington/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/lexington/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/lexington/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/lexington/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/lexington/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/lexington/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/lexington/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/lexington/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/lexington/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/lexington/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/lexington/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/lexington/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/lexington/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/lexington/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/lexington/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/lexington/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/lexington/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/lexington/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/lexington/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/lexington/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/little-rock/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/little-rock/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/little-rock/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/little-rock/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/little-rock/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/little-rock/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/little-rock/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/little-rock/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/little-rock/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/little-rock/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/little-rock/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/little-rock/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/little-rock/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/little-rock/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/little-rock/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/little-rock/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/little-rock/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/little-rock/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/little-rock/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/little-rock/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/little-rock/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/little-rock/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/los-angeles/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/los-angeles/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/los-angeles/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/los-angeles/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/los-angeles/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/los-angeles/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/los-angeles/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/los-angeles/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/los-angeles/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/los-angeles/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/los-angeles/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/los-angeles/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/los-angeles/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/los-angeles/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/los-angeles/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/los-angeles/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/los-angeles/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/los-angeles/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/los-angeles/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/los-angeles/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/los-angeles/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/los-angeles/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/los-angeles/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/los-angeles/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/los-angeles/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/los-angeles/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/los-angeles/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/los-angeles/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/los-angeles/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/los-angeles/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/los-angeles/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/los-angeles/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/los-angeles/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/los-angeles/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/los-angeles/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/los-angeles/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/los-angeles/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/los-angeles/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/los-angeles/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/los-angeles/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/louisville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/louisville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/louisville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/louisville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/louisville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/louisville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/louisville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/louisville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/louisville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/louisville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/louisville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/louisville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/louisville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/louisville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/louisville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/louisville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/louisville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/louisville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/louisville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/louisville/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/louisville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/louisville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/louisville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/louisville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/louisville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/louisville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/louisville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/louisville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/louisville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/louisville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/louisville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/louisville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/louisville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/louisville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/louisville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/louisville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/louisville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/louisville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/louisville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/louisville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/louisville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/louisville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/louisville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/louisville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/louisville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/louisville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/louisville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/louisville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/louisville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/lowell/blog?post=understanding-reactivity-vs-aggression' => '/',
        '/madison/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/madison/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/madison/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/madison/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/madison/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/madison/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/madison/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/madison/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/madison/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/madison/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/madison/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/madison/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/madison/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/madison/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/madison/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/madison/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/madison/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/madison/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/madison/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/madison/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/madison/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/madison/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/madison/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/madison/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/madison/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/madison/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/madison/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/madison/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/madison/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/madison/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/madison/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/madison/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/madison/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/madison/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/madison/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/madison/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/madison/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/madison/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/madison/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/madison/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/madison/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/madison/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/madison/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/madison/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/madison/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/madison/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/madison/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/madison/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/madison/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/manchester/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/manchester/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/manchester/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/manchester/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/manchester/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/manchester/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/manchester/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/manchester/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/manchester/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/manchester/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/manchester/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/manchester/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/manchester/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/manchester/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/manchester/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/manchester/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/manchester/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/manchester/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/manchester/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/manchester/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/manchester/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/manchester/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/manchester/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/manchester/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/manchester/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/manchester/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/manchester/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/manchester/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/manchester/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/manchester/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/manchester/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/manchester/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/manchester/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/manchester/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/manchester/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/manchester/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/manchester/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/manchester/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/manchester/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/manchester/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/manchester/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/manchester/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/manchester/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/manchester/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/mesa/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/mesa/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/mesa/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/mesa/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/mesa/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/mesa/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/mesa/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/mesa/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/mesa/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/mesa/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/mesa/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/mesa/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/mesa/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/mesa/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/mesa/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/mesa/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/mesa/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/mesa/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/mesa/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/mesa/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/mesa/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/mesa/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/mesa/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/mesa/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/mesa/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/mesa/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/mesa/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/mesa/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/mesa/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/mesa/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/mesa/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/mesa/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/mesa/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/mesa/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/mesa/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/mesa/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/mesa/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/mesa/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/mesa/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/mesa/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/mesa/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/mesa/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/mesa/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/mesa/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/mesa/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/mesa/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/mesa/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/mesa/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/mesa/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/mesa/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/mesa/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/metro-detroit/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/metro-detroit/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/metro-detroit/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/metro-detroit/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/metro-detroit/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/metro-detroit/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/metro-detroit/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/metro-detroit/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/metro-detroit/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/metro-detroit/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/metro-detroit/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/metro-detroit/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/metro-detroit/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/metro-detroit/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/metro-detroit/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/metro-detroit/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/metro-detroit/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/metro-detroit/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/metro-detroit/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/metro-detroit/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/metro-detroit/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/metro-detroit/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/metro-detroit/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/metro-detroit/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/metro-detroit/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/metro-detroit/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/metro-detroit/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/metro-detroit/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/metro-detroit/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/metro-detroit/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/metro-detroit/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/metro-detroit/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/metro-detroit/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/metro-detroit/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/metro-detroit/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/metro-detroit/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/metro-detroit/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/metro-detroit/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/metro-detroit/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/mid-oregon/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/mid-oregon/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/mid-oregon/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/mid-oregon/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/mid-oregon/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/mid-oregon/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/mid-oregon/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/mid-oregon/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/mid-oregon/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/mid-oregon/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/mid-oregon/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/mid-oregon/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/mid-oregon/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/mid-oregon/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/mid-oregon/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/mid-oregon/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/mid-oregon/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/mid-oregon/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/mid-oregon/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/mid-oregon/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/mid-oregon/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/mid-oregon/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/mid-oregon/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/mid-oregon/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/mid-oregon/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/mid-oregon/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/mid-oregon/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/mid-oregon/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/mid-oregon/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/mid-oregon/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/mid-oregon/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/mid-oregon/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/mid-oregon/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/mid-oregon/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/mid-oregon/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/mid-oregon/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/mid-oregon/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/mid-oregon/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/mid-oregon/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/mid-oregon/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/mid-oregon/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/mid-oregon/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/mid-oregon/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/mid-oregon/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/mid-oregon/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/mid-oregon/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/mid-oregon/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/mid-oregon/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/mid-oregon/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/milwaukee/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/milwaukee/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/milwaukee/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/milwaukee/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/milwaukee/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/milwaukee/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/milwaukee/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/milwaukee/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/milwaukee/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/milwaukee/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/milwaukee/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/milwaukee/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/milwaukee/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/milwaukee/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/milwaukee/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/milwaukee/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/milwaukee/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/milwaukee/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/milwaukee/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/milwaukee/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/milwaukee/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/milwaukee/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/milwaukee/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/milwaukee/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/milwaukee/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/milwaukee/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/milwaukee/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/milwaukee/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/milwaukee/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/milwaukee/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/milwaukee/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/milwaukee/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/milwaukee/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/milwaukee/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/milwaukee/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/milwaukee/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/milwaukee/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/milwaukee/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/milwaukee/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/milwaukee/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/milwaukee/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/milwaukee/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/milwaukee/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/milwaukee/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/milwaukee/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/milwaukee/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/milwaukee/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/milwaukee/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/milwaukee/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/minneapolis/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/minneapolis/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/minneapolis/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/minneapolis/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/minneapolis/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/minneapolis/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/minneapolis/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/minneapolis/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/minneapolis/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/minneapolis/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/minneapolis/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/minneapolis/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/minneapolis/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/minneapolis/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/minneapolis/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/minneapolis/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/minneapolis/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/minneapolis/blog?post=how-to-keep-your-dog-warm-outside-during-winter' => '/blog?post=keep-your-dog-warm-outside-during-winter',
        '/minneapolis/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/minneapolis/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/minneapolis/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/minneapolis/blog?post=how-to-train-your-dog-for-holiday-visitors' => '/blog?post=training-your-dog-for-holiday-visitors',
        '/minneapolis/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/minneapolis/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/minneapolis/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/minneapolis/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/minneapolis/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/minneapolis/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/minneapolis/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/minneapolis/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/minneapolis/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/minneapolis/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/minneapolis/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/minneapolis/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/minneapolis/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/minneapolis/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/minneapolis/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/minneapolis/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/minneapolis/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/minneapolis/blog?post=why-are-labrador-retrievers-good-service-dogs' => '/blog?post=why-goldendoodles-make-great-service-dog',
        '/minneapolis/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/minneapolis/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/minneapolis/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/montgomery-county/blog?post=after-christmas-puppy-training' => '/blog',
        '/montgomery-county/blog?post=back-to-school-dogs' => '/blog',
        '/montgomery-county/blog?post=benefits-of-in-home-dog-training-local' => '/blog',
        '/montgomery-county/blog?post=best-cities-to-vacation-with-your-dog' => '/blog',
        '/montgomery-county/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/montgomery-county/blog?post=camping-with-your-canine-tips' => '/blog',
        '/montgomery-county/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/montgomery-county/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/montgomery-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/montgomery-county/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/montgomery-county/blog?post=diabetes-dogs' => '/blog',
        '/montgomery-county/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/montgomery-county/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/montgomery-county/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/montgomery-county/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/montgomery-county/blog?post=dog-leash-laws' => '/blog',
        '/montgomery-county/blog?post=dog-sitting-or-boarding' => '/blog',
        '/montgomery-county/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/montgomery-county/blog?post=ease-your-dogs-separation-anxiety-when-you-travel' => '/blog',
        '/montgomery-county/blog?post=ensuring-a-stress-free-holiday-season-for-your-dog-near-you' => '/blog',
        '/montgomery-county/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/montgomery-county/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/montgomery-county/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/montgomery-county/blog?post=gifts-for-your-dog' => '/blog',
        '/montgomery-county/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/montgomery-county/blog?post=harness-or-collar-training' => '/blog',
        '/montgomery-county/blog?post=helping-dog-lose-winter-weight' => '/blog',
        '/montgomery-county/blog?post=homemade-dog-treats' => '/blog',
        '/montgomery-county/blog?post=how-service-dogs-improve-the-lives-of-children-with-autism' => '/blog',
        '/montgomery-county/blog?post=how-to-choose-the-best-dog-breed-for-your-needs-and-lifestyle' => '/blog',
        '/montgomery-county/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/montgomery-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/montgomery-county/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/montgomery-county/blog?post=how-to-keep-your-dog-warm-outside-during-winter' => '/blog?post=keep-your-dog-warm-outside-during-winter',
        '/montgomery-county/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/montgomery-county/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/montgomery-county/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/montgomery-county/blog?post=how-to-train-your-dog-for-holiday-visitors' => '/blog?post=training-your-dog-for-holiday-visitors',
        '/montgomery-county/blog?post=how-to-travel-with-your-dog' => '/blog',
        '/montgomery-county/blog?post=ideas-get-dog-active-spring' => '/blog',
        '/montgomery-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/montgomery-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/montgomery-county/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/montgomery-county/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/montgomery-county/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/montgomery-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/montgomery-county/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/montgomery-county/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/montgomery-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/montgomery-county/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/montgomery-county/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/montgomery-county/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/montgomery-county/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog',
        '/montgomery-county/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/montgomery-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/montgomery-county/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/montgomery-county/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/montgomery-county/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/montgomery-county/blog?post=thanksgiving-treats-for-your-dog' => '/blog',
        '/montgomery-county/blog?post=train-your-puppy-to-be-service-dog-near-you' => '/blog',
        '/montgomery-county/blog?post=training-a-bad-dog-real-solutions-for-behavior-struggles' => '/blog',
        '/montgomery-county/blog?post=ways-to-celebrate-valentines-day-with-dogs' => '/blog',
        '/montgomery-county/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/montgomery-county/blog?post=why-goldendoodles-make-great-service-dogs' => '/blog',
        '/montgomery-county/blog?post=why-in-home-dog-trainers-near-you' => '/blog',
        '/montgomery-county/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/montgomery-county/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/montgomery-county/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/murfreesboro/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=spring-activities-with-your-dog',
        '/murfreesboro/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/murfreesboro/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/murfreesboro/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/murfreesboro/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/murfreesboro/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/murfreesboro/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/murfreesboro/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/murfreesboro/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/murfreesboro/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/murfreesboro/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/murfreesboro/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/murfreesboro/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/murfreesboro/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/murfreesboro/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/murfreesboro/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/murfreesboro/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/murfreesboro/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/murfreesboro/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/murfreesboro/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/murfreesboro/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/murfreesboro/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/murfreesboro/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/murfreesboro/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/murfreesboro/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/murfreesboro/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/murfreesboro/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/murfreesboro/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/murfreesboro/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/murfreesboro/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/murfreesboro/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/murfreesboro/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=spring-activities-with-your-dog',
        '/murfreesboro/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/naperville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/naperville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/naperville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/naperville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/naperville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/naperville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/naperville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/naperville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/naperville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/naperville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/naperville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/naperville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/naperville/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/naperville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/naperville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/naperville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/naperville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/naperville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/naperville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/naperville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/naperville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/naperville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/naperville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/naperville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/naperville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/naperville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/naperville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/naperville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/naperville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/naperville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/naperville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/naperville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/naperville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/naperville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/naperville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/naperville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/naperville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/naperville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/naperville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/naperville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/naperville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/naperville/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/naperville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/naperville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/naperville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/naperville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/naperville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/naperville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/naperville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/nashville/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/nashville/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/nashville/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/nashville/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/nashville/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/nashville/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/nashville/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/nashville/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/nashville/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/nashville/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/nashville/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/nashville/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/nashville/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/nashville/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/nashville/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/nashville/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/nashville/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/nashville/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/nashville/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/nashville/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/nashville/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/nashville/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/nashville/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/nashville/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/nashville/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/nashville/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/nashville/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/nashville/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/nashville/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/nashville/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/nashville/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/nashville/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/nashville/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/nashville/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/nashville/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/nashville/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/nashville/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/nashville/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/nashville/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/nashville/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/nashville/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/nashville/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/nashville/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/nashville/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/nashville/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/nashville/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/nashville/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/nashville/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/north-shore/blog?post=maynard-dog-training' => '/',
        '/oklahoma-city/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/oklahoma-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/oklahoma-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/oklahoma-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/oklahoma-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/oklahoma-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/oklahoma-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/oklahoma-city/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/oklahoma-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/oklahoma-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/oklahoma-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/oklahoma-city/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/oklahoma-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/oklahoma-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/oklahoma-city/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/oklahoma-city/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/oklahoma-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/oklahoma-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/oklahoma-city/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/oklahoma-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/oklahoma-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/oklahoma-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/oklahoma-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/oklahoma-city/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/oklahoma-city/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/oklahoma-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/oklahoma-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/oklahoma-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/oklahoma-city/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/oklahoma-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/oklahoma-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/oklahoma-city/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/oklahoma-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/oklahoma-city/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/oklahoma-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/oklahoma-city/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/oklahoma-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/oklahoma-city/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/oklahoma-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/oklahoma-city/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/oklahoma-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/omaha/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/omaha/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/omaha/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/omaha/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/omaha/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/omaha/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/omaha/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/omaha/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/omaha/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/omaha/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/omaha/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/omaha/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/omaha/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/omaha/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/omaha/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/omaha/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/omaha/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/omaha/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/omaha/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/omaha/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/omaha/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/omaha/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/omaha/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/omaha/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/omaha/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/omaha/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/omaha/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/omaha/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/omaha/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/omaha/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/omaha/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/omaha/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/omaha/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/omaha/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/omaha/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/omaha/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/omaha/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/omaha/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/omaha/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/omaha/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/omaha/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/omaha/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/omaha/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/omaha/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/omaha/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/omaha/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/omaha/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/omaha/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/orlando/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/orlando/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/orlando/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/orlando/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/orlando/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/orlando/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/orlando/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/orlando/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/orlando/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/orlando/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/orlando/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/orlando/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/orlando/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/orlando/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/orlando/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/orlando/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/orlando/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/orlando/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/orlando/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/orlando/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/orlando/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/orlando/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/orlando/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/orlando/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/orlando/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/orlando/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/orlando/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/orlando/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/orlando/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/orlando/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/orlando/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/orlando/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/orlando/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/orlando/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/orlando/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/orlando/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/orlando/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/orlando/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/orlando/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/orlando/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/orlando/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/orlando/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/orlando/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/orlando/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/orlando/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/orlando/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/orlando/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/orlando/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/orlando/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/palm-beach-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/palm-beach-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/palm-beach-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/palm-beach-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/palm-beach-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/palm-beach-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/palm-beach-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/panama-city/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/panama-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/panama-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/panama-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/panama-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/panama-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/panama-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/panama-city/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/panama-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/panama-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/panama-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/panama-city/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/panama-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/panama-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/panama-city/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/panama-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/panama-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/panama-city/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/panama-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/panama-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/panama-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/panama-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/panama-city/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/panama-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/panama-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/panama-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/panama-city/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/panama-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/panama-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/panama-city/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/panama-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/panama-city/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/panama-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/panama-city/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/panama-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/panama-city/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/panama-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/panama-city/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/panama-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/park-city/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/park-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/park-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/park-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/park-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/park-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/park-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/park-city/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/park-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/park-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/park-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/park-city/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/park-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/park-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/park-city/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/park-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/park-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/park-city/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/park-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/park-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/park-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/park-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/park-city/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/park-city/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/park-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/park-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/park-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/park-city/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/park-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/park-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/park-city/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/park-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/park-city/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/park-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/park-city/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/park-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/park-city/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/park-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/park-city/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/park-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/philadelphia/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/philadelphia/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/philadelphia/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/philadelphia/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/philadelphia/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/philadelphia/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/philadelphia/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/philadelphia/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/philadelphia/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/philadelphia/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/philadelphia/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/philadelphia/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/philadelphia/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/philadelphia/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/philadelphia/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/philadelphia/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/philadelphia/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/philadelphia/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/philadelphia/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/philadelphia/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/philadelphia/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/philadelphia/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/philadelphia/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/philadelphia/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/philadelphia/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/philadelphia/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/philadelphia/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/philadelphia/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/philadelphia/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/philadelphia/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/philadelphia/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/philadelphia/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/philadelphia/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/philadelphia/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/philadelphia/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/philadelphia/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/philadelphia/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/philadelphia/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/philadelphia/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/philadelphia/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/philadelphia/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/philadelphia/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/philadelphia/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/philadelphia/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/philadelphia/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/philadelphia/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/philadelphia/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/philadelphia/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/philadelphia/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/phoenix/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/phoenix/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/phoenix/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/phoenix/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/phoenix/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/phoenix/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/phoenix/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/phoenix/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/phoenix/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/phoenix/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/phoenix/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/phoenix/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/phoenix/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/phoenix/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/phoenix/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/phoenix/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/phoenix/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/phoenix/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/phoenix/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/phoenix/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/phoenix/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/phoenix/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/phoenix/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/phoenix/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/phoenix/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/phoenix/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/phoenix/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/phoenix/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/phoenix/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/phoenix/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/phoenix/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/phoenix/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/phoenix/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/phoenix/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/phoenix/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/phoenix/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/phoenix/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/phoenix/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/phoenix/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/phoenix/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/phoenix/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/phoenix/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/phoenix/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/phoenix/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/phoenix/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/phoenix/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/phoenix/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/phoenix/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/phoenix/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/phoenix/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/phoenix/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/pittsburgh/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/pittsburgh/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/pittsburgh/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/pittsburgh/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/pittsburgh/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/pittsburgh/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/pittsburgh/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/pittsburgh/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/pittsburgh/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/pittsburgh/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/pittsburgh/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/pittsburgh/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/pittsburgh/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/pittsburgh/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/pittsburgh/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/pittsburgh/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/pittsburgh/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/pittsburgh/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/pittsburgh/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/pittsburgh/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/pittsburgh/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/pittsburgh/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/pittsburgh/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/pittsburgh/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/pittsburgh/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/pittsburgh/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/pittsburgh/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/pittsburgh/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/pittsburgh/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/pittsburgh/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/pittsburgh/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/pittsburgh/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/pittsburgh/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/pittsburgh/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/pittsburgh/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/pittsburgh/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/pittsburgh/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/pittsburgh/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/pittsburgh/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/pittsburgh/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/pittsburgh/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/pittsburgh/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/pittsburgh/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/pittsburgh/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/pittsburgh/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/pittsburgh/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/pittsburgh/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/pittsburgh/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/pittsburgh/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/port-charlotte/blog?post=addressing-destructive-dog-behavior' => '/sarasota/blog',
        '/port-charlotte/blog?post=navigating-best-service-dog-breeds' => '/sarasota/blog',
        '/port-charlotte/blog?post=plants-toxic-to-dogs' => '/sarasota/blog',
        '/port-st-lucie/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/port-st-lucie/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/port-st-lucie/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/port-st-lucie/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/port-st-lucie/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/port-st-lucie/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/port-st-lucie/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/port-st-lucie/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/port-st-lucie/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/port-st-lucie/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/port-st-lucie/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/port-st-lucie/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/port-st-lucie/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/port-st-lucie/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/port-st-lucie/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/port-st-lucie/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/providence/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/providence/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/providence/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/providence/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/providence/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/providence/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/providence/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/providence/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/providence/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/providence/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/providence/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/providence/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/providence/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/providence/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/providence/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/providence/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/providence/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/providence/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/providence/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/providence/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/providence/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/providence/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/providence/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/providence/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/providence/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/providence/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/providence/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/providence/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/providence/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/providence/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/raleigh/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/raleigh/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/raleigh/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/raleigh/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/raleigh/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/raleigh/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/raleigh/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/raleigh/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/raleigh/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/raleigh/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/raleigh/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/raleigh/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/raleigh/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/raleigh/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/raleigh/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/raleigh/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/raleigh/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/raleigh/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/raleigh/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/raleigh/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/raleigh/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/raleigh/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/raleigh/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/raleigh/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/raleigh/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/raleigh/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/raleigh/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/raleigh/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/raleigh/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/raleigh/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/raleigh/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/raleigh/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/raleigh/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/raleigh/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/raleigh/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/raleigh/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/raleigh/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/raleigh/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/raleigh/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/raleigh/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/reno/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/reno/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/reno/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/reno/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/reno/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/reno/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/reno/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/reno/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/reno/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/reno/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/reno/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/reno/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/reno/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/reno/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/reno/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/reno/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/reno/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/reno/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/reno/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/reno/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/reno/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/reno/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/reno/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/reno/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/reno/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/reno/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/reno/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/reno/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/reno/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/reno/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/reno/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/reno/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/reno/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/reno/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/reno/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/reno/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/reno/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/reno/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/reno/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/reno/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/reno/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/reno/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/reno/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/reno/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/reno/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/reno/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/reno/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/reno/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/reno/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/richmond/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/richmond/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/richmond/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/richmond/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/richmond/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/richmond/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/richmond/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/richmond/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/richmond/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/richmond/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/richmond/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/richmond/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/richmond/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/richmond/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/richmond/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/richmond/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/richmond/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/richmond/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/richmond/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/richmond/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/richmond/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/richmond/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/richmond/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/richmond/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/richmond/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/richmond/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/richmond/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/richmond/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/richmond/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/richmond/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/richmond/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/richmond/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/richmond/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/richmond/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/richmond/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/richmond/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/richmond/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/richmond/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/richmond/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/richmond/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/richmond/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/richmond/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/richmond/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/richmond/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/richmond/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/richmond/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/richmond/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/richmond/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/richmond/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/salt-lake-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/salt-lake-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/salt-lake-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/salt-lake-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/salt-lake-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/salt-lake-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/salt-lake-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/salt-lake-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/salt-lake-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/salt-lake-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/salt-lake-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/salt-lake-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/salt-lake-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/salt-lake-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/salt-lake-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/salt-lake-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/salt-lake-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/salt-lake-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/salt-lake-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/salt-lake-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/salt-lake-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/salt-lake-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/salt-lake-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/salt-lake-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/salt-lake-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/salt-lake-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/salt-lake-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/san-antonio/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/san-antonio/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/san-antonio/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/san-antonio/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/san-antonio/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/san-antonio/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/san-antonio/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/san-antonio/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/san-antonio/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/san-antonio/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/san-antonio/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/san-antonio/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/san-antonio/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/san-antonio/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/san-antonio/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/san-antonio/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/san-antonio/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/san-antonio/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/san-antonio/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/san-antonio/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/san-antonio/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/san-antonio/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/san-antonio/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/san-antonio/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/san-antonio/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/san-antonio/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/san-antonio/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/san-antonio/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/san-antonio/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/san-antonio/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/san-antonio/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/san-antonio/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/san-antonio/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/san-antonio/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/san-antonio/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/san-antonio/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/san-antonio/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/san-antonio/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/san-antonio/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/san-antonio/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/san-francisco/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/san-francisco/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/san-francisco/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/san-francisco/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/san-francisco/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/san-francisco/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/san-francisco/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/san-francisco/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/san-francisco/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/san-francisco/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/san-francisco/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/san-francisco/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/san-francisco/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/san-francisco/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/san-francisco/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/san-francisco/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/san-francisco/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/san-francisco/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/san-francisco/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/san-francisco/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/san-francisco/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/san-francisco/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/san-francisco/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/san-francisco/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/san-francisco/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/san-francisco/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/san-francisco/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/san-francisco/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/san-francisco/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/san-francisco/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/san-francisco/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/san-francisco/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/san-francisco/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/san-francisco/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/san-francisco/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/san-francisco/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/san-francisco/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/san-francisco/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/san-francisco/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/san-francisco/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/sarasota/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/sarasota/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/sarasota/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/sarasota/blog?post=christmas-puppy-training' => '/blog?post=how-to-house-train-a-puppy',
        '/sarasota/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/sarasota/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/sarasota/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/sarasota/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/sarasota/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/sarasota/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/sarasota/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/sarasota/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/sarasota/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/sarasota/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/sarasota/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/sarasota/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/sarasota/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/sarasota/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/sarasota/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/sarasota/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/sarasota/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/sarasota/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/sarasota/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/sarasota/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/sarasota/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/sarasota/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/sarasota/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/sarasota/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/sarasota/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/sarasota/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/sarasota/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/sarasota/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/sarasota/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/sarasota/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/sarasota/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/sarasota/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/sarasota/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/sarasota/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/sarasota/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/sarasota/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/sarasota/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/sarasota/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/sarasota/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/sarasota/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/sarasota/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/sarasota/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/sarasota/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/sarasota/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/sarasota/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/sarasota/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/savannah/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/savannah/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/savannah/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/savannah/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/savannah/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/savannah/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/savannah/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/savannah/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/savannah/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/savannah/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/savannah/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/savannah/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/savannah/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/savannah/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/savannah/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/savannah/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/savannah/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/savannah/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/savannah/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/savannah/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/savannah/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/savannah/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/savannah/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/savannah/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/savannah/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/savannah/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/savannah/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/savannah/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/savannah/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/savannah/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/savannah/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/savannah/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/savannah/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/savannah/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/savannah/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/savannah/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/savannah/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/savannah/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/savannah/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/savannah/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/savannah/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/savannah/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/savannah/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/savannah/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/savannah/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/savannah/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/savannah/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/savannah/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/savannah/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/scottsdale/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/scottsdale/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/scottsdale/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/scottsdale/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/scottsdale/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/scottsdale/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/scottsdale/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/scottsdale/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/scottsdale/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/scottsdale/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/scottsdale/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/scottsdale/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/scottsdale/blog?post=dog-sitting-or-boarding' => '/blog?post=dog-sitting-or-boarding-which-is-better',
        '/scottsdale/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/scottsdale/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/scottsdale/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/scottsdale/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/scottsdale/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/scottsdale/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/scottsdale/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/scottsdale/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/scottsdale/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/scottsdale/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/scottsdale/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/scottsdale/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/scottsdale/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/scottsdale/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/scottsdale/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/scottsdale/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/scottsdale/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/scottsdale/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/scottsdale/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/scottsdale/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/scottsdale/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/scottsdale/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/scottsdale/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/scottsdale/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/scottsdale/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/scottsdale/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/scottsdale/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/scottsdale/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/scottsdale/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/scottsdale/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/scottsdale/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/scottsdale/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/scottsdale/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/scottsdale/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/scottsdale/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/scottsdale/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/scottsdale/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/scottsdale/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/south-bend/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/south-bend/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/south-bend/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/south-bend/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/south-bend/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/south-bend/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/south-bend/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/south-bend/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/south-bend/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/south-bend/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/south-bend/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/south-bend/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/south-bend/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/south-bend/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/south-bend/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/south-bend/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/south-bend/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/south-bend/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/south-bend/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/south-bend/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/south-bend/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/south-bend/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/south-bend/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/south-bend/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/south-bend/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/south-bend/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/south-bend/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/south-bend/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/south-bend/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/south-bend/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/south-bend/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/springfield/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/springfield/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/springfield/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/springfield/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/springfield/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/springfield/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/springfield/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/springfield/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/springfield/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/springfield/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/springfield/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/springfield/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/springfield/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/springfield/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/springfield/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/springfield/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/springfield/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/springfield/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/springfield/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/springfield/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/springfield/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/springfield/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/springfield/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/springfield/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/springfield/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/springfield/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/springfield/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/springfield/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/springfield/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/springfield/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/springfield/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/springfield/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/springfield/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/springfield/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/springfield/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/springfield/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/springfield/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/springfield/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/springfield/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/springfield/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/springfield/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/springfield/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/springfield/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/springfield/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/springfield/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/springfield/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/springfield/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/springfield/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/springfield/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/st-george/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/st-george/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/st-george/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/st-george/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/st-george/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/st-george/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/st-george/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/st-george/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/st-george/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/st-george/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/st-george/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/st-george/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/st-george/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/st-george/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/st-george/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/st-george/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/st-george/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/st-george/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/st-george/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/st-george/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/st-george/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/st-george/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/st-george/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/st-george/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/st-george/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/st-george/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/st-george/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/st-george/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/st-george/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/st-george/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/st-george/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/st-george/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/st-george/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/st-george/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/st-george/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/st-george/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/st-george/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/st-george/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/st-george/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/st-george/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/st-george/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/st-george/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/st-george/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/st-george/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/st-george/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/st-george/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/st-george/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/st-george/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/st-george/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/st-louis/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/st-louis/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/st-louis/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/st-louis/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/st-louis/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/st-louis/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/st-louis/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/st-louis/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/st-louis/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/st-louis/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/st-louis/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/st-louis/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/st-louis/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/st-louis/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/st-louis/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/st-louis/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/st-louis/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/st-louis/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/st-louis/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/st-louis/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/st-louis/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/st-louis/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/st-louis/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/st-louis/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/st-louis/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/st-louis/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/st-louis/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/st-louis/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/st-louis/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/st-louis/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/st-louis/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/st-louis/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/st-louis/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/st-louis/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/st-louis/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/st-louis/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/st-louis/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/st-louis/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/st-louis/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/st-louis/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/st-louis/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/st-louis/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/st-louis/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/st-louis/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/st-louis/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/st-louis/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/st-louis/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/st-louis/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/st-louis/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/st-petersburg/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/st-petersburg/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/st-petersburg/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/st-petersburg/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/st-petersburg/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/st-petersburg/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/st-petersburg/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/st-petersburg/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/st-petersburg/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/st-petersburg/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/st-petersburg/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/st-petersburg/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/st-petersburg/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/st-petersburg/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/st-petersburg/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/st-petersburg/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/st-petersburg/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/st-petersburg/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/st-petersburg/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/st-petersburg/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/st-petersburg/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/st-petersburg/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/st-petersburg/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/st-petersburg/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/st-petersburg/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/st-petersburg/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/st-petersburg/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/st-petersburg/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/st-petersburg/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/st-petersburg/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/st-petersburg/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/st-petersburg/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/st-petersburg/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/st-petersburg/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/st-petersburg/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/st-petersburg/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/st-petersburg/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/st-petersburg/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/st-petersburg/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/st-petersburg/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/st-petersburg/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/tampa/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/tampa/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/tampa/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/tampa/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/tampa/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/tampa/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/tampa/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/tampa/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/tampa/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/tampa/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/tampa/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/tampa/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/tampa/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/tampa/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/tampa/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/tampa/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/tampa/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/tampa/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/tampa/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/tampa/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/tampa/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/tampa/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/tampa/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/tampa/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/tampa/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/tampa/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/tampa/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/tampa/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/tampa/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/tampa/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/tampa/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/tampa/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/tampa/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/tampa/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/tampa/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/tampa/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/tampa/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/tampa/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/tampa/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/tampa/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/tampa/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/tampa/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/tampa/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/tampa/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/tampa/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/tampa/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/tampa/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/tampa/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/tampa/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/the-woodlands/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/the-woodlands/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/the-woodlands/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/the-woodlands/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/the-woodlands/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/the-woodlands/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/the-woodlands/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/the-woodlands/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/the-woodlands/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/the-woodlands/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/the-woodlands/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/the-woodlands/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/the-woodlands/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/the-woodlands/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/the-woodlands/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/the-woodlands/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/the-woodlands/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/the-woodlands/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/the-woodlands/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/the-woodlands/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/the-woodlands/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/the-woodlands/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/the-woodlands/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/the-woodlands/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/the-woodlands/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/the-woodlands/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/the-woodlands/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/the-woodlands/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/the-woodlands/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/the-woodlands/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/the-woodlands/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/the-woodlands/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/the-woodlands/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/the-woodlands/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/the-woodlands/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/the-woodlands/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/the-woodlands/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/the-woodlands/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/the-woodlands/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/the-woodlands/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/the-woodlands/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/the-woodlands/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/the-woodlands/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/the-woodlands/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/the-woodlands/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/the-woodlands/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/the-woodlands/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/the-woodlands/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/the-woodlands/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/traverse-city/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/traverse-city/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/traverse-city/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/traverse-city/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/traverse-city/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/traverse-city/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/traverse-city/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/traverse-city/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/traverse-city/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/traverse-city/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/traverse-city/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/traverse-city/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/traverse-city/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/traverse-city/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/traverse-city/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/traverse-city/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/traverse-city/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/traverse-city/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/traverse-city/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/traverse-city/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/traverse-city/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/traverse-city/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/traverse-city/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/traverse-city/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/traverse-city/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/traverse-city/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/traverse-city/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/traverse-city/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/traverse-city/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/traverse-city/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/traverse-city/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/traverse-city/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/traverse-city/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/traverse-city/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/traverse-city/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/traverse-city/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/traverse-city/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/traverse-city/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/traverse-city/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/tulsa/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/tulsa/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/tulsa/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/tulsa/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/tulsa/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/tulsa/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/tulsa/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/tulsa/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/tulsa/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/tulsa/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/tulsa/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/tulsa/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/tulsa/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/tulsa/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/tulsa/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/tulsa/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/tulsa/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/tulsa/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/tulsa/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/tulsa/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/tulsa/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/tulsa/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/tulsa/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/tulsa/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/tulsa/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/tulsa/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/tulsa/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/tulsa/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/tulsa/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/tulsa/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/tulsa/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/tulsa/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/tulsa/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/tulsa/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/tulsa/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/tulsa/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/tulsa/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/tulsa/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/tulsa/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/tulsa/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/tulsa/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/tulsa/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/tulsa/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/tulsa/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/tulsa/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/tulsa/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/tulsa/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/tulsa/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/tulsa/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/utah-county/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/utah-county/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/utah-county/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/utah-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/utah-county/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/utah-county/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/utah-county/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/utah-county/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/utah-county/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/utah-county/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/utah-county/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/utah-county/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/utah-county/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/utah-county/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/utah-county/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/utah-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/utah-county/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/utah-county/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/utah-county/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/utah-county/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/utah-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/utah-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/utah-county/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/utah-county/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/utah-county/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/utah-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/utah-county/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/utah-county/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/utah-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/utah-county/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/utah-county/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/utah-county/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/utah-county/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/utah-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/utah-county/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/utah-county/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/utah-county/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/utah-county/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/utah-county/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/utah-county/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/westchester-county/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/westchester-county/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/westchester-county/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/westchester-county/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/westchester-county/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/westchester-county/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/westchester-county/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/westchester-county/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/westchester-county/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/westchester-county/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/westchester-county/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/westchester-county/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/westchester-county/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/westchester-county/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/westchester-county/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/westchester-county/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/westchester-county/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/westchester-county/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/westchester-county/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/westchester-county/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/westchester-county/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/westchester-county/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/westchester-county/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/westchester-county/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/westchester-county/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/westchester-county/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/westchester-county/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/westchester-county/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/westchester-county/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/westchester-county/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/westchester-county/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/westchester-county/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/westchester-county/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/westchester-county/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/westchester-county/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/westchester-county/blog?post=spending-summer-with-a-service-dog' => '/blog?post=spending-your-summer-with-a-service-dog',
        '/westchester-county/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/westchester-county/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/westchester-county/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/westchester-county/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/westchester-county/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/westchester-county/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/wilmington/blog?post=after-christmas-puppy-training' => '/blog?post=post-christmas-puppy-training',
        '/wilmington/blog?post=best-outdoor-activities-for-dogs' => '/blog?post=best-outdoor-summer-activities-for-dogs',
        '/wilmington/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/blog?post=can-dogs-have-pumpkin-pie',
        '/wilmington/blog?post=common-dog-emergencies-near-you' => '/blog?post=common-dog-emergencies',
        '/wilmington/blog?post=covid-19-health' => '/blog?post=covid-19',
        '/wilmington/blog?post=creating-a-dog-first-aid-kit' => '/blog?post=create-a-dog-first-aid-kit',
        '/wilmington/blog?post=diabetes-dogs' => '/blog?post=diabetes-in-dogs',
        '/wilmington/blog?post=does-your-dog-need-haircut-and-other-summer-grooming-tips' => '/blog?post=does-your-dog-need-a-haircut-and-other-summer-grooming-tips',
        '/wilmington/blog?post=dog-eats-chocolate' => '/blog?post=what-to-do-if-dog-eats-chocolate',
        '/wilmington/blog?post=dog-facts-for-national-dog-day-fran' => '/blog?post=dog-facts-for-national-dog-day',
        '/wilmington/blog?post=dog-fun-facts' => '/blog?post=fun-facts-about-dogs',
        '/wilmington/blog?post=dog-leash-laws' => '/blog?post=leash-laws',
        '/wilmington/blog?post=dog-vaccination' => '/blog?post=vaccinate-your-dog',
        '/wilmington/blog?post=fake-service-dogs' => '/blog?post=fake-service-dog',
        '/wilmington/blog?post=fear-aggression' => '/blog?post=fear-aggression-in-dogs',
        '/wilmington/blog?post=gift-ideas-for-your-dog-fran' => '/blog?post=gift-ideas-for-your-dog',
        '/wilmington/blog?post=halloween-safety-dogs' => '/blog?post=halloween-safety-for-dogs',
        '/wilmington/blog?post=harness-or-collar-training' => '/blog?post=harness-or-collar',
        '/wilmington/blog?post=helping-dog-lose-winter-weight' => '/blog?post=helping-dog-lose-their-winter-weight',
        '/wilmington/blog?post=homemade-dog-treats' => '/blog?post=valentines-dog-treat',
        '/wilmington/blog?post=how-to-choose-the-best-dog-toys' => '/blog?post=how-to-choose-dog-toys',
        '/wilmington/blog?post=how-to-help-your-dog-if-overheated' => '/blog?post=how-to-help-your-dog-if-theyre-overheated',
        '/wilmington/blog?post=how-to-house-train-a-puppy-near-you' => '/blog?post=how-to-house-train-a-puppy',
        '/wilmington/blog?post=how-to-prepare-your-dog-for-the-holidays-near-you' => '/blog?post=how-to-prepare-your-dog-for-the-holidays',
        '/wilmington/blog?post=how-to-recognize-signs-of-stress-in-your-dog-fran' => '/blog?post=how-to-recognize-signs-of-stress-in-your-dog',
        '/wilmington/blog?post=how-to-safely-use-dog-bones' => '/blog?post=safely-use-dog-bones',
        '/wilmington/blog?post=how-to-travel-with-your-dog' => '/blog?post=how-to-travel-with-dog',
        '/wilmington/blog?post=importance-of-spaying-neutering-dog' => '/blog?post=importance-of-spaying-neutering',
        '/wilmington/blog?post=keep-your-dog-hydrated' => '/blog?post=how-to-keep-your-dog-hydrated',
        '/wilmington/blog?post=license-your-dog' => '/blog?post=why-license-your-dog',
        '/wilmington/blog?post=malinois-foundation' => '/blog?post=the-malinois-foundation',
        '/wilmington/blog?post=plan-a-trip-with-your-dog' => '/blog?post=plan-trips-with-your-dog',
        '/wilmington/blog?post=plants-toxic-to-dogs' => '/blog?post=plants-to-keep-away-from-dogs',
        '/wilmington/blog?post=prepare-for-pet-sitter' => '/blog?post=prep-for-pet-sitter',
        '/wilmington/blog?post=ptsd-success-story-malinois' => '/blog?post=ptsd-success-story',
        '/wilmington/blog?post=puppy-training-class' => '/blog?post=puppy-training-classes',
        '/wilmington/blog?post=quarantined-with-a-naughty-dog-tips' => '/blog?post=quarantined-with-a-naughty-dog',
        '/wilmington/blog?post=reasons-to-adopt-a-senior-dog-fran' => '/blog?post=reasons-to-adopt-a-senior-dog',
        '/wilmington/blog?post=safer-home-for-your-dog' => '/blog?post=make-your-home-safer-for-your-dog',
        '/wilmington/blog?post=service-dog-training-can-change-a-life-near-you' => '/blog?post=service-dog-training-can-change-a-life',
        '/wilmington/blog?post=service-dogs' => '/blog?post=service-dogs-therapy',
        '/wilmington/blog?post=signs-of-seasonal-allergies-dogs' => '/blog?post=signs-of-seasonal-allergies-in-dogs',
        '/wilmington/blog?post=spring-activities' => '/blog?post=spring-activities-with-your-dog',
        '/wilmington/blog?post=summer-health-tips-for-your-dog' => '/blog?post=summer-health-tips-for-dogs',
        '/wilmington/blog?post=thanksgiving-treats-for-your-dog' => '/blog?post=thanksgiving-treats-for-dogs',
        '/wilmington/blog?post=ways-to-prepare-your-dog-for-spring' => '/blog?post=prepare-your-dog-for-spring',
        '/wilmington/blog?post=why-is-my-dog-aggressive-training' => '/blog?post=why-is-my-dog-aggressive',
        '/wilmington/blog?post=winter-activities-to-enjoy-with-your-dog' => '/blog?post=winter-activities-to-do-with-your-dog',
        '/wilmington/blog?post=winter-dog-walking-tips' => '/blog?post=winter-dog-walking-tips-near-you',
        '/worcester/blog?post=can-dogs-have-pumpkin-pie-near-you' => '/',
        '/worcester/blog?post=toxic-plants-to-avoid' => '/',
        '/worcester/blog?post=understanding-reactivity-vs-aggression' => '/',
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
        '/greenville/cities-we-serve/dog-training-greenville' => '/greenville',
        '/lake-county' => '/cleveland',
        '/lowell-ma' => '/',
        '/mandeville' => '/new-orleans',
        '/minneapolis/training/rescue-dog-training' => '/minneapolis/training/obedience',
        '/new-braunfels' => '/san-antonio',
        '/new-orleans' => '/',
        '/new-orleans/contact' => '/',
        '/new-orleans/professional-dog-trainers/german-shepherd-training' => '/',
        '/oklahoma' => '/oklahoma-city',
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
        '/franchise/research/blog?post=2022-dog-training-industry' => '/',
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
    if (isset($map[$key])) {
        return $map[$key];
    }
    $sheet_q = dte_migration_sheet_query_redirects();
    return isset($sheet_q[$key]) ? $sheet_q[$key] : '';
}

/**
 * First-segment redirects that drop the rest of the path.
 *
 * Confirmed on https://dogtrainingelite.com:
 * /new-mexico and /new-mexico/* -> /albuquerque
 *
 * Central Mass has no locations row (unlike draft Fitchburg/Worcester/etc.),
 * so /central-mass/* would 404 without a collapse. Send it home like the
 * other offline MA studios.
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
        // Pastel #13121306 — retired Central Mass (no DB row → was 404).
        'central-mass' => '/',
        'central-massachusetts' => '/',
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
 * One-time URL-scoped purge for West Houston hub pricing (stale Nitro HTML).
 * Never site-wide — only /houston/pricing?location=west-houston variants.
 */
function dte_purge_west_houston_hub_pricing_once() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    $stamp = 'west-houston-packages-2026-12-14';
    if (get_option('dte_west_houston_hub_purge') === $stamp) {
        return;
    }

    update_option('dte_west_houston_hub_purge', $stamp, false);

    $paths = array(
        '/houston/pricing?location=west-houston',
        '/houston/pricing/?location=west-houston',
        '/houston/pricing?location=west-houston&nonitro=1',
        '/houston/pricing/?location=west-houston&nonitro=1',
    );
    $hosts = array_unique(
        array_filter(
            array(
                untrailingslashit(home_url('/')),
                'https://www.dogtrainingelite.com',
                'https://dogtrainingelite.com',
            )
        )
    );

    foreach ($hosts as $host) {
        foreach ($paths as $path) {
            $url = $host . $path;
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
            // Unpublished dog-train* slugs must 404 — do not soft-301 to the Cities hub.
            if (function_exists('dte_get_location_by_slug') && function_exists('dte_location_is_published_city')) {
                $loc_row = dte_get_location_by_slug($loc);
                if ($loc_row && !dte_location_is_published_city($loc_row, $rest_segs[0])) {
                    return '';
                }
            }
            return $target === $incoming ? '' : $target;
        }
        if (count($rest_segs) === 1 && function_exists('dte_location_page_rests') && !in_array($rest, dte_location_page_rests(), true) && !in_array($rest_segs[0], $roots, true)) {
            $city_slug = $rest_segs[0];
            // Published short city form → /cities-we-serve/{slug}. Unknown junk → real 404 (no hub soft-301).
            if (function_exists('dte_get_location_by_slug') && function_exists('dte_location_is_published_city')) {
                $loc_row = dte_get_location_by_slug($loc);
                if (!$loc_row || !dte_location_is_published_city($loc_row, $city_slug)) {
                    return '';
                }
            } elseif (function_exists('dte_get_location_by_slug') && function_exists('dte_location_published_city_slugs')) {
                $loc_row = dte_get_location_by_slug($loc);
                if (!$loc_row || !in_array($city_slug, dte_location_published_city_slugs($loc_row), true)) {
                    return '';
                }
            }
            $target = '/' . $loc . '/cities-we-serve/' . $city_slug;
            return $target === $incoming ? '' : $target;
        }
        if (strpos($rest, 'cities-we-serve/') === 0 && function_exists('dte_get_location_by_slug')) {
            $city_slug = substr($rest, strlen('cities-we-serve/'));
            $loc_row   = dte_get_location_by_slug($loc);
            if ($loc_row && $city_slug !== '' && strpos($city_slug, '/') === false) {
                $allowed = function_exists('dte_location_is_published_city')
                    ? dte_location_is_published_city($loc_row, $city_slug)
                    : (function_exists('dte_location_published_city_slugs') && in_array($city_slug, dte_location_published_city_slugs($loc_row), true));
                if (!$allowed) {
                    // Unpublished city URL → real 404 (do not soft-301 to the Cities hub).
                    return '';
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

    $sheet = dte_migration_sheet_redirects();
    if (isset($sheet[$incoming])) {
        return $sheet[$incoming] === $incoming ? '' : $sheet[$incoming];
    }
    if (isset($sheet[$clean])) {
        return $sheet[$clean] === $incoming ? '' : $sheet[$clean];
    }

    $old_paths = dte_old_path_redirects();
    if (isset($old_paths[$incoming])) {
        return $old_paths[$incoming] === $incoming ? '' : $old_paths[$incoming];
    }
    if (isset($old_paths[$clean])) {
        return $old_paths[$clean] === $incoming ? '' : $old_paths[$clean];
    }

    // Never soft-redirect XML sitemaps (live had /cleveland/sitemap.xml → HTML).
    if (preg_match('#/sitemap\\.xml$#', $clean)) {
        return '';
    }

    // Legacy Lake County tree → NEO Cleveland hub (single hop; subpages used to 404).
    if ($clean === '/lake-county' || strpos($clean, '/lake-county/') === 0) {
        $rest = ($clean === '/lake-county') ? '' : substr($clean, strlen('/lake-county'));
        $target = '/cleveland' . $rest;
        return $target === $incoming ? '' : $target;
    }

    // Nested medical-response URLs under NEO → service-dog hub.
    if (strpos($clean, '/cleveland/training/service-dog/medical-response-dog-training/') === 0) {
        return '/cleveland/training/service-dog';
    }

    // Painsville typo → Painesville (NEO cities).
    if ($clean === '/cleveland/cities-we-serve/painsville') {
        return '/cleveland/cities-we-serve/painesville';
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

    // #5 Howard County city pages: name the city in <title>/og:title.
    // Inline here because copy_standards already runs on these pages.
    $req_path = function_exists('dte_request_path') ? dte_request_path() : '';
    if (is_string($req_path) && preg_match('#^/howard-county/cities-we-serve/([a-z0-9-]+)/?$#i', $req_path, $hc_match)) {
        $city = preg_replace('/^(dog-training-|dog-trainer-)/i', '', $hc_match[1]);
        $city = ucwords(str_replace('-', ' ', strtolower((string) $city)));
        if ($city !== '') {
            $hc_title = 'Dog Training in ' . $city . ', MD';
            $hc_safe  = function_exists('esc_html') ? esc_html($hc_title) : htmlspecialchars($hc_title, ENT_QUOTES, 'UTF-8');
            $hc_attr  = function_exists('esc_attr') ? esc_attr($hc_title) : htmlspecialchars($hc_title, ENT_QUOTES, 'UTF-8');
            $updated  = preg_replace('#<title>[^<]*</title>#i', '<title>' . $hc_safe . '</title>', $html, 1);
            if (is_string($updated)) {
                $html = $updated;
            }
            $updated = preg_replace('#(<meta property="og:title" content=")[^"]*#i', '$1' . $hc_attr, $html, 1);
            if (is_string($updated)) {
                $html = $updated;
            }
        }
    }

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

    // Restored Denver/Montgomery HTML still carries old baked-in review cards.
    // Always replace from wp_dte_reviews (5★, newest 5, or hide when empty).
    if (function_exists('dte_apply_page_reviews')) {
        $html = dte_apply_page_reviews($html, dte_request_path());
    }

    $restored = function_exists('dte_is_restored_location_request') && dte_is_restored_location_request();
    if (!$restored) {
        if (function_exists('dte_apply_team_frontend')) {
            $html = dte_apply_team_frontend($html, dte_request_path());
        }
        if (function_exists('dte_apply_faqs_frontend')) {
            $html = dte_apply_faqs_frontend($html);
        }
        if (function_exists('dte_apply_gallery_frontend')) {
            $html = dte_apply_gallery_frontend($html);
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

    // Site-wide: hide gallery "Find Us On Instagram" (including restored locations).
    if (function_exists('dte_apply_instagram_frontend')) {
        $html = dte_apply_instagram_frontend($html);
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

    $html = dte_apply_copy_standards($html);

    if (function_exists('dte_apply_national_widgets')) {
        $html = dte_apply_national_widgets($html);
    }

    $html = dte_apply_copy_standards($html);

    $html = dte_ensure_oak_theme_stylesheets($html);

    // A2P last in enhance so national widgets cannot wipe footer SMS Terms.
    if (function_exists('dte_a2p_apply')) {
        $html = dte_a2p_apply($html);
    }

    // Final pass: fix unparsable JSON-LD (GSC "Missing '}' or object member name").
    if (function_exists('dte_repair_ld_json_scripts')) {
        $html = dte_repair_ld_json_scripts($html);
    }

    return $html;
}

/**
 * Ensure the Oak CSS trio loads as real <link> tags.
 *
 * Nitro often parks bootstrap/styles/items in noscript#nitro-deferred-styles and
 * promotes them via NPRL. With ?nonitro=1 (or a Nitro miss) those links never
 * become active, so the page renders as an unstyled stack. Always inject real
 * head links when none exist outside <noscript>.
 *
 * @param string $html Document HTML.
 * @return string
 */
function dte_ensure_oak_theme_stylesheets($html) {
    if (!is_string($html) || $html === '') {
        return $html;
    }

    // Real stylesheet links only (ignore the same URLs stuck inside <noscript>).
    $without_noscript = preg_replace('#<noscript\b[^>]*>[\s\S]*?</noscript>#i', '', $html);
    if (!is_string($without_noscript)) {
        $without_noscript = $html;
    }
    if (preg_match('#<link\b[^>]*href=["\'][^"\']*(?:bootstrap\.v3\.|styles\.v3\.|items\.\d+)[^"\']*\.css#i', $without_noscript)) {
        return $html;
    }

    $links = '';

    // Prefer hrefs already listed in nitro-deferred-styles (correct build + CDN path).
    if (preg_match('#<noscript\b[^>]*\bid=(["\'])nitro-deferred-styles\1[^>]*>([\s\S]*?)</noscript>#i', $html, $ns)) {
        if (preg_match_all('#href=(["\'])([^"\']+\.css[^"\']*)\1#i', $ns[2], $hrefs)) {
            foreach ($hrefs[2] as $href) {
                if (!preg_match('#(?:bootstrap\.v3\.|styles\.v3\.|items\.\d+)#i', $href)) {
                    continue;
                }
                $links .= '<link rel="stylesheet" type="text/css" id="dte-oak-' . sanitize_html_class(basename(wp_parse_url($href, PHP_URL_PATH) ?: 'css')) . '" href="' . esc_url($href) . '" />';
            }
        }
    }

    if ($links === '') {
        $build = dte_oak_theme_asset_build();
        $local_css = dte_media_local_dir() . '/oak/themes/dog_training_elite_24/css';
        $css_base = is_dir($local_css)
            ? rtrim(get_template_directory_uri(), '/') . '/site/media/oak/themes/dog_training_elite_24/css'
            : rtrim((string) dte_supabase_media_base(), '/') . '/oak/themes/dog_training_elite_24/css';

        foreach (array('bootstrap.v3.' . $build . '.css', 'styles.v3.' . $build . '.css', 'items.' . $build . '.css') as $file) {
            $links .= '<link rel="stylesheet" type="text/css" id="dte-oak-' . sanitize_html_class($file) . '" href="' . esc_url($css_base . '/' . $file) . '" />';
        }
    }

    if ($links === '') {
        return $html;
    }

    // Keep/restore noscript deferred block for Nitro-enabled browsers.
    if (stripos($html, 'id="nitro-deferred-styles"') === false && stripos($html, "id='nitro-deferred-styles'") === false) {
        $block = '<noscript id="nitro-deferred-styles">' . $links . '</noscript>';
        if (preg_match('#</body\s*>#i', $html)) {
            $html = preg_replace('#</body\s*>#i', $block . "\n</body>", $html, 1);
        } else {
            $html .= $block;
        }
    }

    if (preg_match('#</head\s*>#i', $html)) {
        return preg_replace('#</head\s*>#i', $links . "\n</head>", $html, 1);
    }

    return $links . $html;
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
    // Re-apply A2P after location/admin HTML mutations (Privacy, footer, consent).
    if (function_exists('dte_a2p_apply')) {
        $html = dte_a2p_apply($html);
    }
    $req  = function_exists('dte_request_path') ? dte_request_path() : '';
    // #5 Howard County city titles — last chance before output.
    if ($req !== '' && function_exists('dte_location_retitle_howard_county_city_pages')) {
        $html = dte_location_retitle_howard_county_city_pages($html, $req);
    }
    $loc_match = null;
    if ($req !== '' && function_exists('dte_match_location_prefix') && function_exists('dte_location_strip_unoffered_services')) {
        $loc_match = dte_match_location_prefix($req);
        if ($loc_match) {
            $html = dte_location_strip_unoffered_services($html, $loc_match['location']);
            if (function_exists('dte_location_replace_phoenix_copy')) {
                $html = dte_location_replace_phoenix_copy($html, $loc_match['location']);
            }
            // Shared hubs stay phone-neutral until ?location= / zip pick.
            $hub_unpicked = function_exists('dte_location_is_unpicked_shared_hub') && dte_location_is_unpicked_shared_hub($req);
            if (!$hub_unpicked && function_exists('dte_location_apply_phone')) {
                $html = dte_location_apply_phone($html, $loc_match['location']);
            }
            if ($hub_unpicked && function_exists('dte_location_neutralize_unpicked_hub')) {
                $html = dte_location_neutralize_unpicked_hub($html, $req);
            }
            // Last pass: franchise fixes only after a studio is picked on shared hubs.
            if (!$hub_unpicked) {
                if (function_exists('dte_location_apply_suncoast_fixes')) {
                    $html = dte_location_apply_suncoast_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_west_houston_packages')) {
                    $html = dte_location_apply_west_houston_packages($html, $loc_match['location']);
                }
                if (function_exists('dte_location_apply_sarasota_fixes')) {
                    $html = dte_location_apply_sarasota_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_huntsville_fixes')) {
                    $html = dte_location_apply_huntsville_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_austin_fixes')) {
                    $html = dte_location_apply_austin_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_salt_lake_fixes')) {
                    $html = dte_location_apply_salt_lake_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_greenville_fixes')) {
                    $html = dte_location_apply_greenville_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_las_vegas_fixes')) {
                    $html = dte_location_apply_las_vegas_fixes($html, $loc_match['location']);
                }
                if (function_exists('dte_location_apply_kansas_city_fixes')) {
                    $html = dte_location_apply_kansas_city_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
                if (function_exists('dte_location_apply_green_bay_fixes')) {
                    $html = dte_location_apply_green_bay_fixes($html, $loc_match['location'], isset($loc_match['rest']) ? (string) $loc_match['rest'] : '');
                }
            }
        }
    }
    // Houston hub pages may not resolve as the West Houston row; still fix by page copy.
    $wh_hub_unpicked = ($req !== '' && function_exists('dte_location_is_unpicked_shared_hub') && dte_location_is_unpicked_shared_hub($req));
    if (!$wh_hub_unpicked && function_exists('dte_location_apply_west_houston_packages') && is_string($html)
        && (false !== stripos($html, 'Dog Training Elite West Houston') || false !== stripos($html, 'West Houston, TX'))) {
        $wh_loc = (isset($loc_match) && is_array($loc_match) && !empty($loc_match['location']))
            ? $loc_match['location']
            : array('path' => '/west-houston', 'name' => 'West Houston');
        $html = dte_location_apply_west_houston_packages($html, $wh_loc);
    }
    // San Francisco phone — absolute last pass (path-based; survives package/shell reinject).
    if (function_exists('dte_force_san_francisco_phone_html')) {
        $html = dte_force_san_francisco_phone_html($html);
    }
    // Re-apply Privacy contact + legal URLs after street-strip / package passes.
    if (function_exists('dte_a2p_apply_privacy_policy')) {
        $html = dte_a2p_apply_privacy_policy($html);
    }
    if (function_exists('dte_a2p_apply_footer_sms_link')) {
        $html = dte_a2p_apply_footer_sms_link($html);
    }
    $html = dte_inject_admin_bar($html);
    if ((int) $status === 200 && function_exists('dte_attribution_prepare_page')) {
        $html = dte_attribution_prepare_page($html, $req);
    }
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

/**
 * Serve /email-signature/* from the theme (Pastel #13097716).
 *
 * Keeps the public URL stable for email clients:
 * /email-signature/images/dog-training-elite-insignia.png
 *
 * Note: On WP Engine / nginx, missing *.png at the site root often 404s
 * before WordPress boots — prefer dte_ensure_email_signature_webroot_files().
 */
function dte_serve_email_signature($path) {
    $prefix = '/email-signature/';
    if ($path === '/email-signature') {
        status_header(404);
        exit;
    }
    $rel = rawurldecode(substr($path, strlen($prefix)));
    $rel = str_replace('\\', '/', $rel);
    if ($rel === '' || strpos($rel, '..') !== false) {
        status_header(404);
        exit;
    }

    $base = realpath(get_template_directory() . '/email-signature');
    if ($base === false) {
        status_header(404);
        exit;
    }

    $file = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    $base_norm = wp_normalize_path($base);
    $file_norm = $file === false ? '' : wp_normalize_path($file);
    if ($file === false || strpos($file_norm, $base_norm) !== 0 || !is_file($file)) {
        status_header(404);
        exit;
    }

    dte_serve_local_media_file($file);
}

/**
 * Copy email-signature assets into ABSPATH so nginx can serve the public URL.
 *
 * Theme push alone is not enough: /email-signature/*.png never reaches PHP
 * when the file is missing at the document root (nginx static 404).
 */
function dte_ensure_email_signature_webroot_files() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!defined('ABSPATH') || !is_string(ABSPATH) || ABSPATH === '') {
        return;
    }

    $files = array(
        'email-signature/images/dog-training-elite-insignia.png',
    );

    foreach ($files as $rel) {
        $rel = str_replace('\\', '/', $rel);
        if ($rel === '' || strpos($rel, '..') !== false) {
            continue;
        }
        $dest = ABSPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        $src  = get_template_directory() . '/' . $rel;
        if (!is_file($src) || filesize($src) <= 0) {
            continue;
        }
        // Refresh when missing OR stale (old opaque 1024px copy blocked transparent theme PNG).
        if (is_file($dest) && filesize($dest) > 0 && (int) filesize($dest) === (int) filesize($src)) {
            continue;
        }
        $dir = dirname($dest);
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            continue;
        }
        // Filesystem only — no network. Ignore failures (permissions).
        @copy($src, $dest);
    }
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
        // Prefer the Phoenix reviews shell so non-Phoenix studios get
        // adopt_phoenix_shell (location header/nav) instead of national chrome.
        $keys[] = 'phoenix/about/reviews/index.html';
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

    if (function_exists('dte_attribution_form_frame')) {
        dte_attribution_form_frame($path);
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

    if (strpos($path, '/email-signature/') === 0 || $path === '/email-signature') {
        dte_serve_email_signature($path);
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

    // A2P legal pages (Terms / SMS Terms) synthesized from the Privacy Policy shell.
    if ($html === '' && $location_match && function_exists('dte_a2p_legal_document_html')) {
        $html = dte_a2p_legal_document_html($location_match);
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
// Soft-load — missing file must not take the whole theme down (WP Engine fatal).
$dte_form_attribution = __DIR__ . '/form-attribution.php';
if (is_readable($dte_form_attribution)) {
    require_once $dte_form_attribution;
} elseif (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('DTE: missing inc/form-attribution.php — inquiry attribution disabled.');
}

add_action('send_headers', 'dte_off_hub_early', -30);
add_action('init', 'dte_purge_offhub_caches_once', 0);
add_action('init', 'dte_purge_west_houston_hub_pricing_once', 0);
add_action('init', 'dte_off_hub_early', 0);
add_action('init', 'dte_ensure_email_signature_webroot_files', 1);
add_action('template_redirect', 'dte_serve_public_request', 0);
add_filter('redirect_canonical', 'dte_skip_template_canonical');
add_filter('user_trailingslashit', 'dte_unslash_permalinks');
add_filter('template_include', 'dte_front_page_template', 99);
