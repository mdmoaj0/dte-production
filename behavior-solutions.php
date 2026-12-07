<?php
/**
 * Template Name: Behavior Solutions
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'dog-behavior-training',
    'training-programs',
    'get-your-free-assessment',
    'what-is-behavioral-training',
    'hear-from-our-customers',
    'photo-gallery',
    'behavior-training-techniques',
    'classical-conditioning',
    'dog-behavior-training-2',
    'educate-empower-elevate-elite',
    'why-choose-dog-training-elite',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/behavior-solutions/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_behave_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_behave_fields(), 'dte_behave_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
