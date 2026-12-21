<?php

/**
 * Replaces the mirrored /blog article list with published WordPress posts.
 * Card, filter, and pagination markup matches the static page.
 */

function dte_blog_posts_per_page() {
    return 9;
}

function dte_blog_query_value($key) {
    $value = '';
    if (isset($_GET[$key])) {
        $value = wp_unslash($_GET[$key]);
    } elseif (!empty($_SERVER['QUERY_STRING'])) {
        $query = array();
        parse_str(wp_unslash($_SERVER['QUERY_STRING']), $query);
        if (isset($query[$key])) {
            $value = $query[$key];
        }
    }

    if (!is_string($value) || $value === '') {
        return '';
    }

    return sanitize_title($value);
}

function dte_blog_requested_page() {
    // Use ?bp= for list pagination — ?p= collides with WordPress post ID.
    if (isset($_GET['bp'])) {
        return max(1, (int) $_GET['bp']);
    }
    if (isset($_GET['p']) && !isset($_GET['post'])) {
        return max(1, (int) $_GET['p']);
    }

    return 1;
}

function dte_blog_location_match($path = '') {
    if ($path === '' && function_exists('dte_request_path')) {
        $path = dte_request_path();
    }
    if (!function_exists('dte_match_location_prefix')) {
        return null;
    }

    $match = dte_match_location_prefix($path);
    if (!$match || $match['rest'] !== 'blog') {
        return null;
    }

    return $match;
}

function dte_blog_base_path($path = '') {
    $match = dte_blog_location_match($path);
    if ($match && function_exists('dte_location_public_slug')) {
        $slug = dte_location_public_slug($match['location']);
        if ($slug !== '') {
            return '/' . $slug . '/blog';
        }
    }

    return '/blog';
}

function dte_blog_list_href($page, $category, $hash = false) {
    $args = array();
    if ($category !== '') {
        $args['category'] = $category;
    }
    if ($page > 1) {
        $args['bp'] = $page;
    }

    $url = dte_blog_base_path();
    if ($args) {
        $url .= '?' . http_build_query($args, '', '&', PHP_QUERY_RFC3986);
    }
    if ($hash) {
        $url .= '#blog-posts';
    }

    return $url;
}

function dte_matching_close($html, $open_pos, $tag) {
    $open_tag = '<' . $tag;
    $close_tag = '</' . $tag . '>';
    $open_len = strlen($open_tag);
    $close_len = strlen($close_tag);
    $len = strlen($html);
    $depth = 0;
    $i = $open_pos;

    while ($i < $len) {
        $next_open = stripos($html, $open_tag, $i);
        $next_close = stripos($html, $close_tag, $i);
        if ($next_close === false) {
            return false;
        }

        if ($next_open !== false && $next_open < $next_close) {
            $after = substr($html, $next_open + $open_len, 1);
            if ($after === '>' || $after === '' || ctype_space($after)) {
                $depth++;
                $i = $next_open + $open_len;
                continue;
            }
            $i = $next_open + $open_len;
            continue;
        }

        $depth--;
        $i = $next_close + $close_len;
        if ($depth === 0) {
            return $i;
        }
    }

    return false;
}

function dte_replace_div_inner_at($html, $open_pos, $inner) {
    $end = dte_matching_close($html, $open_pos, 'div');
    if ($end === false) {
        return $html;
    }

    $gt = strpos($html, '>', $open_pos);
    if ($gt === false || $gt >= $end) {
        return $html;
    }

    return substr($html, 0, $gt + 1) . $inner . substr($html, $end - strlen('</div>'));
}

function dte_div_open_before($html, $marker) {
    $pos = strpos($html, $marker);
    if ($pos === false) {
        return false;
    }

    $open = strrpos(substr($html, 0, $pos), '<div');
    if ($open === false) {
        return false;
    }

    return $open;
}

function dte_blog_category_terms($post_id) {
    $terms = get_the_terms($post_id, 'category');
    if (!is_array($terms)) {
        return array();
    }

    return $terms;
}

function dte_blog_category_links($post_id) {
    $html = '';
    foreach (dte_blog_category_terms($post_id) as $term) {
        $html .= ' <a class="category" href="' . esc_url(dte_blog_base_path() . '?category=' . $term->slug) . '">' . esc_html($term->name) . '</a> ';
    }

    return $html;
}

function dte_blog_excerpt($post) {
    $raw = trim($post->post_excerpt);
    if ($raw === '') {
        $raw = wp_strip_all_tags(strip_shortcodes($post->post_content));
    }

    return wp_trim_words($raw, 40, '...');
}

/**
 * Point oak/blog image paths at local media or Supabase.
 *
 * @param string $url Raw image URL.
 * @return string
 */
function dte_blog_normalize_image_url($url) {
    $url = trim((string) $url);
    if ($url === '' || strpos($url, 'data:') === 0) {
        return '';
    }

    // Theme /site/media/oak/files/... 404s on production (hashed WP Engine
    // theme dir). Always use Supabase for the image library.
    if (preg_match('#(/oak/files/[^?\"\'\s]+)#i', $url, $match)) {
        $path = $match[1];
        if (function_exists('dte_supabase_media_base')) {
            return rtrim(dte_supabase_media_base(), '/') . $path;
        }
        if (function_exists('dte_media_base')) {
            $media = rtrim((string) dte_media_base(), '/');
            if ($media !== '') {
                return $media . $path;
            }
        }
        return $path;
    }

    return $url;
}

/**
 * Pull slug => card image URLs from the mirrored archive markup before WP replaces it.
 *
 * @param string $html Archive HTML.
 * @return array<string, string>
 */
function dte_blog_extract_mirror_images($html) {
    $map = array();
    if (!is_string($html) || $html === '') {
        return $map;
    }

    if (!preg_match_all('#href=["\'][^"\']*[?&]post=([a-z0-9-]+)[^"\']*["\']#i', $html, $matches, PREG_OFFSET_CAPTURE)) {
        return $map;
    }

    foreach ($matches[1] as $i => $item) {
        $slug = strtolower((string) $item[0]);
        if ($slug === '' || isset($map[$slug])) {
            continue;
        }
        $pos = (int) $matches[0][$i][1];
        $snip = substr($html, max(0, $pos - 1800), 1800);
        if (!preg_match_all('#(?:srcset|src)=["\']([^"\']*oak/files[^"\'?\s]+)["\']#i', $snip, $imgs)) {
            continue;
        }
        $pick = (string) end($imgs[1]);
        foreach (array_reverse($imgs[1]) as $candidate) {
            if (preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $candidate)) {
                $pick = (string) $candidate;
                if (preg_match('/\.(jpe?g|png|gif)$/i', $pick)) {
                    break;
                }
            }
        }
        $normalized = dte_blog_normalize_image_url($pick);
        if ($normalized !== '') {
            $map[$slug] = $normalized;
        }
    }

    return $map;
}

/**
 * Resolve a listing/single featured image for a WP blog post.
 *
 * @param WP_Post              $post          Post.
 * @param array<string, string> $mirror_images Optional slug => URL map from mirrored archive.
 * @return string
 */
function dte_blog_post_image_url($post, $mirror_images = array()) {
    if (!is_object($post)) {
        return '';
    }

    $image = get_the_post_thumbnail_url($post, 'large');
    if (is_string($image) && $image !== '') {
        return dte_blog_normalize_image_url($image);
    }

    $meta = get_post_meta($post->ID, '_dte_blog_image', true);
    if (is_string($meta) && $meta !== '') {
        $normalized = dte_blog_normalize_image_url($meta);
        if ($normalized !== '') {
            return $normalized;
        }
    }

    $slug = strtolower((string) $post->post_name);
    if ($slug !== '' && isset($mirror_images[$slug]) && $mirror_images[$slug] !== '') {
        return $mirror_images[$slug];
    }

    if (is_string($post->post_content) && $post->post_content !== '') {
        if (preg_match_all('#<img\b[^>]+(?:src|nitro-lazy-src)=["\']([^"\']+)["\']#i', $post->post_content, $matches)) {
            foreach ($matches[1] as $src) {
                $normalized = dte_blog_normalize_image_url((string) $src);
                if ($normalized !== '') {
                    return $normalized;
                }
            }
        }
    }

    return '';
}

function dte_blog_card($post, $mirror_images = array()) {
    $permalink = esc_url(dte_blog_base_path() . '?post=' . $post->post_name);
    $title = esc_html(get_the_title($post));
    $date = esc_html(date_i18n('F j, Y', strtotime($post->post_date)));
    $excerpt = esc_html(dte_blog_excerpt($post));
    $image = dte_blog_post_image_url($post, $mirror_images);
    $image_html = '';
    if ($image) {
        $image_html = '<img alt="' . $title . '" src="' . esc_url($image) . '" />';
    }

    $categories = dte_blog_category_links($post->ID);
    $categories_html = '';
    if ($categories !== '') {
        $categories_html = ' <div class="categories">' . $categories . '</div> ';
    }

    return '<div class="col-lg-4 col-md-6 col-12"> <div class="post"> <div class="img"> <picture> ' . $image_html . ' </picture> </div> <div class="details"> <div class="h6 title"> ' . $title . ' </div> <div class="date"> ' . $date . ' </div> <div class="short-post"> <p> ' . $excerpt . ' </p> </div> <div class="details-bottom"> <div class="read-more"> <a href="' . $permalink . '" class="">Read More <i class="fa-solid fa-sharp fa-angle-right"></i></a> </div>' . $categories_html . ' </div> </div> </div> </div>';
}

function dte_blog_cards_html($query, $mirror_images = array()) {
    $html = '';
    foreach ($query->posts as $post) {
        $html .= dte_blog_card($post, $mirror_images);
    }

    return $html;
}

function dte_blog_filter_html($current) {
    $html = '<option value=""' . ($current === '' ? ' selected' : '') . '>Filter by topic</option>';
    $terms = get_categories(
        array(
            'hide_empty' => true,
            'orderby' => 'name',
            'order' => 'ASC',
        )
    );

    foreach ($terms as $term) {
        $selected = $current === $term->slug ? ' selected' : '';
        $html .= ' <option value="' . esc_attr('?category=' . $term->slug) . '"' . $selected . '>' . esc_html($term->name) . '</option>';
    }

    return $html;
}

function dte_blog_pagination_html($page, $pages, $category) {
    if ($pages < 1) {
        $pages = 1;
    }

    $prev_hidden = $page <= 1;
    $next_hidden = $page >= $pages;
    $base = dte_blog_base_path();
    $prev_href = $prev_hidden ? $base . '#' : esc_url(dte_blog_list_href($page - 1, $category, true));
    $next_href = $next_hidden ? $base . '#' : esc_url(dte_blog_list_href($page + 1, $category, true));
    $prev_class = $prev_hidden ? 'pagination-btn hidden d-none' : 'pagination-btn ';
    $next_class = $next_hidden ? 'pagination-btn hidden d-none' : 'pagination-btn ';

    $list = '';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i > 1) {
            $list .= ' <div class="sep">|</div> ';
        }
        $active = $i === $page ? 'page active' : 'page ';
        $list .= '<a class="' . $active . '" href="' . esc_url(dte_blog_list_href($i, $category)) . '">' . $i . '</a>';
    }

    return '<div class="col-auto"> <a href="' . $prev_href . '" class="' . $prev_class . '"' . ($prev_hidden ? '' : ' aria-label="Go to previous blog posts page"') . '><i class="fa-solid fa-sharp fa-chevron-left"></i></a> </div> <div class="col-auto"> <div class="page-list"> ' . $list . ' </div> </div> <div class="col-auto"> <a href="' . $next_href . '" class="' . $next_class . '" aria-label="Go to next blog posts page"><i class="fa-solid fa-sharp fa-chevron-right"></i></a> </div>';
}

function dte_blog_query($category, $page) {
    $args = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => dte_blog_posts_per_page(),
        'paged' => $page,
        'ignore_sticky_posts' => true,
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => array(
            array(
                'key' => '_dte_managed_blog',
                'compare' => 'NOT EXISTS',
            ),
        ),
    );

    if ($category !== '') {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'category',
                'field' => 'slug',
                'terms' => $category,
            ),
        );
    }

    $query = new WP_Query($args);
    $pages = (int) $query->max_num_pages;
    if ($pages > 0 && $page > $pages) {
        $args['paged'] = $pages;
        $query = new WP_Query($args);
    }

    return $query;
}

function dte_apply_blog_list($html, $category, $page) {
    $query = dte_blog_query($category, $page);
    $resolved_page = max(1, (int) $query->query_vars['paged']);
    $mirror_images = dte_blog_extract_mirror_images($html);

    $posts_open = dte_div_open_before($html, 'id="blog-posts"');
    if ($posts_open !== false) {
        $html = dte_replace_div_inner_at($html, $posts_open, dte_blog_cards_html($query, $mirror_images));
    }

    $pager_open = dte_div_open_before($html, 'class="row wi-blog-pagination"');
    if ($pager_open !== false) {
        $html = dte_replace_div_inner_at($html, $pager_open, dte_blog_pagination_html($resolved_page, (int) $query->max_num_pages, $category));
    }

    $select = strpos($html, 'name="topic"');
    if ($select !== false) {
        $gt = strpos($html, '>', $select);
        $close = strpos($html, '</select>', $select);
        if ($gt !== false && $close !== false && $gt < $close) {
            $html = substr($html, 0, $gt + 1) . dte_blog_filter_html($category) . substr($html, $close);
        }
    }

    wp_reset_postdata();

    return $html;
}

function dte_blog_replace_section_containing($html, $marker, $replacement) {
    $marker_pos = stripos($html, $marker);
    if ($marker_pos === false || !preg_match_all('/<section\b[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
        return $html;
    }

    $chosen = null;
    foreach ($matches[0] as $match) {
        $open = $match[1];
        if ($open > $marker_pos) {
            break;
        }
        $end = dte_matching_close($html, $open, 'section');
        if ($end !== false && $end > $marker_pos) {
            $chosen = array($open, $end);
        }
    }

    if ($chosen === null) {
        return $html;
    }

    return substr($html, 0, $chosen[0]) . $replacement . substr($html, $chosen[1]);
}

function dte_blog_oak_hero_html($title, $date, $excerpt, $image, $alt, $back_url) {
    $img = '';
    if ($image !== '') {
        $img = '<div class="col-lg-6 img-col"><div class="img"><img src="' . esc_url($image) . '" alt="' . esc_attr($alt) . '" style="object-position: center;"></div></div>';
    }

    $details = $excerpt !== '' ? '<div class="details"><p>' . esc_html($excerpt) . '</p></div>' : '';

    return '<section class="nv3-hero-primary-cluster hero-section color-gray include-form- include-spanish- exclude-btns-" style="--color: gray;">'
        . '<div class="container"><div class="row"><div class="col-lg col-12 content-col">'
        . '<a class="wi-underline-arrow-link color-var(--secondary-content-color) line-color-var(--primary-content-color) hover-1 hover-color-var(--primary-content-color) back-link" href="' . esc_url($back_url) . '" title="" style="--color: var(--secondary-content-color); --line-color: var(--primary-content-color); --hover-color: var(--primary-content-color);">'
        . '<i class="fa-regular fa-sharp fa-angle-left"></i><div class="text">Back to All Posts</div></a>'
        . '<div class="headings"><h2 class="sub intro"></h2><h3 class="heading">' . esc_html($title) . '</h3>'
        . ($date !== '' ? '<h4 class="sub subheading text-quaternary">' . esc_html($date) . '</h4>' : '')
        . $details
        . '</div><div class="spanish-link-wrapper"></div><div class="btns-col" style="gap: 1rem;"></div>'
        . '</div>' . $img . '</div></div></section>';
}

function dte_blog_oak_long_post_html($body, $back_url) {
    if (strpos($body, 'wi-blog-long-post') !== false) {
        return $body;
    }

    return '<section class="wi-blog-long-post"><div class="container"><div class="row"><div class="col-xl-8 long-post">'
        . $body
        . '<div class="col-12 mt-10"><a class="back-link" href="' . esc_url($back_url) . '"><i class="fa-solid fa-sharp fa-chevron-left"></i>Back to All Posts</a></div>'
        . '</div></div></div></section>';
}

function dte_blog_apply_oak_single($html, $title, $date, $excerpt, $image, $alt, $body, $back_url) {
    $html = dte_blog_replace_section_containing($html, 'nv3-hero-primary-cluster hero-section', dte_blog_oak_hero_html($title, $date, $excerpt, $image, $alt, $back_url));
    $html = dte_blog_replace_section_containing($html, 'id="blog-posts"', dte_blog_oak_long_post_html($body, $back_url));
    $html = preg_replace('/<title>.*?<\/title>/i', '<title>' . esc_html($title) . '</title>', $html, 1);

    return $html;
}

function dte_blog_reading_minutes( $post ) {
    $words = str_word_count( wp_strip_all_tags( (string) $post->post_content ) );

    return max( 1, (int) ceil( $words / 220 ) );
}

function dte_blog_post_href( $post ) {
    $slug = is_object( $post ) ? $post->post_name : sanitize_title( (string) $post );
    $base = function_exists( 'dte_blog_base_path' ) ? dte_blog_base_path() : '/blog';

    return home_url( $base . '?post=' . rawurlencode( $slug ) );
}

function dte_blog_post_is_dte($post) {
    if (!is_object($post)) {
        return false;
    }

    if (get_post_meta($post->ID, '_dte_managed_blog', true) === '1') {
        return false;
    }

    if (get_post_meta($post->ID, '_dte_blog_post', true) === '1') {
        return true;
    }

    $haystack = strtolower($post->post_title . ' ' . $post->post_excerpt . ' ' . $post->post_content);
    if (preg_match('/endocannabinoid|holistic magnified|tincture|terpene|\bcbd\b|cannabinoid/', $haystack)) {
        return false;
    }

    return (bool) preg_match('/\bdog\b|\bpuppy\b|\bcanine\b|\bk9\b/', $haystack);
}

function dte_blog_has_dte_posts() {
    static $has = null;
    if ($has !== null) {
        return $has;
    }

    $posts = get_posts(
        array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => 50,
            'ignore_sticky_posts' => true,
        )
    );
    foreach ($posts as $post) {
        if (dte_blog_post_is_dte($post)) {
            $has = true;
            return true;
        }
    }

    $has = false;
    return false;
}

function dte_blog_swap_foreign_place($text, $place) {
    if (!is_string($text) || $text === '' || $place === '' || stripos($place, 'Austin') !== false) {
        return $text;
    }

    $text = str_ireplace('in Austin, TX', 'in ' . $place, $text);
    $text = str_ireplace('Austin, TX', $place, $text);

    return $text;
}

function dte_blog_location_place_label($location) {
    if (!is_array($location)) {
        return '';
    }
    if (function_exists('dte_location_place')) {
        $place = trim((string) dte_location_place($location));
        if ($place !== '') {
            return $place;
        }
    }
    $city = trim((string) $location['city']);
    $state = strtoupper(trim((string) $location['state']));
    if ($city !== '' && $state !== '') {
        return $city . ', ' . $state;
    }

    return $city;
}

function dte_apply_blog_single($html, $post) {
    $title = wp_strip_all_tags(get_the_title($post));
    $match = function_exists('dte_blog_location_match') ? dte_blog_location_match() : null;
    if ($match && !empty($match['location'])) {
        $title = dte_blog_swap_foreign_place($title, dte_blog_location_place_label($match['location']));
    }
    $image = dte_blog_post_image_url($post);
    $thumb_id = get_post_thumbnail_id($post);
    $alt = $thumb_id ? get_post_meta($thumb_id, '_wp_attachment_image_alt', true) : '';
    if (!is_string($alt) || $alt === '') {
        $alt = $title;
    }

    return dte_blog_apply_oak_single(
        $html,
        $title,
        get_the_date('F j, Y', $post),
        dte_blog_excerpt($post),
        is_string($image) ? $image : '',
        $alt,
        apply_filters('the_content', $post->post_content),
        home_url(dte_blog_base_path())
    );
}

function dte_blog_find_post($slug) {
    if ($slug === '') {
        return null;
    }

    $posts = get_posts(
        array(
            'name' => $slug,
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => 1,
            'ignore_sticky_posts' => true,
        )
    );

    return $posts ? $posts[0] : null;
}

function dte_legacy_blog_post_html($slug) {
    return dte_location_blog_single_document(null, $slug);
}

function dte_blog_slug_ok($slug) {
    return (bool) preg_match('/^[a-z0-9-]{1,200}$/', (string) $slug);
}

function dte_blog_cache_file($location_slug, $post_slug) {
    $location_slug = sanitize_title($location_slug);
    $post_slug = sanitize_title($post_slug);
    if ($location_slug === '' || $post_slug === '') {
        return '';
    }

    return get_template_directory() . '/site/cache/blog/' . $location_slug . '/' . $post_slug . '.html';
}

function dte_blog_cache_read($location_slug, $post_slug) {
    $file = dte_blog_cache_file($location_slug, $post_slug);
    if ($file === '' || !is_readable($file)) {
        return '';
    }

    $html = file_get_contents($file);
    if (!is_string($html) || strpos($html, 'wi-blog-long-post') === false) {
        return '';
    }

    return $html;
}

function dte_blog_cache_write($location_slug, $post_slug, $html) {
    $file = dte_blog_cache_file($location_slug, $post_slug);
    if ($file === '' || strpos($html, 'wi-blog-long-post') === false) {
        return;
    }

    $dir = dirname($file);
    if (!is_dir($dir) && !wp_mkdir_p($dir)) {
        return;
    }

    file_put_contents($file, $html, LOCK_EX);
}

function dte_blog_fetch_url($url, $hops = 0) {
    if ($hops > 3) {
        return '';
    }

    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 20,
            'redirection' => 0,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
        )
    );
    if (is_wp_error($response)) {
        return '';
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code >= 300 && $code < 400) {
        $location = wp_remote_retrieve_header($response, 'location');
        if (!is_string($location) || $location === '' || strpos($location, 'post=') === false) {
            return '';
        }
        if (strpos($location, 'http') !== 0) {
            $location = 'https://dogtrainingelite.com' . $location;
        }
        return dte_blog_fetch_url($location, $hops + 1);
    }

    $body = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !is_string($body) || strpos($body, 'wi-blog-long-post') === false) {
        return '';
    }

    return $body;
}

function dte_location_blog_single_urls($location, $slug) {
    $urls = array();
    $public = '';
    $stored = '';
    if (is_array($location)) {
        $public = function_exists('dte_location_public_slug') ? dte_location_public_slug($location) : dte_location_slug($location['path']);
        $stored = dte_location_slug($location['path']);
    }

    if ($public !== '') {
        $urls[] = 'https://dogtrainingelite.com/' . rawurlencode($public) . '/blog?post=' . rawurlencode($slug);
    }
    if ($stored !== '' && $stored !== $public) {
        $urls[] = 'https://dogtrainingelite.com/' . rawurlencode($stored) . '/blog?post=' . rawurlencode($slug);
    }

    return array_values(array_unique($urls));
}

function dte_location_blog_single_document($location, $slug) {
    if (!dte_blog_slug_ok($slug)) {
        return '';
    }

    $cache_slug = is_array($location) && function_exists('dte_location_public_slug')
        ? dte_location_public_slug($location)
        : 'national';
    if ($cache_slug === '') {
        $cache_slug = 'national';
    }

    $cached = dte_blog_cache_read($cache_slug, $slug);
    if ($cached !== '') {
        return $cached;
    }

    foreach (dte_location_blog_single_urls($location, $slug) as $url) {
        $body = dte_blog_fetch_url($url);
        if ($body === '') {
            continue;
        }
        dte_blog_cache_write($cache_slug, $slug, $body);
        return $body;
    }

    list($source_slug, $fallback) = dte_blog_find_cached_single($slug, $cache_slug);
    if ($fallback === '') {
        return '';
    }

    $retargeted = dte_blog_retarget_single($fallback, $source_slug, $location);
    if ($retargeted !== '' && is_array($location)) {
        dte_blog_cache_write($cache_slug, $slug, $retargeted);
    }

    return $retargeted;
}

function dte_blog_find_cached_single($slug, $skip_slug) {
    $root = get_template_directory() . '/site/cache/blog';
    if (!is_dir($root)) {
        return array('', '');
    }

    $prefer = array('phoenix', 'national', 'mesa', 'austin');
    $dirs = array();
    foreach (scandir($root) as $dir) {
        if ($dir === '.' || $dir === '..' || $dir === $skip_slug) {
            continue;
        }
        if (is_dir($root . '/' . $dir)) {
            $dirs[] = $dir;
        }
    }
    usort(
        $dirs,
        static function ($left, $right) use ($prefer) {
            $left_rank = array_search($left, $prefer, true);
            $right_rank = array_search($right, $prefer, true);
            $left_rank = $left_rank === false ? 99 : $left_rank;
            $right_rank = $right_rank === false ? 99 : $right_rank;
            if ($left_rank === $right_rank) {
                return strcmp($left, $right);
            }
            return $left_rank - $right_rank;
        }
    );

    foreach ($dirs as $dir) {
        $html = dte_blog_cache_read($dir, $slug);
        if ($html !== '') {
            return array($dir, $html);
        }
    }

    return array('', '');
}

function dte_blog_location_labels($location) {
    $labels = array();
    if (!is_array($location)) {
        return $labels;
    }

    $name = trim((string) $location['name']);
    $city = trim((string) $location['city']);
    $state = strtoupper(trim((string) $location['state']));
    $phone = trim((string) $location['phone']);
    if ($name !== '') {
        $labels['name'] = $name;
    }
    if ($city !== '' && $state !== '') {
        $labels['place'] = $city . ', ' . $state;
    }
    if ($name !== '' && $state !== '') {
        $labels['brand_place'] = $name . ', ' . $state;
    }
    if ($city !== '') {
        $labels['city'] = $city;
    }
    if ($city === 'Austin') {
        $labels['metro'] = 'Austin Metro';
    }
    if ($phone !== '') {
        $labels['phone'] = $phone;
    }

    return $labels;
}

function dte_blog_retarget_single($html, $source_slug, $target) {
    if (!is_array($target)) {
        return $html;
    }

    $source = ($source_slug !== '' && $source_slug !== 'national' && function_exists('dte_get_location_by_slug'))
        ? dte_get_location_by_slug($source_slug)
        : null;
    if (!is_array($source)) {
        return dte_blog_localize_single($html, $target);
    }

    $from = dte_blog_location_labels($source);
    $to = dte_blog_location_labels($target);
    $replacements = array();
    foreach (array('brand_place', 'name', 'place', 'metro', 'city', 'phone') as $key) {
        if (!empty($from[$key]) && !empty($to[$key]) && $from[$key] !== $to[$key]) {
            $replacements[$from[$key]] = $to[$key];
        }
    }
    if (!empty($from['metro']) && !empty($to['city']) && $from['metro'] !== $to['city']) {
        $replacements[$from['metro']] = $to['city'];
    }
    uksort(
        $replacements,
        static function ($left, $right) {
            return strlen($right) - strlen($left);
        }
    );
    if ($replacements) {
        $html = str_replace(array_keys($replacements), array_values($replacements), $html);
    }

    $from_slug = function_exists('dte_location_public_slug') ? dte_location_public_slug($source) : '';
    $to_slug = function_exists('dte_location_public_slug') ? dte_location_public_slug($target) : '';
    if ($from_slug !== '' && $to_slug !== '' && $from_slug !== $to_slug) {
        $html = str_replace(
            array('/' . $from_slug . '/', '/' . $from_slug . '?', '/' . $from_slug . '"', '/' . $from_slug . "'"),
            array('/' . $to_slug . '/', '/' . $to_slug . '?', '/' . $to_slug . '"', '/' . $to_slug . "'"),
            $html
        );
    }

    $from_phone = isset($from['phone']) ? preg_replace('/[^\d+]/', '', $from['phone']) : '';
    $to_phone = isset($to['phone']) ? preg_replace('/[^\d+]/', '', $to['phone']) : '';
    if ($from_phone !== '' && $to_phone !== '' && $from_phone !== $to_phone) {
        $html = str_replace('tel:' . $from_phone, 'tel:' . $to_phone, $html);
    }

    return $html;
}

function dte_blog_candidate_slugs($slug) {
    $slugs = array($slug);
    $post = dte_blog_find_post($slug);
    if ($post) {
        $slugs[] = $post->post_name;
        $slugs[] = sanitize_title($post->post_title);
    }

    $unique = array();
    foreach ($slugs as $try) {
        if (dte_blog_slug_ok($try)) {
            $unique[$try] = $try;
        }
    }

    return array_values($unique);
}

function dte_blog_national_urls($slug) {
    $query = 'blog?post=' . rawurlencode($slug);
    return array(
        'https://dogtrainingelite.com/' . $query,
        'https://www.dogtrainingelite.com/' . $query,
    );
}

function dte_blog_designed_document($slug) {
    foreach (dte_blog_candidate_slugs($slug) as $try) {
        $cached = dte_blog_cache_read('national', $try);
        if ($cached !== '') {
            return $cached;
        }

        foreach (dte_blog_national_urls($try) as $url) {
            $body = dte_blog_fetch_url($url);
            if ($body === '') {
                continue;
            }
            dte_blog_cache_write('national', $try, $body);
            if ($try !== $slug) {
                dte_blog_cache_write('national', $slug, $body);
            }
            return $body;
        }
    }

    return '';
}

function dte_blog_localize_single($html, $location) {
    if (!is_array($location)) {
        return $html;
    }

    $name = trim((string) $location['name']);
    $city = trim((string) $location['city']);
    $state = strtoupper(trim((string) $location['state']));
    $place = dte_blog_location_place_label($location);
    if ($place === '') {
        $place = $city;
        if ($state !== '') {
            $place .= ($place !== '' ? ', ' : '') . $state;
        }
    }
    $is_gb = function_exists('dte_location_is_green_bay_market') && dte_location_is_green_bay_market($location);
    $brand = $name !== '' ? $name : ('Dog Training Elite ' . $city);
    $suffix = $brand;
    if (!$is_gb && $state !== '' && !preg_match('/,\s*[A-Z]{2}$/', $suffix)) {
        $suffix .= ', ' . $state;
    }

    if ($suffix !== '') {
        $html = preg_replace_callback(
            '/<title>(.*?)<\/title>/is',
            static function ($m) use ($suffix, $is_gb) {
                $inner = wp_strip_all_tags($m[1]);
                if ($is_gb) {
                    $inner = str_replace('Northeast Wisconsin, WI', 'Northeast Wisconsin', $inner);
                }
                if (stripos($inner, $suffix) === false && stripos($inner, 'Dog Training Elite') === false) {
                    $sep = preg_match('/[?!.]\s*$/', $inner) ? ' ' : '. ';
                    $inner .= $sep . $suffix;
                }
                if ($is_gb) {
                    $inner = preg_replace('/([?!])\s*\./', '$1', $inner);
                }
                return '<title>' . esc_html($inner) . '</title>';
            },
            $html,
            1
        );
    }

    if ($brand !== '') {
        $html = preg_replace(
            '/professional trainers like Dog Training Elite(?: [^<.,]*)?/i',
            'professional trainers like ' . esc_html($brand),
            $html,
            1
        );
    }

    if (stripos($place, 'Austin') === false && $place !== '') {
        $html = preg_replace_callback(
            '#<(title|h1|h2|h3|h4|h5|h6)\b([^>]*)>(.*?)</\1>#is',
            static function ( $m ) use ( $place ) {
                return '<' . $m[1] . $m[2] . '>' . dte_blog_swap_foreign_place($m[3], $place) . '</' . $m[1] . '>';
            },
            $html
        );
        if ( ! is_string( $html ) ) {
            $html = '';
        }
        $html = preg_replace_callback(
            '#(<meta\b[^>]+(?:property|name)=["\'](?:og:title|twitter:title)["\'][^>]+content=")([^"]*)(")#i',
            static function ($m) use ($place) {
                return $m[1] . esc_attr(dte_blog_swap_foreign_place(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), $place)) . $m[3];
            },
            $html
        );
        if ( ! is_string( $html ) ) {
            $html = '';
        }
    }

    $phone = trim((string) $location['phone']);
    if ($phone !== '') {
        $html = preg_replace(
            '#href="tel:[^"]+"#',
            'href="tel:' . esc_attr(preg_replace('/[^\d+]/', '', $phone)) . '"',
            $html
        );
    }

    unset($place);
    return $html;
}

function dte_blog_finish_single($single, $slug) {
    if ($single === '' || strpos($single, 'wi-blog-long-post') === false) {
        return '';
    }

    unset($slug);

    if (function_exists('dte_enhance_html') && strpos($single, 'id="dte-site-fonts"') === false) {
        $single = dte_enhance_html($single);
    } elseif (function_exists('dte_pin_oak_theme_assets')) {
        // Cached/fetched singles can already be enhanced but still point at a
        // missing Oak build (e.g. live 303 CSS that is not on Supabase).
        $single = dte_pin_oak_theme_assets($single);
        if (function_exists('dte_rewrite_supabase_media_urls')) {
            $single = dte_rewrite_supabase_media_urls($single);
        }
    }

    return $single;
}

function dte_blog_collect_post_slugs($html) {
    $slugs = array();
    if (!is_string($html) || $html === '') {
        return $slugs;
    }

    if (preg_match_all('/[?&]post=([a-z0-9-]{1,200})/', $html, $matches)) {
        foreach ($matches[1] as $slug) {
            $slugs[$slug] = $slug;
        }
    }

    return array_values($slugs);
}

function dte_blog_same_post_set($left, $right) {
    $left = is_array($left) ? $left : array();
    $right = is_array($right) ? $right : array();
    sort($left);
    sort($right);

    return $left === $right;
}

function dte_blog_archive_cache_slug($location) {
    if (!is_array($location)) {
        return 'national';
    }

    $slug = function_exists('dte_location_public_slug') ? dte_location_public_slug($location) : '';

    return $slug !== '' ? $slug : 'national';
}

function dte_blog_archive_cache_file($location_slug, $page) {
    $location_slug = sanitize_title($location_slug);
    $page = (int) $page;
    if ($location_slug === '' || $page < 2) {
        return '';
    }

    return get_template_directory() . '/site/cache/blog/' . $location_slug . '/page-' . $page . '.html';
}

function dte_blog_archive_cache_read($location_slug, $page) {
    $file = dte_blog_archive_cache_file($location_slug, $page);
    if ($file === '' || !is_readable($file)) {
        return '';
    }

    $html = file_get_contents($file);
    if (!is_string($html) || strpos($html, 'id="blog-posts"') === false) {
        return '';
    }

    return $html;
}

function dte_blog_archive_cache_write($location_slug, $page, $html) {
    $file = dte_blog_archive_cache_file($location_slug, $page);
    if ($file === '' || !is_string($html) || strpos($html, 'id="blog-posts"') === false) {
        return;
    }

    $dir = dirname($file);
    if (!is_dir($dir) && !wp_mkdir_p($dir)) {
        return;
    }

    file_put_contents($file, $html, LOCK_EX);
}

function dte_blog_fetch_archive($url) {
    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 20,
            'redirection' => 0,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
        )
    );
    if (is_wp_error($response)) {
        return '';
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !is_string($body) || strpos($body, 'id="blog-posts"') === false) {
        return '';
    }

    return $body;
}

function dte_blog_archive_urls($location, $page) {
    $page = (int) $page;
    $urls = array();
    if (is_array($location)) {
        $public = function_exists('dte_location_public_slug') ? dte_location_public_slug($location) : '';
        $stored = function_exists('dte_location_slug') ? dte_location_slug($location['path']) : '';
        if ($public !== '') {
            $urls[] = 'https://dogtrainingelite.com/' . rawurlencode($public) . '/blog?bp=' . $page;
        }
        if ($stored !== '' && $stored !== $public) {
            $urls[] = 'https://dogtrainingelite.com/' . rawurlencode($stored) . '/blog?bp=' . $page;
        }
    } else {
        $urls[] = 'https://dogtrainingelite.com/blog?bp=' . $page;
    }

    return array_values(array_unique($urls));
}

/**
 * Mirrored blog archive for page 2 and later.
 *
 * Page 1 stays on the mirrored index. Later pages use a saved copy when it
 * lists different articles, and otherwise the same public archive URL the
 * article cache already uses. Out-of-range pages that repeat page 1 are ignored.
 *
 * @param array<string, mixed>|null $location Location row, or null for /blog.
 * @param int                       $page     Requested page.
 * @param string                    $page_one_html Rendered page 1, used to detect repeats.
 * @return string
 */
function dte_blog_archive_document($location, $page, $page_one_html) {
    $page = (int) $page;
    if ($page < 2) {
        return '';
    }

    $cache_slug = dte_blog_archive_cache_slug($location);
    $page_one_slugs = dte_blog_collect_post_slugs($page_one_html);
    $cached = dte_blog_archive_cache_read($cache_slug, $page);
    if ($cached !== '') {
        $cached_slugs = dte_blog_collect_post_slugs($cached);
        if ($cached_slugs !== array() && !dte_blog_same_post_set($cached_slugs, $page_one_slugs)) {
            return $cached;
        }
    }

    foreach (dte_blog_archive_urls($location, $page) as $url) {
        $body = dte_blog_fetch_archive($url);
        if ($body === '') {
            continue;
        }
        $slugs = dte_blog_collect_post_slugs($body);
        if ($slugs === array() || dte_blog_same_post_set($slugs, $page_one_slugs)) {
            continue;
        }
        dte_blog_archive_cache_write($cache_slug, $page, $body);
        return $body;
    }

    return '';
}

function dte_blog_finish_archive($html) {
    if ($html === '' || strpos($html, 'id="blog-posts"') === false) {
        return '';
    }

    if (function_exists('dte_enhance_html') && strpos($html, 'id="dte-site-fonts"') === false) {
        $html = dte_enhance_html($html);
    }

    return $html;
}

function dte_blog_skip_page_cache() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    if (!headers_sent()) {
        nocache_headers();
        header('Cache-Control: no-cache, must-revalidate, max-age=0');
        header('X-Cacheable: NO');
    }
}

function dte_render_dynamic_blog($html) {
    dte_blog_skip_page_cache();
    $slug = dte_blog_query_value('post');
    $match = dte_blog_location_match();

    if ($slug !== '') {
        dte_blog_skip_page_cache();
        $post = dte_blog_find_post($slug);
        if ($post && dte_blog_post_is_dte($post) && strpos($html, 'id="blog-posts"') !== false) {
            $html = dte_apply_blog_single($html, $post);
            if ($match) {
                $html = dte_blog_localize_single($html, $match['location']);
            }
            return $html;
        }

        if ($match) {
            $single = dte_location_blog_single_document($match['location'], $slug);
            $done = dte_blog_finish_single($single, $slug);
            if ($done !== '') {
                return $done;
            }
        } else {
            $designed = dte_blog_designed_document($slug);
            $done = dte_blog_finish_single($designed, $slug);
            if ($done !== '') {
                return $done;
            }
        }

        if ($match) {
            $national = dte_blog_cache_read('national', $slug);
            $target = home_url($national !== '' ? '/blog?post=' . rawurlencode($slug) : '/blog');
            wp_redirect($target, 301);
            exit;
        }

        wp_redirect(home_url('/blog'), 302);
        exit;
    }

    $page = dte_blog_requested_page();

    // Location blogs: apply WP list before any mirror-archive redirect (that
    // redirect was forcing page 2–10 back to page 1).
    if ($match) {
        if (function_exists('dte_blog_apply_assigned_list') && dte_blog_location_list_is_assigned($match['location'])) {
            return dte_blog_apply_assigned_list($html, $match['location']);
        }
        if (strpos($html, 'id="blog-posts"') !== false && dte_blog_has_dte_posts()) {
            return dte_apply_blog_list($html, dte_blog_query_value('category'), $page);
        }
        return $html;
    }

    $mirror_archive = !dte_blog_has_dte_posts();
    if ($slug === '' && $page > 1 && $mirror_archive && strpos($html, 'id="blog-posts"') !== false) {
        $archive = dte_blog_finish_archive(dte_blog_archive_document(null, $page, $html));
        if ($archive !== '') {
            return $archive;
        }

        wp_redirect(home_url(dte_blog_list_href(0, dte_blog_query_value('category'))), 302);
        exit;
    }

    if (strpos($html, 'id="blog-posts"') === false) {
        return $html;
    }

    if (!dte_blog_has_dte_posts()) {
        return $html;
    }

    return dte_apply_blog_list($html, dte_blog_query_value('category'), dte_blog_requested_page());
}
