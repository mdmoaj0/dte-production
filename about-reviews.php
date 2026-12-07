<?php
/**
 * Template Name: Reviews
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'hear-from-our-customers',
    'get-your-free-assessment',
    'about-dog-training-elite',
    'educate-empower-elevate-elite',
    'photo-gallery',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about-reviews/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_reviews_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_reviews_fields(), 'dte_reviews_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
