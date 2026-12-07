<?php
/**
 * Template Name: Fear & Reactiveness
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'the-best-reactive-dog-trainers',
    'get-your-free-assessment',
    'fear-and-reactiveness',
    'educate-empower-elevate-elite',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/fear-and-reactiveness/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_fear_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_fear_fields(), 'dte_fear_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
