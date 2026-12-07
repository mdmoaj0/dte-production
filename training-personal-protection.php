<?php
/**
 * Template Name: Personal Protection
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'protection-dog-training-benefits',
    'we-focus-on-protection-not-aggression',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'how-we-train-personal-protection-dogs',
    'additional-training-programs',
    'why-choose-dte-for-protection-dog-training',
    'educate-empower-elevate-elite',
    'protection-dog-training',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/personal-protection/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_protect_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_protect_fields(), 'dte_protect_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
