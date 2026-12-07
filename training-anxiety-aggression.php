<?php
/**
 * Template Name: Anxiety & Aggression
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'aggressive-dog-training-benefits',
    'understanding-aggressive-behaviors-in-dogs',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'our-personalized-aggressive-dog-behavior-training',
    'additional-training-programs',
    'why-choose-dog-training-elite',
    'educate-empower-elevate-elite',
    'aggressive-dog-training',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/anxiety-aggression/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_anxiety_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_anxiety_fields(), 'dte_anxiety_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
