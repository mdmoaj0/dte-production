<?php
/**
 * Template Name: Potty Training
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'dog-potty-training',
    'potty-training-is-where-obedience-begins',
    'hear-from-our-customers',
    'get-your-free-assessment',
    'what-works-potty-training-tips-from-real-trainers',
    'how-we-help-at-dog-training-elite',
    'potty-training',
    'your-puppy-potty-trainer',
    'educate-empower-elevate-elite',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/potty-training/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_potty_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_potty_fields(), 'dte_potty_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
