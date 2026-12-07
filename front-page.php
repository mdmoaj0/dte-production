<?php
/**
 * Template Name: Home
 */

if (!defined('ABSPATH')) {
    exit;
}

ob_start();
get_header();

$parts = array(
    'main-open',
    'hero',
    'program-cards',
    'empowering-owners',
    'promotions',
    'training-programs',
    'our-story',
    'reviews',
    'group-classes',
    'instagram',
    'veteran-owned',
    'every-breed',
    'free-assessment',
    'dog-training',
    'professional-trainers',
    'elevate',
    'award-winning',
    'main-close',
);

foreach ($parts as $part) {
    get_template_part('template-parts/home/' . $part);
}

get_footer();

$html = ob_get_clean();
if (is_customize_preview()) {
    $html = dte_home_prepare_preview($html);
} else {
    $html = dte_home_apply_customizer($html);
}
$html = dte_enhance_html($html);
if (is_customize_preview()) {
    $html = dte_home_customizer_preview($html);
} else {
    $html = dte_inject_admin_bar($html);
}

echo $html;
