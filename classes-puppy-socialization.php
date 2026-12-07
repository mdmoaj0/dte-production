<?php
/**
 * Template Name: Puppy Socialization Classes
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'arrow-separator',
    'puppy-socialization-classes',
    'the-importance-of-puppy-socialization',
    'get-your-free-assessment',
    'photo-gallery',
    'benefits-of-early-puppy-socialization-sessions',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/classes-puppy-socialization/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_pupsoc_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_pupsoc_fields(), 'dte_pupsoc_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
