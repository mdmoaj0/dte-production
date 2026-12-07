<?php
/**
 * Template Name: Therapy Dog
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'what-is-a-therapy-dog',
    'how-does-a-dog-become-a-therapy-dog',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'benefits-of-therapy-dogs',
    'therapy-dog-handlers',
    'additional-training-programs',
    'therapy-dog-trainer',
    'educate-empower-elevate-elite',
    'esa-vs-therapy-vs-service-animals',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/therapy-dog/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_therapy_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_therapy_fields(), 'dte_therapy_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
