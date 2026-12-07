<?php
/**
 * Template Name: Training
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'training-programs',
    'k9-training',
    'get-your-free-assessment',
    'positive-reinforcement-training',
    'hear-from-our-customers',
    'photo-gallery',
    'our-balanced-theory',
    'in-home-training',
    'off-leash-k9-training',
    'retired-k9-training',
    'educate-empower-elevate-elite',
    'schedule-your-free-in-home-consultation-today',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/training/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_train_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_train_fields(), 'dte_train_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
