<?php
/**
 * Template Name: FAQs
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'main-faqs',
    'get-your-free-assessment',
    'about-dog-training-elite',
    'hear-from-our-customers',
    'educate-empower-elevate-elite',
    'photo-gallery',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about-faqs/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_faqs_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_faqs_fields(), 'dte_faqs_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
