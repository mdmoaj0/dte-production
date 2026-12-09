<?php
/**
 * Classify Moz 4xx rows against local theme redirects (pages only).
 */

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require 'D:/Klizos/laragon/www/wp-load.php';

$csv = 'c:/Users/mdmoa/.cursor/projects/d-Klizos-laragon-www-wp-content-themes-dogtrainingelite/attachments/e6a3bed2-b62d-4e80-97d7-8d6681509102/404_Report_12.3.2026_1.csv';
$exts = array('.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.ico', '.bmp', '.tif', '.tiff', '.mp4', '.pdf', '.css', '.js', '.woff', '.woff2', '.ttf', '.eot');

$fh = fopen($csv, 'r');
$i = 0;
$skip_asset = 0;
$skip_host = 0;
$skip_junk = 0;
$pages = array();

while (($row = fgetcsv($fh)) !== false) {
    $i++;
    if ($i < 8 || empty($row[0])) {
        continue;
    }
    $raw = trim($row[0]);
    $other = (strpos($raw, 'preview.') !== false || strpos($raw, 'free-assessment.') !== false);
    $pathpart = $raw;
    $pathpart = preg_replace('#^https?://#i', '', $pathpart);
    $pathpart = str_replace(
        array('www.dogtrainingelite.com', 'preview.dogtrainingelite.com', 'free-assessment.dogtrainingelite.com', 'dogtrainingelite.com'),
        '',
        $pathpart
    );
    if ($pathpart === '' || $pathpart[0] !== '/') {
        $pathpart = '/' . ltrim($pathpart, '/');
    }
    $bits = wp_parse_url('http://x' . $pathpart);
    $path = rawurldecode(isset($bits['path']) ? $bits['path'] : '/');
    $query = isset($bits['query']) ? $bits['query'] : '';
    $low = strtolower($path);
    $is_asset = (strpos($low, '/oak/') !== false || strpos($low, '/files/') !== false);
    foreach ($exts as $ext) {
        if (substr($low, -strlen($ext)) === $ext) {
            $is_asset = true;
            break;
        }
    }
    if ($is_asset) {
        $skip_asset++;
        continue;
    }
    if ($other) {
        $skip_host++;
        continue;
    }
    $trim = rtrim($path, '/');
    if ($trim === '' || $trim === '/,' || $path === '/,') {
        $skip_junk++;
        continue;
    }
    $pages[] = array(
        'path'  => ($path === '' || rtrim($path, '/') === '') ? '/' : rtrim($path, '/'),
        'query' => $query,
        'moz'   => isset($row[5]) ? $row[5] : '',
        'raw'   => $raw,
    );
}
fclose($fh);

$fixed = array();
$already = array();
$still = array();
$no_need_query = array();
$no_need_blog_waf = array();

$current_rests = function_exists('dte_location_page_rests') ? array_flip(dte_location_page_rests()) : array();
$templates = function_exists('dte_template_paths') ? array_flip(dte_template_paths()) : array();

foreach ($pages as $item) {
    $path = strtolower($item['path']);
    $query = $item['query'];
    $redir = dte_resolve_redirect($path);

    $qs = array();
    if ($query !== '') {
        parse_str($query, $qs);
    }

    if ($redir !== '') {
        $fixed[] = $path . ($query !== '' ? '?' . $query : '') . ' => ' . $redir;
        continue;
    }

    // Live blog query shape — hub exists; old p=/blog-i= don't need a unique page.
    if (isset($qs['post']) || isset($qs['p']) || isset($qs['blog-i']) || isset($qs['author']) || isset($qs['category'])) {
        $no_need_blog_waf[] = $path . '?' . $query;
        continue;
    }

    $is_template = isset($templates[$path]);
    $loc = function_exists('dte_match_location_prefix') ? dte_match_location_prefix($path) : null;
    $rest_ok = $loc && ($loc['rest'] === '' || isset($current_rests[$loc['rest']]));

    if ($is_template || $rest_ok) {
        $already[] = $path;
        continue;
    }

    $still[] = $path . ($query !== '' ? '?' . $query : '');
}

echo "csv_page_rows " . count($pages) . "\n";
echo "skip_asset $skip_asset\n";
echo "skip_other_host $skip_host\n";
echo "skip_junk $skip_junk\n";
echo "FIXED_REDIRECT " . count($fixed) . "\n";
echo "ALREADY_LIVE_PATH " . count($already) . "\n";
echo "NO_NEED_BLOG_QUERY " . count($no_need_blog_waf) . "\n";
echo "STILL_MISSING " . count($still) . "\n";

echo "\n==== FIXED (sample) ====\n";
foreach (array_slice($fixed, 0, 40) as $line) {
    echo $line . "\n";
}
echo "\n==== ALREADY LIVE ====\n";
foreach (array_slice($already, 0, 40) as $line) {
    echo $line . "\n";
}
echo "\n==== NO NEED (blog/query) ====\n";
foreach ($no_need_blog_waf as $line) {
    echo $line . "\n";
}
echo "\n==== STILL MISSING ====\n";
foreach ($still as $line) {
    echo $line . "\n";
}
