<?php
/**
 * Template Name: Excessive Barking
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'excessive-barking-training',
    'get-your-free-assessment',
    'excessive-barking',
    'educate-empower-elevate-elite',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/excessive-barking/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_barking_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_barking_fields(), 'dte_barking_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
