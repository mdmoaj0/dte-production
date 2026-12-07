<?php
/**
 * Template Name: Puppy Classes
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'professional-training-with-dog-training-elite',
    'get-your-free-assessment',
    'the-benefits-of-puppy-training',
    'puppy-training-class-prices',
    'more-classes-we-offer',
    'hear-from-our-customers',
    'training-essentials-for-your-puppy',
    'educate-empower-elevate-elite',
    'start-training-today',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/classes-puppy/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_pupcls_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_pupcls_fields(), 'dte_pupcls_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
