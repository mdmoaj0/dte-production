<?php
/**
 * Template Name: Military / Retired Vet Programs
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
    'military-veteran-service-dog-training',
    'why-we-offer-service-dog-training-for-military-veterans',
    'popular-service-dog-breeds',
    'get-your-free-assessment',
    'photo-gallery',
    'our-veteran-service-dog-training',
    'veteran-service-dog-training',
    'hear-from-our-customers',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/about-in-the-community-military/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_military_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_military_fields(), 'dte_military_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
