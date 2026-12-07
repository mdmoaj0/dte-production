<?php
/**
 * Template Name: Socialization
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'dog-socialization-classes',
    'get-your-free-assessment',
    'when-to-socialize-your-puppy',
    'obedience-dog-training',
    'additional-behavioral-training',
    'socialization-classes',
    'educate-empower-elevate-elite',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/socialization/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_social_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_social_fields(), 'dte_social_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
