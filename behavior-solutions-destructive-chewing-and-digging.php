<?php
/**
 * Template Name: Destructive Chewing and Digging
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'destructive-chewing-and-digging-training',
    'get-your-free-assessment',
    'destructive-training',
    'educate-empower-elevate-elite',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/destructive-chewing-and-digging/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_chewing_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_chewing_fields(), 'dte_chewing_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
