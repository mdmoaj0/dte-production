<?php
/**
 * Template Name: Classes
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'dog-training-classes',
    'our-dog-training-classes',
    'get-your-free-assessment',
    'why-are-dog-training-classes-important',
    'hear-from-our-customers',
    'photo-gallery',
    'benefits-of-dog-training-classes',
    'positive-reinforcement-only',
    'empowering-owners-with-dog-training-classes',
    'educate-empower-elevate-elite',
    'dte-the-best-choice-for-dog-training-classes',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/classes/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_classes_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_classes_fields(), 'dte_classes_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
