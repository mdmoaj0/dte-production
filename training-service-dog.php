<?php
/**
 * Template Name: Service Dog
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'service-dog-training-benefits',
    'our-positive-approach-to-service-dog-training',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'is-a-service-dog-the-same-as-a-therapy-dog',
    'what-can-service-dogs-do',
    'additional-obedience-training-info',
    'service-dogs-for-anxiety-ptsd-and-autism',
    'how-do-i-get-a-service-dog',
    'educate-empower-elevate-elite',
    'service-dog-training',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/service-dog/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_service_dog_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_service_dog_fields(), 'dte_service_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
