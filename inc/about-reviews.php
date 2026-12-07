<?php

function dte_reviews_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-reviews-fields.php';
    }
    return $fields;
}

function dte_reviews_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'about-dog-training-elite' => 'About Dog Training Elite',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'photo-gallery' => 'Photo Gallery',
  'footer' => 'Footer',
);
}

function dte_reviews_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_reviews',
        'Reviews',
        'Edit the reviews page. Text, links, and images update in the preview.',
        190,
        dte_reviews_sections(),
        dte_reviews_fields()
    );
}

function dte_reviews_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    $path = function_exists('dte_request_path') ? dte_request_path() : '';
    if ($path !== '/about/reviews' && $path !== '/about/reviews/leave-a-review') {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_reviews_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    $path = function_exists('dte_request_path') ? dte_request_path() : '';
    if ($path !== '/about/reviews' && $path !== '/about/reviews/leave-a-review') {
        return $template;
    }
    return get_template_directory() . '/about-reviews.php';
}

add_action('customize_register', 'dte_reviews_customize_register');
add_action('template_redirect', 'dte_reviews_prepare_request', 1);
add_filter('template_include', 'dte_reviews_template', 99);
