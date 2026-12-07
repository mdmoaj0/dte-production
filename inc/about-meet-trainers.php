<?php

function dte_trainers_fields() {
    static $fields = null;
    if ($fields === null) {
        $fields = require get_template_directory() . '/inc/about-meet-trainers-fields.php';
    }
    return $fields;
}

function dte_trainers_sections() {
    return array (
  'header' => 'Header and menu',
  'hero' => 'Hero',
  'section-2' => 'Trainers',
  'get-your-free-assessment' => 'Get Your Free Assessment',
  'about-dog-training-elite' => 'About Dog Training Elite',
  'hear-from-our-customers' => 'Hear From Our Customers',
  'educate-empower-elevate-elite' => 'Educate, Empower, Elevate, Elite',
  'photo-gallery' => 'Photo Gallery',
  'footer' => 'Footer',
);
}

function dte_trainers_customize_register($wp_customize) {
    dte_register_markup_panel(
        $wp_customize,
        'dte_trainers',
        'Meet the trainers',
        'Edit the meet the trainers page. Text, links, and images update in the preview.',
        220,
        dte_trainers_sections(),
        dte_trainers_fields()
    );
}

function dte_trainers_prepare_request() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!dte_pages_request_is('/about/meet-trainers')) {
        return;
    }
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }
    status_header(200);
}

function dte_trainers_template($template) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (!dte_pages_request_is('/about/meet-trainers')) {
        return $template;
    }
    return get_template_directory() . '/about-meet-trainers.php';
}

add_action('customize_register', 'dte_trainers_customize_register');
add_action('template_redirect', 'dte_trainers_prepare_request', 1);
add_filter('template_include', 'dte_trainers_template', 99);
