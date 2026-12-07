<?php
/**
 * Template Name: Separation Anxiety
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'separation-anxiety-training-for-dogs',
    'get-your-free-assessment',
    'additional-behavioral-training',
    'educate-empower-elevate-elite',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/behavior-solutions-separation-anxiety/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_sepanx_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_sepanx_fields(), 'dte_sepanx_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
