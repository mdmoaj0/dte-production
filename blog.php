<?php
/**
 * Template Name: Blog
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'section-2',
    'get-your-free-assessment',
    'about-dog-training-elite',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/blog/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_blogpage_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_blogpage_fields(), 'dte_blogpg_');
}
$html = dte_enhance_html($html);
$html = dte_render_dynamic_blog($html);
if (function_exists('dte_rewrite_supabase_media_urls')) {
    $html = dte_rewrite_supabase_media_urls($html);
}
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
