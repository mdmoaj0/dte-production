<?php
/**
 * Write tools/routes.json for tools/audit_local_site.py.
 * Read-only. Does not change locations, posts, or canonicals.
 */
require dirname(__DIR__, 4) . '/wp-load.php';

$out = array(
    'locations' => array(),
    'posts' => array(),
);

foreach (dte_get_locations() as $location) {
    $out['locations'][] = array(
        'public' => dte_location_public_slug($location),
        'stored' => dte_location_slug($location['path']),
        'path' => $location['path'],
        'city' => $location['city'],
        'name' => $location['name'],
    );
}

$posts = get_posts(array(
    'post_type' => 'post',
    'post_status' => 'publish',
    'numberposts' => 200,
    'ignore_sticky_posts' => true,
));
foreach ($posts as $post) {
    $out['posts'][] = array(
        'slug' => $post->post_name,
        'title' => $post->post_title,
        'dte' => dte_blog_post_is_dte($post) ? 1 : 0,
        'thumb' => get_the_post_thumbnail_url($post, 'large') ?: '',
    );
}

file_put_contents(__DIR__ . '/routes.json', wp_json_encode($out));
echo 'locations=' . count($out['locations']) . ' posts=' . count($out['posts']) . PHP_EOL;
