<?php
/**
 * Template Name: About
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'in-home-dog-training',
    'about-dog-training-elite',
    'get-your-free-assessment',
    'our-values',
    'hear-from-our-customers',
    'photo-gallery',
    'our-balanced-methods',
    'in-house-puppy-training',
    'benefits-of-training',
    'educate-empower-elevate-elite',
    'in-home-dog-training-2',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_about_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_about_fields(), 'dte_about_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
