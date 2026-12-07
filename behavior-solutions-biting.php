<?php
/**
 * Template Name: Biting
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'dog-and-puppy-biting-training',
    'get-your-free-assessment',
    'how-to-get-a-puppy-to-stop-biting',
    'obedience-dog-training',
    'biting-training',
    'hear-from-our-customers',
    'what-to-avoid',
    'educate-empower-elevate-elite',
    'contact-us-today-and-stop-puppy-biting',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/biting/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_biting_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_biting_fields(), 'dte_biting_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
