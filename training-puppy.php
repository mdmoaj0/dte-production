<?php
/**
 * Template Name: Puppy
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'expert-puppy-trainers',
    'puppy-essentials-webinar',
    'puppy-webinar-form',
    'importance-of-puppy-training',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'in-home-puppy-training',
    'start-puppy-training-early',
    'additional-puppy-training-info',
    'puppy-training',
    'how-puppy-training-works',
    'educate-empower-elevate-elite',
    'tips-on-how-to-bond',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/puppy/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_puppy_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_puppy_fields(), 'dte_puppy_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
