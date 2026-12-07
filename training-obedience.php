<?php
/**
 * Template Name: Obedience
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'professional',
    'dog-obedience-training',
    'our-obedience-programs',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'why-training-is-essential-for-obedience',
    'obedience-dog-training',
    'additional-obedience-training-info',
    'what-to-expect-from-dog-training-elite-s-o',
    'your-dogs-future',
    'educate-empower-elevate-elite',
    'common-questions-about-obedience-training',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/obedience/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_obedience_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_obedience_fields(), 'dte_obey_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
