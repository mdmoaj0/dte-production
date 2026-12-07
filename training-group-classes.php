<?php
/**
 * Template Name: Group Classes
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
$parts = array(
    'header',
    'main-open',
    'hero',
    'expert-group-training-classes',
    'are-dog-training-group-classes-necessary',
    'get-your-free-assessment',
    'hear-from-our-customers',
    'building-social-skills-and-community',
    'signs-your-dog-is-ready-for-training',
    'additional-training-programs',
    'group-dog-training',
    'educate-empower-elevate-elite',
    'benefits-of-group-classes',
    'main-close',
    'footer',
);
foreach ($parts as $part) {
    get_template_part('template-parts/group-classes/' . $part);
}
$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html, dte_group_fields());
} else {
    $html = dte_home_apply_customizer($html, dte_group_fields(), 'dte_group_');
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}
echo $html;
