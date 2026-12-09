<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require 'D:/Klizos/laragon/www/wp-load.php';

$csv = 'c:/Users/mdmoa/.cursor/projects/d-Klizos-laragon-www-wp-content-themes-dogtrainingelite/attachments/e6a3bed2-b62d-4e80-97d7-8d6681509102/404_Report_12.3.2026_1.csv';
$exts = array('.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.ico', '.bmp', '.tif', '.tiff', '.mp4', '.pdf', '.css', '.js', '.woff', '.woff2', '.ttf', '.eot');

$fh = fopen($csv, 'r');
$i = 0;
$out = array();
$current_rests = function_exists('dte_location_page_rests') ? array_flip(dte_location_page_rests()) : array();
$templates = function_exists('dte_template_paths') ? array_flip(dte_template_paths()) : array();

while (($row = fgetcsv($fh)) !== false) {
    $i++;
    if ($i < 8 || empty($row[0])) {
        continue;
    }
    $raw = trim($row[0]);
    $other = (strpos($raw, 'preview.') !== false || strpos($raw, 'free-assessment.') !== false);
    $pathpart = preg_replace('#^https?://#i', '', $raw);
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
    if ($is_asset || $other) {
        continue;
    }
    $trim = rtrim($path, '/');
    if ($trim === '' || $trim === '/,' || $path === '/,') {
        continue;
    }

    $path = ($path === '' || rtrim($path, '/') === '') ? '/' : rtrim($path, '/');
    $path = strtolower($path);
    $local = $path . ($query !== '' ? '?' . $query : '');
    $redir = dte_resolve_redirect($path);
    $qs = array();
    if ($query !== '') {
        parse_str($query, $qs);
    }

    $status = 'Not done';
    $category = 'Still 404';
    $note = '';
    $live = '';

    if ($redir !== '') {
        $status = 'Done';
        $category = '301 redirect';
        $live = $redir;
        $note = 'Old Oak URL now redirects';
    } elseif (isset($qs['post']) || isset($qs['p']) || isset($qs['blog-i']) || isset($qs['author']) || isset($qs['category'])) {
        $status = 'Done';
        $category = 'Blog query';
        $live = $path;
        $note = 'Blog page exists; not a missing template';
    } else {
        $loc = function_exists('dte_match_location_prefix') ? dte_match_location_prefix($path) : null;
        $rest_ok = $loc && ($loc['rest'] === '' || isset($current_rests[$loc['rest']]));
        if (isset($templates[$path]) || $rest_ok) {
            $status = 'Done';
            $category = 'Already live';
            $live = $path;
            $note = 'Route already in the theme';
        } else {
            $status = 'Not done';
            $category = 'Still 404';
            $note = 'Leftover / junk / unmapped city';
        }
    }

    $out[] = array(
        'url'      => 'https://www.dogtrainingelite.com' . $local,
        'path'     => $local,
        'status'   => $status,
        'category' => $category,
        'live'     => $live !== '' ? 'https://www.dogtrainingelite.com' . $live : '',
        'note'     => $note,
        'moz'      => isset($row[5]) ? $row[5] : '',
    );
}
fclose($fh);

$dest = __DIR__ . '/moz_404_pages.json';
file_put_contents($dest, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo count($out) . ' ' . $dest . "\n";
