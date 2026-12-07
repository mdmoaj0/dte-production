<?php
/**
 * Template Name: E-Collar in Dog Training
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
    'e-collar-dog-training',
    'shock-collars-vs-electronic-dog-collars',
    'get-your-free-assessment',
    'photo-gallery',
    'the-role-of-positive-reinforcement',
    'the-dog-training-elite-difference',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about-in-the-community-e-collar/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_ecollar_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_ecollar_fields(), 'dte_ecollar_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
