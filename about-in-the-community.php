<?php
/**
 * Template Name: In the Community
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'our-local-dog-training-could-help',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'our-training-method',
    'we-also-offer',
    'educate-empower-elevate-elite',
    'local-dog-trainers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about-in-the-community/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_comm_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_comm_fields(), 'dte_comm_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
